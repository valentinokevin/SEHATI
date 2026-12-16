<?php
declare(strict_types=1);
namespace App\Services\Identity;

use App\Integrations\Identity\{FixtureRegistry,IdentityData};
use App\Models\User;
use Database\Seeders\ScenarioFixtureSeeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Fixture-only dedicated guardian path. No changes to existing SELF/A01 or guest enrollment. */
final class GuardianVerificationService
{
    public const CHILD_ID='cad13cbe-b14b-5546-8ffe-ef2af2e3aa61';
    private FixtureRegistry $registry;
    private PreVisitContextService $session;
    public function __construct()
    {
        if(config('sehati.identity.mode')!=='fixture_only')throw new IdentityServiceException(503);
        try{$this->registry=FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));}
        catch(\Throwable){throw new IdentityServiceException(503);}
        $this->session=new PreVisitContextService($this->registry,true);
    }
    private function tx(callable $f): mixed
    {
        IdentityTransactions::outside();
        return IdentityTransactions::run(function()use($f){
            DB::statement("SET LOCAL lock_timeout = '3s'");
            try{return $f();}catch(\PDOException $e){if(($e->errorInfo[0]??null)==='23505')throw new IdentityServiceException(409);throw $e;}
        });
    }
    private function actor(Request $r,string ...$roles): User
    {
        $u=$this->session->actor($r);
        if(!in_array($u->role->value,$roles,true))throw new IdentityServiceException(403);
        return $u;
    }
    private function child(): array {return $this->registry->authorization->subject('C01')['child_identity'];}
    private function canonicalGuardian(): array
    {
        [, $manifest]=ScenarioFixtureSeeder::catalog();
        $p=$manifest['scenarios']['P01'];$ref=$this->registry->authorization->subject('P01');
        $child=$this->registry->authorization->subject('C01');
        if($child['guardian_subject_ref']!=='P01'||$child['account_alias']!==$p['email']||$child['relationship']!=='MOTHER'||$ref['account_alias']!==$p['email'])throw new IdentityServiceException(503);
        return [$p,$ref];
    }
    private function guardianId(): int
    {
        [$p]=$this->canonicalGuardian();$id=DB::table('users')->where('email',$p['email'])->where('role','WARGA')->value('id');
        if($id===null)throw new IdentityServiceException(403);return (int)$id;
    }
    private function users(int $issuer,int $guardian): void
    {
        if($issuer===$guardian)throw new IdentityServiceException(403);
        $rows=DB::table('users')->whereIn('id',[$issuer,$guardian])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        [$p,$ref]=$this->canonicalGuardian();$g=$rows[$guardian]??null;
        if(($rows[$issuer]->role??null)!=='KADER'||!$g||$g->role!=='WARGA'||$g->email!==$p['email'])throw new IdentityServiceException(403);
        $ps=DB::table('patient_profiles')->where(fn($q)=>$q->where('id',$p['patient_id'])->orWhere('user_id',$guardian)->orWhere('synthetic_identity',$ref['synthetic_identity']))->orderBy('id')->lockForUpdate()->get();
        $profile=$ps->first();$reference=$this->registry->referenceFor($ref['synthetic_identity']);
        if($ps->count()!==1||!$profile||$profile->id!==$p['patient_id']||(int)$profile->user_id!==$guardian||!$reference)throw new IdentityServiceException(403);
        try{$actual=IdentityData::fromArray(['synthetic_identity'=>$profile->synthetic_identity,'name'=>$profile->name,'birth_date'=>$profile->birth_date,'sex'=>$profile->sex]);}
        catch(\Throwable){throw new IdentityServiceException(403);}
        if(!$reference->matches($actual))throw new IdentityServiceException(403);
    }
    private function assigned(int $kiosk,int $issuer): void
    {
        $a=DB::table('kader_assignments')->where('kiosk_id',$kiosk)->where('user_id',$issuer)->lockForUpdate()->first();
        if(!$a||$a->is_active!==true)throw new IdentityServiceException(403);
    }
    private function calendar(object $k,int $issued,bool $admission=false): void
    {
        $t=now()->timestamp;$date=IdentityRules::serviceDate($issued);
        $day=DB::table('kiosk_service_days')->where('kiosk_id',$k->id)->where('service_date',$date)->lockForUpdate()->first();
        $t=now()->timestamp;
        if($k->status!=='ACTIVE'||!$day||$day->screening_enabled!==true || $day->closure_reason!==null||$t<$issued||IdentityRules::serviceDate($t)!==$date
            ||!IdentityRules::screeningHours($issued)||($admission&&!IdentityRules::screeningHours($t)))throw new IdentityServiceException(409);
    }
    /** Lock kiosk then context; require dedicated durable provenance. */
    private function context(string $id): array
    {
        $candidate=DB::table('kiosk_sessions')->where('id',$id)->first();if(!$candidate)throw new IdentityServiceException(403);
        $k=DB::table('kiosks')->where('id',$candidate->kiosk_id)->lockForUpdate()->first();
        $s=DB::table('kiosk_sessions')->where('id',$id)->lockForUpdate()->first();
        if(!$k||!$s||(int)$s->kiosk_id!==(int)$k->id||$s->kind!=='SCREENING'||!GuardianAudit::exists($id,'GUARDIAN_RESERVED',(int)$s->opened_by_user_id,$id))throw new IdentityServiceException(403);
        return [$k,$s];
    }
    private function unlinked(object $s): void
    {
        if($s->closed_at!==null||$s->patient_profile_id!==null||$s->visit_id!==null||$s->appointment_id!==null
            ||DB::table('assistance_requests')->where('kiosk_session_id',$s->id)->exists()
            ||DB::table('consents')->where('kiosk_session_id',$s->id)->where('purpose','!=','GUARDIAN')->exists())throw new IdentityServiceException(409);
    }
    private function live(string $id,string $state): array
    {
        $m=GuardianReceipt::lock($id);if(!$m||$m['state']!==$state)throw new IdentityServiceException(409);
        if(now()->timestamp<$m['issued_at']||now()->timestamp>=$m['deadline'])throw new IdentityServiceException(409);return $m;
    }
    private function gate(array $m): array
    {
        [$k,$s]=$this->context($m['context_id']);$this->unlinked($s);
        if((int)$s->opened_by_user_id!==$m['issuer_user_id']||(int)$s->kiosk_id!==$m['kiosk_id']||IdentityRules::epoch($s->opened_at)!==$m['issued_at'])throw new IdentityServiceException(403);
        $this->users($m['issuer_user_id'],$m['guardian_user_id']);$this->assigned((int)$k->id,$m['issuer_user_id']);$this->calendar($k,$m['issued_at']);
        if(now()->timestamp>=$m['deadline'])throw new IdentityServiceException(409);return [$k,$s];
    }
    public function reserve(Request $r,int $kiosk,string $subject): array
    {
        if($subject!=='C01')throw new IdentityServiceException(422);
        return $this->tx(function()use($r,$kiosk){
            $u=$this->actor($r,'KADER');$issuer=(int)$u->id;$guardian=$this->guardianId();
            $k=DB::table('kiosks')->where('id',$kiosk)->lockForUpdate()->first();if(!$k)throw new IdentityServiceException(403);
            if(DB::table('kiosk_sessions')->where('kiosk_id',$kiosk)->whereNull('closed_at')->lockForUpdate()->first())throw new IdentityServiceException(409);
            $this->users($issuer,$guardian);$this->assigned($kiosk,$issuer);$t=now()->timestamp;$this->calendar($k,$t,true);
            if(DB::table('patient_guardians')->where('patient_profile_id',self::CHILD_ID)->where('guardian_user_id',$guardian)->whereNull('revoked_at')->exists())throw new IdentityServiceException(409);
            $this->actor($r,'KADER');$t=now()->timestamp;$this->calendar($k,$t,true);
            $id=(string)Str::uuid();$m=['version'=>1,'context_id'=>$id,'kiosk_id'=>$kiosk,'issuer_user_id'=>$issuer,'guardian_user_id'=>$guardian,
                'guardian_subject_ref'=>'P01','child_subject_ref'=>'C01','relationship'=>'MOTHER','state'=>'RESERVED','issued_at'=>$t,'deadline'=>$t+300];
            $stamp=IdentityRules::stamp($t);$token=GuardianReceipt::handoff($m);
            DB::table('kiosk_sessions')->insert(['id'=>$id,'kiosk_id'=>$kiosk,'opened_by_user_id'=>$issuer,'kind'=>'SCREENING','opened_at'=>$stamp,'created_at'=>$stamp,'updated_at'=>$stamp]);
            GuardianReceipt::save($m,true);GuardianAudit::write($issuer,$id,'GUARDIAN_RESERVED','kiosk_session',$id);
            return ['context_id'=>$id,'handoff_token'=>$token,'handoff_expires_at'=>IdentityRules::stamp($m['deadline']),'next_action'=>'GUARDIAN_CONSENT','simulated'=>true];
        });
    }
    public function consent(Request $r,string $id,string $token,bool $accepted,string $policy): array
    {
        if($policy!=='guardian-demo-v1')throw new IdentityServiceException(422);
        return $this->tx(function()use($r,$id,$token,$accepted,$policy){
            $u=$this->actor($r,'WARGA');$m=$this->live($id,'RESERVED');if((int)$u->id!==$m['guardian_user_id'])throw new IdentityServiceException(403);
            GuardianReceipt::checkHandoff($token,$m);$this->gate($m);$this->actor($r,'WARGA');$t=now()->timestamp;
            if($t>=$m['deadline'])throw new IdentityServiceException(409);
            GuardianAudit::write((int)$u->id,$id,'GUARDIAN_DECIDED','kiosk_session',$id,null,$accepted);
            if(!$accepted){GuardianReceipt::erase($id);return ['context_id'=>$id,'accepted'=>false,'purpose'=>'GUARDIAN','next_action'=>'CANCEL_CONTEXT','simulated'=>true];}
            $m['state']='CONSENT_ACCEPTED';$m['session_binding']=hash('sha256',$r->session()->getId());$m['accepted']=true;$m['policy_version']=$policy;$m['decided_at']=$t;$m['deadline']=$t+900;GuardianReceipt::save($m);
            return ['context_id'=>$id,'accepted'=>true,'purpose'=>'GUARDIAN','expires_at'=>IdentityRules::stamp($m['deadline']),'next_action'=>'WAIT_KADER_VERIFICATION','simulated'=>true];
        });
    }
    public function verify(Request $r,string $id,string $fixture,bool $confirmed,bool $recorded): array
    {
        if(!$confirmed||!$recorded||$fixture!=='C01_GUARDIAN')throw new IdentityServiceException(422);
        return $this->tx(function()use($r,$id,$fixture){
            $u=$this->actor($r,'KADER');$m=$this->live($id,'CONSENT_ACCEPTED');if((int)$u->id!==$m['issuer_user_id'])throw new IdentityServiceException(403);
            $this->gate($m);$case=$this->registry->resolve($fixture);$this->registry->requireTrusted($case);
            if($case->subjectRef!=='C01'||$case->method!=='GUARDIAN'||($m['accepted']??null)!==true||($m['policy_version']??null)!=='guardian-demo-v1'
                ||!GuardianAudit::exists($id,'GUARDIAN_DECIDED',$m['guardian_user_id'],$id))throw new IdentityServiceException(403);
            if(DB::table('consents')->where('kiosk_session_id',$id)->exists()||DB::table('identity_verifications')->where('kiosk_session_id',$id)->exists())throw new IdentityServiceException(409);
            $this->actor($r,'KADER');$t=now()->timestamp;if($t<$m['decided_at']||$t>=$m['deadline'])throw new IdentityServiceException(409);
            $stamp=IdentityRules::stamp($t);$c=(string)Str::uuid();$v=(string)Str::uuid();
            DB::table('consents')->insert(['id'=>$c,'kiosk_session_id'=>$id,'actor_user_id'=>$u->id,'consenter_user_id'=>$m['guardian_user_id'],
                'consenter_capacity'=>'GUARDIAN','purpose'=>'GUARDIAN','policy_version'=>'guardian-demo-v1','accepted'=>true,'decided_at'=>IdentityRules::stamp($m['decided_at']),'created_at'=>$stamp,'updated_at'=>$stamp]);
            DB::table('identity_verifications')->insert(['id'=>$v,'actor_user_id'=>$u->id,'kiosk_session_id'=>$id,'consent_id'=>$c,'fixture_key'=>$fixture,'method'=>'GUARDIAN','status'=>'VERIFIED','outcome_code'=>'SUCCESS','synthetic_identity'=>$this->child()['synthetic_identity'],'verified_at'=>$stamp,'expires_at'=>IdentityRules::stamp($t+900),'created_at'=>$stamp,'updated_at'=>$stamp]);
            GuardianAudit::write((int)$u->id,$id,'GUARDIAN_RECORDED','consent',$c);GuardianAudit::write((int)$u->id,$id,'GUARDIAN_VERIFIED','identity_verification',$v);
            $m['state']='VERIFIED';$m['consent_id']=$c;$m['verification_id']=$v;$m['verification_started_at']=$t;$m['verified_at']=$t;$m['deadline']=$t+900;GuardianReceipt::save($m);
            $this->actor($r,'KADER');if(now()->timestamp>=$m['deadline'])throw new IdentityServiceException(409);
            return ['context_id'=>$id,'consent_id'=>$c,'verification_id'=>$v,'status'=>'VERIFIED','outcome_code'=>'SUCCESS','expires_at'=>IdentityRules::stamp($m['deadline']),'next_action'=>'GUARDIAN_COMPLETE','simulated'=>true];
        });
    }
    private function childProfile(): void
    {
        $lock=DB::selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',['sehati.guardian.subject.v1','C01']);if($lock->held!==true)throw new IdentityServiceException(409);
        $attrs=$this->child();$rows=DB::table('patient_profiles')->where(fn($q)=>$q->where('id',self::CHILD_ID)->orWhere('synthetic_identity',$attrs['synthetic_identity']))->orderBy('id')->lockForUpdate()->get();
        if($rows->isEmpty()){$stamp=IdentityRules::stamp(now()->timestamp);DB::table('patient_profiles')->insert(['id'=>self::CHILD_ID,'user_id'=>null]+$attrs+['created_at'=>$stamp,'updated_at'=>$stamp]);return;}
        $p=$rows->first();if($rows->count()!==1||$p->id!==self::CHILD_ID||$p->user_id!==null)throw new IdentityServiceException(409);
        foreach($attrs as $key=>$value)if($p->$key!==$value)throw new IdentityServiceException(409);
    }
    public function complete(Request $r,string $id,bool $confirmed): array
    {
        if(!$confirmed)throw new IdentityServiceException(422);
        return $this->tx(function()use($r,$id){
            $u=$this->actor($r,'WARGA');$m=$this->live($id,'VERIFIED');
            if((int)$u->id!==$m['guardian_user_id']||!hash_equals($m['session_binding']??'',hash('sha256',$r->session()->getId())))throw new IdentityServiceException(403);
            [$k,$s]=$this->gate($m);$this->childProfile();
            $c=DB::table('consents')->where('id',$m['consent_id'])->where('kiosk_session_id',$id)->lockForUpdate()->first();
            $v=DB::table('identity_verifications')->where('id',$m['verification_id'])->where('kiosk_session_id',$id)->lockForUpdate()->first();
            if(!$c||!$v||$c->purpose!=='GUARDIAN'||$c->consenter_capacity!=='GUARDIAN'||$c->policy_version!=='guardian-demo-v1'||$c->accepted!==true||$c->revoked_at!==null||$c->patient_profile_id!==null||$c->visit_id!==null
                ||(int)$c->actor_user_id!==$m['issuer_user_id']||(int)$c->consenter_user_id!==(int)$u->id||IdentityRules::epoch($c->decided_at)!==$m['decided_at']
                ||$v->consent_id!==$c->id||(int)$v->actor_user_id!==$m['issuer_user_id']||$v->method!=='GUARDIAN'||$v->fixture_key!=='C01_GUARDIAN'||$v->synthetic_identity!==$this->child()['synthetic_identity']||$v->status!=='VERIFIED'||$v->outcome_code!=='SUCCESS'||$v->consumed_at!==null||$v->patient_profile_id!==null||$v->verified_at===null
                ||IdentityRules::epoch($v->created_at)!==$m['verification_started_at']||IdentityRules::epoch($v->verified_at)!==$m['verified_at']||IdentityRules::epoch($v->expires_at)!==$m['deadline']
                ||!GuardianAudit::exists($id,'GUARDIAN_DECIDED',(int)$u->id,$id)||!GuardianAudit::exists($id,'GUARDIAN_RECORDED',$m['issuer_user_id'],$c->id)||!GuardianAudit::exists($id,'GUARDIAN_VERIFIED',$m['issuer_user_id'],$v->id))throw new IdentityServiceException(409);
            if(DB::table('patient_guardians')->where('patient_profile_id',self::CHILD_ID)->where('guardian_user_id',$u->id)->whereNull('revoked_at')->lockForUpdate()->first())throw new IdentityServiceException(409);
            $this->actor($r,'WARGA');$this->calendar($k,$m['issued_at']);$t=now()->timestamp;
            if($t<$m['verified_at']||$t>=$m['deadline'])throw new IdentityServiceException(409);$stamp=IdentityRules::stamp($t);
            $a=DB::table('consents')->where('id',$c->id)->whereNull('revoked_at')->whereNull('patient_profile_id')->update(['patient_profile_id'=>self::CHILD_ID,'updated_at'=>$stamp]);
            $b=DB::table('identity_verifications')->where('id',$v->id)->whereNull('consumed_at')->whereNull('patient_profile_id')->update(['patient_profile_id'=>self::CHILD_ID,'consumed_at'=>$stamp,'updated_at'=>$stamp]);
            $d=DB::table('kiosk_sessions')->where('id',$id)->whereNull('closed_at')->whereNull('patient_profile_id')->update(['patient_profile_id'=>self::CHILD_ID,'closed_at'=>$stamp,'closed_by_user_id'=>$u->id,'close_reason'=>'COMPLETED','updated_at'=>$stamp]);
            if($a!==1||$b!==1||$d!==1)throw new IdentityServiceException(409);
            DB::table('patient_guardians')->insert(['patient_profile_id'=>self::CHILD_ID,'guardian_user_id'=>$u->id,'verified_by_user_id'=>$m['issuer_user_id'],'consent_id'=>$c->id,'relationship'=>'MOTHER','verified_at'=>IdentityRules::stamp($m['verified_at']),'created_at'=>$stamp,'updated_at'=>$stamp]);
            GuardianAudit::write((int)$u->id,$id,'GUARDIAN_GRANTED','patient_profile',self::CHILD_ID);GuardianReceipt::erase($id);
            $this->actor($r,'WARGA');if(now()->timestamp>=$m['deadline'])throw new IdentityServiceException(409);
            return ['patient_id'=>self::CHILD_ID,'consent_id'=>$c->id,'relationship'=>'MOTHER','status'=>'ACTIVE','context_closed'=>true,'next_action'=>'GUARDIAN_VERIFICATION_COMPLETED','simulated'=>true];
        });
    }
    public function cleanup(Request $r,string $id,string $reason,bool $withdraw): array
    {
        if($withdraw?$reason!=='WITHDRAWN':!in_array($reason,IdentityRules::CANCEL_REASONS,true))throw new IdentityServiceException(422);
        return $this->tx(function()use($r,$id,$reason,$withdraw){
            $u=$this->actor($r,$withdraw?'WARGA':'KADER');$m=GuardianReceipt::lock($id);[$k,$s]=$this->context($id);$this->unlinked($s);
            $actor=(int)$u->id;$issuer=(int)$s->opened_by_user_id;
            $locked=DB::table('users')->where('id',$actor)->lockForUpdate()->first();if(!$locked||$locked->role!==$u->role->value)throw new IdentityServiceException(403);
            if($withdraw){if(!GuardianAudit::exists($id,'GUARDIAN_DECIDED',$actor,$id)||($m!==null&&$m['guardian_user_id']!==$actor))throw new IdentityServiceException(403);
                if(GuardianAudit::exists($id,'GUARDIAN_CONTEXT_WITHDRAWN',$actor,$id))throw new IdentityServiceException(409);
                $decision=DB::table('audit_logs')->where('correlation_id',$id)->where('resource_id',$id)->where('action','GUARDIAN_DECIDED')->where('actor_user_id',$actor)->whereRaw("metadata->>'accepted' = 'true'")->exists();if(!$decision)throw new IdentityServiceException(409);
            }elseif($actor!==$issuer)throw new IdentityServiceException(403);
            $cs=DB::table('consents')->where('kiosk_session_id',$id)->orderBy('id')->lockForUpdate()->get();
            $vs=DB::table('identity_verifications')->where('kiosk_session_id',$id)->orderBy('id')->lockForUpdate()->get();
            if($cs->count()>1||$vs->count()>1)throw new IdentityServiceException(409);
            foreach($vs as $v)if($v->consumed_at!==null||$v->patient_profile_id!==null||$v->method!=='GUARDIAN')throw new IdentityServiceException(409);
            $this->actor($r,$withdraw?'WARGA':'KADER');$t=now()->timestamp;$stamp=IdentityRules::stamp($t);
            if($t<IdentityRules::epoch($s->opened_at))throw new IdentityServiceException(409);
            foreach($cs as $c){if($c->purpose!=='GUARDIAN'||$c->consenter_capacity!=='GUARDIAN'||$c->policy_version!=='guardian-demo-v1'||(int)$c->actor_user_id!==$issuer||$c->patient_profile_id!==null||$c->visit_id!==null||$c->accepted!==true||($withdraw&&(int)$c->consenter_user_id!==$actor)||$t<IdentityRules::epoch($c->decided_at)||DB::table('patient_guardians')->where('consent_id',$c->id)->exists())throw new IdentityServiceException(409);
                if($c->revoked_at===null)DB::table('consents')->where('id',$c->id)->update(['revoked_at'=>$stamp,'updated_at'=>$stamp]);}
            foreach($vs as $v){$change=IdentityRules::elapsedState($v->status,false,$t,IdentityRules::epoch($v->expires_at));if($change!==null)DB::table('identity_verifications')->where('id',$v->id)->update($change+['updated_at'=>$stamp]);}
            GuardianReceipt::erase($id);
            if(!$withdraw)DB::table('kiosk_sessions')->where('id',$id)->update(['closed_at'=>$stamp,'closed_by_user_id'=>$actor,'close_reason'=>'CANCELLED','updated_at'=>$stamp]);
            GuardianAudit::write($actor,$id,$withdraw?'GUARDIAN_CONTEXT_WITHDRAWN':'GUARDIAN_CONTEXT_CANCELLED','kiosk_session',$id,$reason);
            return ['context_id'=>$id,'withdrawn'=>$withdraw,'context_closed'=>!$withdraw,'simulated'=>true];
        });
    }
    public function revoke(Request $r,string $consent,string $reason): array
    {
        return $this->tx(function()use($r,$consent,$reason){
            $u=$this->actor($r,'WARGA','KADER');$actor=(int)$u->id;$staff=$u->role->value==='KADER';
            if($reason!==($staff?'RELATIONSHIP_INVALID':'WITHDRAWN'))throw new IdentityServiceException(422);
            $initial=DB::table('consents')->where('id',$consent)->first();if(!$initial)throw new IdentityServiceException(403);
            [$k,$s]=$this->context($initial->kiosk_session_id);
            $g0=DB::table('patient_guardians')->where('consent_id',$consent)->first();if(!$g0||($staff?(int)$g0->verified_by_user_id!==$actor:(int)$g0->guardian_user_id!==$actor))throw new IdentityServiceException(403);
            $issuer=(int)$s->opened_by_user_id;$guardian=(int)$g0->guardian_user_id;
            $locked=DB::table('users')->whereIn('id',[$issuer,$guardian])->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if(($locked[$actor]->role??null)!==$u->role->value)throw new IdentityServiceException(403);
            $p=DB::table('patient_profiles')->where('id',self::CHILD_ID)->lockForUpdate()->first();if(!$p||$p->user_id!==null)throw new IdentityServiceException(409);
            if($staff){if($issuer!==$actor)throw new IdentityServiceException(403);$this->assigned((int)$k->id,$actor);}
            $c=DB::table('consents')->where('id',$consent)->lockForUpdate()->first();
            $v=DB::table('identity_verifications')->where('consent_id',$consent)->where('kiosk_session_id',$s->id)->lockForUpdate()->first();
            $g=DB::table('patient_guardians')->where('id',$g0->id)->lockForUpdate()->first();
            if(!$c||!$v||!$g||$g->patient_profile_id!==self::CHILD_ID||$c->patient_profile_id!==self::CHILD_ID||$s->patient_profile_id!==self::CHILD_ID||$v->patient_profile_id!==self::CHILD_ID||$v->consumed_at===null||$v->method!=='GUARDIAN'||$g->relationship!=='MOTHER'||$c->purpose!=='GUARDIAN'||$c->consenter_capacity!=='GUARDIAN'||$c->policy_version!=='guardian-demo-v1'||$c->accepted!==true||(int)$c->consenter_user_id!==$guardian||(int)$c->actor_user_id!==$issuer||(int)$g->verified_by_user_id!==$issuer||(int)$g->guardian_user_id!==$guardian||!GuardianAudit::exists($s->id,'GUARDIAN_GRANTED',$guardian,self::CHILD_ID))throw new IdentityServiceException(403);
            if($g->revoked_at!==null||$c->revoked_at!==null)throw new IdentityServiceException(409);
            $this->actor($r,$staff?'KADER':'WARGA');$t=now()->timestamp;if($t<IdentityRules::epoch($g->verified_at)||$t<IdentityRules::epoch($c->decided_at))throw new IdentityServiceException(409);$stamp=IdentityRules::stamp($t);
            if(DB::table('patient_guardians')->where('id',$g->id)->whereNull('revoked_at')->update(['revoked_at'=>$stamp,'revocation_reason'=>$reason,'updated_at'=>$stamp])!==1||DB::table('consents')->where('id',$consent)->whereNull('revoked_at')->update(['revoked_at'=>$stamp,'updated_at'=>$stamp])!==1)throw new IdentityServiceException(409);
            GuardianAudit::write($actor,$s->id,'GUARDIAN_REVOKED','consent',$consent,$reason);
            return ['consent_id'=>$consent,'revoked_at'=>$stamp,'status'=>'REVOKED','simulated'=>true];
        });
    }
}
