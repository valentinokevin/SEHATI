<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Enums\Role;
use App\Enums\VerificationOutcome;
use App\Http\Middleware\IdentitySerializedStartSession as SerializedSession;
use App\Integrations\Identity\FixtureRegistry;
use App\Integrations\OCR\MockOcrProvider;
use App\Integrations\Dukcapil\MockDukcapilProvider;
use App\Models\User;
use App\Services\Auth\{PasswordInputPolicy,SessionSecurity,SyntheticNik};
use Illuminate\Cache\DatabaseStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,Cache,Crypt,DB,Hash};
use Illuminate\Support\Str;

/** Fixture-only pre-login enrollment. This is NOT an authentication guard.
 * Receipt writes use the existing cache table on the business transaction's connection.
 * Never put receipt data, pairing codes or password inputs in session flash or audit.
 */
final class RestrictedEnrollment
{
    public const MARKER='sehati.enrollment.challenge.v1';
    public const PREFIX='sehati:enrollment:receipt:v1:';
    public const PAIR_SECONDS=300;
    public const PROOF_SECONDS=900;
    private readonly FixtureRegistry $registry;
    public function __construct()
    {
        if(config('sehati.identity.mode')!=='fixture_only'||config('database.default')!=='pgsql'||config('cache.default')!=='database'||config('cache.stores.database.table','cache')!=='cache')throw new IdentityServiceException(503);
        $store=Cache::store('database')->getStore();
        if(!$store instanceof DatabaseStore||$store->getConnection()!==DB::connection())throw new IdentityServiceException(503);
        try{$this->registry=FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));}
        catch(\Throwable){throw new IdentityServiceException(503);}
    }
    private function transaction(callable $callback): mixed
    {
        IdentityTransactions::outside();
        return IdentityTransactions::run(function()use($callback){
            DB::statement("SET LOCAL lock_timeout = '2s'");
            return $callback();
        });
    }
    private function session(Request $r,bool $kader): ?User
    {
        if(!$r->hasSession()||$r->attributes->get(SerializedSession::ATTRIBUTE)!==$r->session()->getId())throw new IdentityServiceException(401);
        if(config('session.driver')!=='database'||config('session.encrypt')!==true||config('session.table')!=='sessions'||!in_array(config('session.connection'),[null,config('database.default')],true)||DB::transactionLevel()!==1)throw new IdentityServiceException(503);
        $id=$r->session()->getId();SerializedSession::assertHeld($id);
        $actor=Auth::guard('web')->user();
        if($kader){
            if(!$actor instanceof User||$actor->role!==Role::KADER||!SessionSecurity::active($r,$actor))throw new IdentityServiceException(403);
            (new IdentityPersistedSession())->assertCurrent($r,$actor);
            return $actor;
        }
        if($actor!==null||$r->session()->has(SessionSecurity::ACTIVE))throw new IdentityServiceException(403);
        $row=DB::table('sessions')->where('id',$id)->lockForUpdate()->first(['user_id','last_activity']);
        if(!$row||$row->user_id!==null||!IdentityRules::validWindow(now()->timestamp,(int)$row->last_activity,900))throw new IdentityServiceException(401);
        return null;
    }
    private function key(string $id): string
    {
        if(!Str::isUuid($id))throw new IdentityServiceException(422);
        return self::PREFIX.strtolower($id);
    }
    private function receipt(string $id): ?array
    {
        $row=DB::table('cache')->where('key',$this->key($id))->lockForUpdate()->first();
        if(!$row||(int)$row->expiration<=now()->timestamp)return null;
        try{$m=json_decode(Crypt::decryptString($row->value),true,16,JSON_THROW_ON_ERROR);}
        catch(\Throwable){throw new IdentityServiceException(503);}
        if(!is_array($m)||($m['id']??null)!==$id||($m['version']??null)!==1||!is_int($m['deadline']??null)||(int)$row->expiration!==$m['deadline'])throw new IdentityServiceException(503);
        return $m;
    }
    private function save(array $m,bool $new=false): void
    {
        $value=Crypt::encryptString(json_encode($m,JSON_THROW_ON_ERROR));
        $data=['value'=>$value,'expiration'=>$m['deadline']];
        if($new)DB::table('cache')->insert(['key'=>$this->key($m['id'])]+$data);
        elseif(DB::table('cache')->where('key',$this->key($m['id']))->update($data)!==1)throw new IdentityServiceException(409);
    }
    private function erase(string $id): void {DB::table('cache')->where('key',$this->key($id))->delete();}
    private function audit(string $id,string $action,?int $actor=null,?string $resource=null,?string $resourceId=null): void
    {
        // Closed event names. SYSTEM means service-observed pre-account event, not human attribution.
        if(!in_array($action,['ENROLLMENT_PAIR_STARTED','ENROLLMENT_RESERVED','ENROLLMENT_PAIR_REDEEMED','ENROLLMENT_PAIR_EXHAUSTED','ENROLLMENT_CONSENT_ACCEPTED','ENROLLMENT_CONSENT_DECLINED','ENROLLMENT_VERIFICATION_STARTED','ENROLLMENT_VERIFIED','ENROLLMENT_VERIFICATION_FAILED','ENROLLMENT_WITHDRAWN','ENROLLMENT_RESERVATION_CANCELLED','ENROLLMENT_ACCOUNT_CREATED'],true))throw new \LogicException('Unknown enrollment audit event.');
        DB::table('audit_logs')->insert(['actor_type'=>$actor===null?'SYSTEM':'HUMAN','actor_user_id'=>$actor,'actor_device_id'=>null,'action'=>$action,'resource_type'=>$resource??'enrollment','resource_id'=>$resourceId??$id,'correlation_id'=>$id,'occurred_at'=>IdentityRules::stamp(now()->timestamp),'metadata'=>json_encode(['simulated'=>true],JSON_THROW_ON_ERROR)]);
    }
    private function canonical(string $subject): array
    {
        if(!array_key_exists($subject,SyntheticNik::SCENARIOS))throw new IdentityServiceException(403);
        $auth=$this->registry->authorization->subject($subject);
        [, $manifest]=\Database\Seeders\ScenarioFixtureSeeder::catalog();
        $entry=$manifest['scenarios'][$subject]??null;
        $identity=$this->registry->referenceFor($auth['synthetic_identity']);
        if(!$entry||!$identity||$auth['mode']!=='WARGA_SELF'||$auth['synthetic_identity']!==SyntheticNik::SCENARIOS[$subject]||$entry['email']!==$auth['account_alias']||!Str::isUuid($entry['patient_id']))throw new IdentityServiceException(503);
        return [$entry,$identity];
    }
    private function lockSubject(string $subject): array
    {
        [$entry,$identity]=$this->canonical($subject);
        $lock=DB::selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',['sehati.enrollment.subject.v1',$subject]);
        if($lock->held!==true)throw new IdentityServiceException(409);
        // Exact aliases and UUID/NIK absence; never adopt a pre-existing account or profile.
        $users=DB::table('users')->whereRaw('lower(email) = ?',[$entry['email']])->orderBy('id')->lockForUpdate()->get();
        $profiles=DB::table('patient_profiles')->where(function($q)use($entry,$identity){$q->where('id',$entry['patient_id'])->orWhere('synthetic_identity',$identity->syntheticIdentity);})->orderBy('id')->lockForUpdate()->get();
        if($users->isNotEmpty()||$profiles->isNotEmpty())throw new IdentityServiceException(409);
        return [$entry,$identity];
    }
    private function assigned(int $kiosk,int $issuer): void
    {
        $u=DB::table('users')->where('id',$issuer)->lockForUpdate()->first();
        $a=DB::table('kader_assignments')->where('kiosk_id',$kiosk)->where('user_id',$issuer)->lockForUpdate()->first();
        if(!$u||$u->role!=='KADER'||!$a||$a->is_active!==true)throw new IdentityServiceException(403);
    }
    private function calendar(int $kiosk): void
    {
        $t=now()->timestamp;$date=IdentityRules::serviceDate($t);
        $day=DB::table('kiosk_service_days')->where('kiosk_id',$kiosk)->where('service_date',$date)->lockForUpdate()->first();
        $t=now()->timestamp;
        if(!$day||$day->screening_enabled!==true || $day->closure_reason!==null||IdentityRules::serviceDate($t)!==$date||!IdentityRules::screeningHours($t))throw new IdentityServiceException(409);
    }
    private function reservation(array $m): array
    {
        $k=DB::table('kiosks')->where('id',$m['kiosk'])->lockForUpdate()->first();
        $s=DB::table('kiosk_sessions')->where('id',$m['id'])->lockForUpdate()->first();
        if(!$k||$k->status!=='ACTIVE'||!$s||(int)$s->kiosk_id!==$m['kiosk']||(int)$s->opened_by_user_id!==$m['issuer']||$s->kind!=='SCREENING'||$s->closed_at!==null||$s->patient_profile_id!==null||$s->visit_id!==null||$s->appointment_id!==null)throw new IdentityServiceException(409);
        if(!DB::table('audit_logs')->where('correlation_id',$m['id'])->where('resource_id',$m['id'])->where('resource_type','kiosk_session')->where('action','ENROLLMENT_RESERVED')->where('actor_type','HUMAN')->where('actor_user_id',$m['issuer'])->exists()||DB::table('assistance_requests')->where('kiosk_session_id',$m['id'])->exists())throw new IdentityServiceException(409);
        $this->assigned($m['kiosk'],$m['issuer']);
        $subject=$this->lockSubject($m['subject']);
        $this->calendar($m['kiosk']);
        if(DB::table('consents')->where('kiosk_session_id',$m['id'])->exists()||DB::table('identity_verifications')->where('kiosk_session_id',$m['id'])->exists())throw new IdentityServiceException(409);
        return $subject;
    }
    private function guest(Request $r,string $id,array $states): array
    {
        $this->session($r,false);
        if($r->session()->get(self::MARKER)!==$id)throw new IdentityServiceException(403);
        $m=$this->receipt($id);
        if(!$m||!hash_equals($m['binding'],hash('sha256',$r->session()->getId()))||!in_array($m['state'],$states,true))throw new IdentityServiceException(409);
        return $m;
    }
    public function start(Request $r): array
    {
        $m=$this->transaction(function()use($r){
            $this->session($r,false);
            // Bounded, namespace-scoped expiration cleanup; no broad cache flush.
            $old=$r->session()->get(self::MARKER);
            if(is_string($old)&&Str::isUuid($old)&&$this->receipt($old)!==null)throw new IdentityServiceException(409);
            $keys=DB::table('cache')->where('key','like',self::PREFIX.'%')->where('expiration','<=',now()->timestamp)->orderBy('key')->limit(20)->lock('for update skip locked')->pluck('key')->all();
            if($keys)DB::table('cache')->whereIn('key',$keys)->delete();
            $t=now()->timestamp;$m=['version'=>1,'id'=>(string)Str::uuid(),'binding'=>hash('sha256',$r->session()->getId()),'state'=>'CHALLENGE','started'=>$t,'deadline'=>$t+self::PAIR_SECONDS,'attempts'=>0];
            $this->save($m,true);$this->audit($m['id'],'ENROLLMENT_PAIR_STARTED');
            $this->session($r,false);return $m;
        });
        $r->session()->put(self::MARKER,$m['id']);
        return ['pairing_id'=>$m['id'],'expires_at'=>IdentityRules::stamp($m['deadline']),'simulated'=>true];
    }
    public function authorize(Request $r,string $id,int $kiosk,string $subject): array
    {
        return $this->transaction(function()use($r,$id,$kiosk,$subject){
            $u=$this->session($r,true);$issuer=(int)$u->id;
            $m=$this->receipt($id);
            if(!$m||$m['state']!=='CHALLENGE')throw new IdentityServiceException(409);
            $k=DB::table('kiosks')->where('id',$kiosk)->lockForUpdate()->first();
            if(!$k||$k->status!=='ACTIVE'||DB::table('kiosk_sessions')->where('kiosk_id',$kiosk)->whereNull('closed_at')->lockForUpdate()->first())throw new IdentityServiceException(409);
            $this->assigned($kiosk,$issuer);$this->lockSubject($subject);$this->calendar($kiosk);
            $t=now()->timestamp;
            if(!IdentityRules::validWindow($t,$m['started'],self::PAIR_SECONDS))throw new IdentityServiceException(409);
            $code=str_pad((string)random_int(0,99999999),8,'0',STR_PAD_LEFT);
            $m['state']='AUTHORIZED';$m['kiosk']=$kiosk;$m['issuer']=$issuer;$m['subject']=$subject;$m['code_digest']=hash('sha256',$id.':'.$code);
            $stamp=IdentityRules::stamp($t);
            DB::table('kiosk_sessions')->insert(['id'=>$id,'kiosk_id'=>$kiosk,'opened_by_user_id'=>$issuer,'kind'=>'SCREENING','opened_at'=>$stamp,'created_at'=>$stamp,'updated_at'=>$stamp]);
            IdentityPendingReconciler::forClosedKioskLocked($kiosk,$issuer,$t);
            $this->save($m);$this->audit($id,'ENROLLMENT_RESERVED',$issuer,'kiosk_session');$this->session($r,true);if(now()->timestamp >= $m['deadline'])throw new IdentityServiceException(409);
            return ['context_id'=>$id,'pairing_code'=>$code,'expires_at'=>IdentityRules::stamp($m['deadline']),'simulated'=>true];
        });
    }
    public function redeem(Request $r,string $id,#[\SensitiveParameter] string $code): array
    {
        $result=$this->transaction(function()use($r,$id,$code){
            $m=$this->guest($r,$id,['AUTHORIZED']);$this->reservation($m);
            if(!IdentityRules::validWindow(now()->timestamp,$m['started'],self::PAIR_SECONDS))throw new IdentityServiceException(409);
            if(!hash_equals($m['code_digest'],hash('sha256',$id.':'.$code))){
                ++$m['attempts'];
                if($m['attempts']>=3){$this->erase($id);$this->audit($id,'ENROLLMENT_PAIR_EXHAUSTED');}
                else $this->save($m);
                $this->session($r,false);
                return null; // Commit attempt counter before returning rejection.
            }
            unset($m['code_digest']);$m['state']='PAIRED';$m['paired']=now()->timestamp;$m['deadline']=$m['paired']+self::PROOF_SECONDS;
            $this->save($m);$this->audit($id,'ENROLLMENT_PAIR_REDEEMED');$this->session($r,false);
            return ['state'=>'PAIRED','simulated'=>true];
        });
        if($result===null)throw new IdentityServiceException(403);
        return $result;
    }
    public function consent(Request $r,string $id,bool $accepted): array
    {
        $result=$this->transaction(function()use($r,$id,$accepted){
            $m=$this->guest($r,$id,['PAIRED']);$this->reservation($m);$t=now()->timestamp;
            if($t>=$m['deadline']||$t<$m['paired'])throw new IdentityServiceException(409);
            if(!$accepted){$this->erase($id);$this->audit($id,'ENROLLMENT_CONSENT_DECLINED');$this->session($r,false);return ['accepted'=>false,'simulated'=>true];}
            $m['state']='CONSENTED';$m['decided']=$t;$m['consent_id']=(string)Str::uuid();
            $this->save($m);$this->audit($id,'ENROLLMENT_CONSENT_ACCEPTED');$this->session($r,false);
            return ['accepted'=>true,'simulated'=>true];
        });
        if(!$accepted)$r->session()->forget(self::MARKER);
        return $result;
    }
    public function verify(Request $r,string $id,string $fixture): array
    {
        // Two transactions: never run adapters while holding business row locks.
        $m=$this->transaction(function()use($r,$id,$fixture){
            $m=$this->guest($r,$id,['CONSENTED']);$this->reservation($m);
            try{$case=$this->registry->resolve($fixture);}catch(\InvalidArgumentException){throw new IdentityServiceException(422);}
            if($case->subjectRef!==$m['subject']||$case->method!=='MOCK_OCR')throw new IdentityServiceException(403);
            $t=now()->timestamp;if($t>=$m['deadline']||$t<$m['decided'])throw new IdentityServiceException(409);
            $m['state']='VERIFYING';$m['fixture']=$fixture;$m['verification_id']=(string)Str::uuid();$m['verification_started']=$t;$m['deadline']=$t+self::PROOF_SECONDS;
            $this->save($m);$this->audit($id,'ENROLLMENT_VERIFICATION_STARTED');$this->session($r,false);return $m;
        });
        try{
            $case=$this->registry->resolve($fixture);$ocr=(new MockOcrProvider($this->registry))->extract($case);
            $outcome=$ocr->outcome;$identity=null;
            if($outcome===VerificationOutcome::SUCCESS&&$ocr->identity){$p=(new MockDukcapilProvider($this->registry))->verify($ocr->identity,$case);$outcome=$p->outcome;$identity=$p->identity;}
            [, $canonical]=$this->canonical($m['subject']);
            if($outcome===VerificationOutcome::SUCCESS&&(!$identity||!$canonical->matches($identity)))throw new \RuntimeException('Invalid synthetic result.');
        }catch(\Throwable){$outcome=VerificationOutcome::UNAVAILABLE;}
        $success=$this->transaction(function()use($r,$id,$m,$outcome){
            $current=$this->guest($r,$id,['VERIFYING']);$this->reservation($current);
            if($current!==$m)throw new IdentityServiceException(409);
            $t=now()->timestamp;if($t>=$m['deadline']||$t<$m['verification_started'])throw new IdentityServiceException(409);
            $ok=$outcome===VerificationOutcome::SUCCESS;
            $m['state']=$ok?'VERIFIED':'FAILED';if($ok)$m['verified']=$t;
            $this->save($m);$this->audit($id,$ok?'ENROLLMENT_VERIFIED':'ENROLLMENT_VERIFICATION_FAILED');$this->session($r,false);return $ok;
        });
        if(!$success)throw new IdentityServiceException(in_array($outcome,[VerificationOutcome::TIMEOUT,VerificationOutcome::UNAVAILABLE],true)?503:422);
        return ['status'=>'VERIFIED','expires_at'=>IdentityRules::stamp($m['deadline']),'simulated'=>true];
    }
    public static function validPassword(#[\SensitiveParameter] string $password,#[\SensitiveParameter] string $confirmation): bool
    {
        return PasswordInputPolicy::accepts($password)&&preg_match('//u',$password)===1&&preg_match_all('/./us',$password)>=12&&hash_equals($password,$confirmation);
    }
    public function complete(Request $r,string $id,#[\SensitiveParameter] string $password,#[\SensitiveParameter] string $confirmation): array
    {
        if(!self::validPassword($password,$confirmation))throw new IdentityServiceException(422);
        // Hash before the business transaction; never store or flash plaintext.
        if(config('hashing.driver','bcrypt')!=='bcrypt')throw new IdentityServiceException(503);
        $hashed=Hash::make($password);if(password_get_info($hashed)['algoName']!=='bcrypt')throw new IdentityServiceException(503);
        $this->transaction(function()use($r,$id,$hashed){
            $m=$this->guest($r,$id,['VERIFIED']);[$entry,$identity]=$this->reservation($m);
            $case=$this->registry->resolve($m['fixture']);
            if($case->subjectRef!==$m['subject']||$case->method!=='MOCK_OCR'||$case->providerBehavior!=='LOOKUP'||!$case->extracted||!$identity->matches($case->extracted))throw new IdentityServiceException(409);
            $t=now()->timestamp;
            if($m['decided']<$m['paired']||$m['verification_started']<$m['decided']||$m['verified']<$m['verification_started']||$t<$m['verified']||!IdentityRules::validWindow($t,$m['verification_started'],self::PROOF_SECONDS))throw new IdentityServiceException(409);
            $stamp=IdentityRules::stamp($t);$pid=$entry['patient_id'];
            try{
                $uid=DB::table('users')->insertGetId(['name'=>$identity->name,'email'=>$entry['email'],'password'=>$hashed,'role'=>'WARGA','created_at'=>$stamp,'updated_at'=>$stamp]);
                DB::table('patient_profiles')->insert(['id'=>$pid,'user_id'=>$uid,'name'=>$identity->name,'birth_date'=>$identity->birthDate,'sex'=>$identity->sex,'synthetic_identity'=>$identity->syntheticIdentity,'created_at'=>$stamp,'updated_at'=>$stamp]);
            }catch(\PDOException $e){if(($e->errorInfo[0]??null)==='23505')throw new IdentityServiceException(409);throw $e;}
            $this->session($r,false);$t=now()->timestamp;if(!IdentityRules::validWindow($t,$m['verification_started'],self::PROOF_SECONDS)||$t<$m['verified'])throw new IdentityServiceException(409);
            $stamp=IdentityRules::stamp($t);
            // These canonical FK-bearing records are created NOW; earlier actual decision/verification times are retained.
            DB::table('consents')->insert(['id'=>$m['consent_id'],'kiosk_session_id'=>$id,'actor_user_id'=>$uid,'consenter_user_id'=>$uid,'consenter_capacity'=>'SELF','patient_profile_id'=>$pid,'purpose'=>'IDENTITY','policy_version'=>'identity-demo-v1','accepted'=>true,'decided_at'=>IdentityRules::stamp($m['decided']),'created_at'=>$stamp,'updated_at'=>$stamp]);
            DB::table('identity_verifications')->insert(['id'=>$m['verification_id'],'patient_profile_id'=>$pid,'actor_user_id'=>$uid,'kiosk_session_id'=>$id,'consent_id'=>$m['consent_id'],'fixture_key'=>$m['fixture'],'method'=>'MOCK_OCR','status'=>'VERIFIED','outcome_code'=>'SUCCESS','synthetic_identity'=>$identity->syntheticIdentity,'verified_at'=>IdentityRules::stamp($m['verified']),'expires_at'=>IdentityRules::stamp($m['verification_started']+self::PROOF_SECONDS),'consumed_at'=>$stamp,'created_at'=>IdentityRules::stamp($m['verification_started']),'updated_at'=>$stamp]);
            \App\Services\Kiosk\Operations::exclusive($pid,$id);
            if(DB::table('kiosk_sessions')->where('id',$id)->whereNull('closed_at')->whereNull('patient_profile_id')->whereNull('visit_id')->whereNull('appointment_id')->update(['patient_profile_id'=>$pid,'updated_at'=>$stamp])!==1)throw new IdentityServiceException(409);
            $this->audit($id,'ENROLLMENT_ACCOUNT_CREATED',null,'patient_profile',$pid);$this->erase($id);
            $this->calendar($m['kiosk']);$this->session($r,false);$end=now()->timestamp;if(!IdentityRules::validWindow($end,$m['verification_started'],self::PROOF_SECONDS)||$end<$m['verified'])throw new IdentityServiceException(409);
        });
        // No Auth::login. Fresh CSRF/session is required for subsequent normal login.
        $r->session()->invalidate();$r->session()->regenerateToken();
        return ['next_action'=>'WARGA_LOGIN','simulated'=>true];
    }
    public function cancel(Request $r,string $id): array
    {
        $this->transaction(function()use($r,$id){
            $this->guest($r,$id,['CHALLENGE','AUTHORIZED','PAIRED','CONSENTED','VERIFYING','VERIFIED','FAILED']);
            $this->erase($id);$this->audit($id,'ENROLLMENT_WITHDRAWN');$this->session($r,false);
        });
        $r->session()->forget(self::MARKER);return ['cancelled'=>true,'simulated'=>true];
    }
    public function cancelReservation(Request $r,string $id): array
    {
        return $this->transaction(function()use($r,$id){
            $u=$this->session($r,true);$issuer=(int)$u->id;
            // Lock even expired receipt before context; cancellation also works after receipt pruning.
            DB::table('cache')->where('key',$this->key($id))->lockForUpdate()->first(['key']);
            $candidate=DB::table('kiosk_sessions')->where('id',$id)->first();
            if(!$candidate)throw new IdentityServiceException(409);
            DB::table('kiosks')->where('id',$candidate->kiosk_id)->lockForUpdate()->first();
            $s=DB::table('kiosk_sessions')->where('id',$id)->lockForUpdate()->first();
            // Original authenticated issuer only; permits cleanup after assignment loss, not any new action.
            $staff=DB::table('users')->where('id',$issuer)->lockForUpdate()->first();
            if(!$staff||$staff->role!=='KADER'||!$s||(int)$s->opened_by_user_id!==$issuer||$s->kind!=='SCREENING'||$s->closed_at!==null||$s->patient_profile_id!==null||$s->visit_id!==null||$s->appointment_id!==null||DB::table('consents')->where('kiosk_session_id',$id)->exists()||DB::table('identity_verifications')->where('kiosk_session_id',$id)->exists()||DB::table('assistance_requests')->where('kiosk_session_id',$id)->exists()||!DB::table('audit_logs')->where('correlation_id',$id)->where('resource_id',$id)->where('resource_type','kiosk_session')->where('action','ENROLLMENT_RESERVED')->where('actor_type','HUMAN')->where('actor_user_id',$issuer)->exists())throw new IdentityServiceException(409);
            $t=now()->timestamp;if($t<IdentityRules::epoch($s->opened_at))throw new IdentityServiceException(409);
            DB::table('kiosk_sessions')->where('id',$id)->update(['closed_at'=>IdentityRules::stamp($t),'closed_by_user_id'=>$issuer,'close_reason'=>'CANCELLED','updated_at'=>IdentityRules::stamp($t)]);
            $this->erase($id);$this->audit($id,'ENROLLMENT_RESERVATION_CANCELLED',$issuer,'kiosk_session');$this->session($r,true);
            return ['cancelled'=>true,'simulated'=>true];
        });
    }
}
