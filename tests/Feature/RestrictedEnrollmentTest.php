<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Middleware\IdentitySerializedStartSession;
use App\Services\Identity\{IdentityRateLimit,RestrictedEnrollment};
use App\Services\Auth\SyntheticNik;
use App\Models\User;
use Database\Factories\{KioskFactory,KaderAssignmentFactory,KioskServiceDayFactory};
use Database\Seeders\SeedSafety;
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\{Auth,Cache,Crypt,DB,Hash};
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Real web routes, CSRF, encrypted durable sessions and committed PostgreSQL receipts.
 * No test-only enrollment routes, migrations or fixture seeding. */
final class RestrictedEnrollmentTest extends TestCase
{
    private const PASSWORD='SyntheticEnrollmentTestPassword123';
    private const PEER='enrollment_test_peer';
    private bool $safe=false;
    private array $sessions=[],$pairs=[],$users=[],$profiles=[];
    private ?int $kiosk=null;
    private User $kader;
    private array $manifest=[];
    protected function setUp(): void
    {
        parent::setUp();SeedSafety::testing();
        foreach(DB::select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $row)if(DB::table($row->tablename)->count()!==0)throw new \RuntimeException('Nonempty isolated database.');
        $this->safe=true;
        $this->travelTo(Carbon::parse('2026-12-14T08:30:00+07:00'));
        [, $manifest]=\Database\Seeders\ScenarioFixtureSeeder::catalog();$this->manifest=$manifest['scenarios'];
        $this->kader=User::factory()->create(['role'=>'KADER','email'=>'kader@example.test','password'=>self::PASSWORD]);$this->users[]=$this->kader->id;
        $this->kiosk=(int)KioskFactory::new()->create(['status'=>'ACTIVE'])->id;
        KaderAssignmentFactory::new()->create(['user_id'=>$this->kader->id,'kiosk_id'=>$this->kiosk]);
        KioskServiceDayFactory::new()->create(['kiosk_id'=>$this->kiosk,'service_date'=>'2026-12-14']);
        $this->withoutVite();$this->withCredentials();
        $this->app->bind(PreventRequestForgery::class,fn($app)=>new class($app,$app['encrypter']) extends PreventRequestForgery {protected function runningUnitTests(){return false;}});
        config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions','session.lottery'=>[0,100],
            'cache.default'=>'database','cache.limiter'=>'array','cache.stores.database.connection'=>'pgsql','cache.stores.database.table'=>'cache']);
    }
    protected function tearDown(): void
    {
        try{
            DB::purge(self::PEER);DB::purge(IdentitySerializedStartSession::CONNECTION);
            config(['session.driver'=>'array','session.connection'=>null,'session.table'=>'sessions','cache.default'=>'array']);
            if($this->safe){SeedSafety::testing();
                // Identify only canonical accounts created by this isolated fixture graph.
                foreach($this->manifest as $entry){
                    $p=DB::table('patient_profiles')->where('id',$entry['patient_id'])->first();
                    if($p&&$p->user_id!==null&&DB::table('users')->where('id',$p->user_id)->where('email',$entry['email'])->exists()){$this->profiles[]=$p->id;$this->users[]=(int)$p->user_id;}
                }
                if($this->kiosk!==null)$this->pairs=array_merge($this->pairs,DB::table('kiosk_sessions')->where('kiosk_id',$this->kiosk)->pluck('id')->all());
                $this->pairs=array_values(array_unique($this->pairs));$this->users=array_values(array_unique($this->users));$this->sessions=array_values(array_unique($this->sessions));
                $limiter=new RateLimiter(Cache::store('database'));
                $scopes=['enrollment:ip:'.hash('sha256',inet_pton('127.0.0.1')),'ip:'.hash('sha256',inet_pton('127.0.0.1'))];
                // The paired guest probes POST /visits, charged before authentication.
                $scopes[]='f31:ip:'.hash('sha256',inet_pton('127.0.0.1'));
                foreach($this->sessions as $sid)$scopes[]='enrollment:session:'.hash('sha256',$sid);
                foreach($this->pairs as $id)$scopes[]='enrollment:context:'.hash('sha256',$id);
                foreach($this->users as $uid)$scopes[]='enrollment:actor:'.$uid;
                foreach($scopes as $scope)$limiter->clear(IdentityRateLimit::PREFIX.$scope);
                DB::transaction(function(){
                    foreach($this->pairs as $id)DB::table('cache')->where('key',RestrictedEnrollment::PREFIX.$id)->delete();
                    if($this->pairs){
                        DB::table('identity_verifications')->whereIn('kiosk_session_id',$this->pairs)->delete();
                        DB::table('consents')->whereIn('kiosk_session_id',$this->pairs)->delete();
                        DB::table('audit_logs')->whereIn('correlation_id',$this->pairs)->where('action','like','ENROLLMENT_%')->delete();
                        DB::table('kiosk_sessions')->whereIn('id',$this->pairs)->where('kiosk_id',$this->kiosk)->delete();
                    }
                    if($this->kiosk!==null){DB::table('kiosk_service_days')->where('kiosk_id',$this->kiosk)->delete();DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->whereIn('user_id',$this->users)->delete();DB::table('kiosks')->where('id',$this->kiosk)->delete();}
                    if($this->sessions)DB::table('sessions')->whereIn('id',$this->sessions)->where(fn($q)=>$q->whereNull('user_id')->orWhereIn('user_id',$this->users))->delete();
                    if($this->profiles)DB::table('patient_profiles')->whereIn('id',$this->profiles)->delete();
                    if($this->users)DB::table('users')->whereIn('id',$this->users)->delete();
                });
            }
        }finally{$this->travelBack();parent::tearDown();}
    }
    private function browser(?string $id=null): void
    {
        $this->defaultCookies=[];$this->unencryptedCookies=[];
        Auth::forgetGuards();$this->app->forgetInstance('auth.driver');$this->app->forgetInstance('session.store');$this->app['session']->forgetDrivers();
        if($id!==null)$this->withCookie(config('session.cookie'),$id);
    }
    private function retain(): string
    {
        $id=session()->getId();$this->sessions[]=$id;$this->withCookie(config('session.cookie'),$id);
        $pair=session()->get(RestrictedEnrollment::MARKER);if(is_string($pair))$this->pairs[]=$pair;
        return $id;
    }
    private function guest(): array
    {
        $this->browser();$res=$this->get('/warga/login');$sid=$this->retain();$res->assertOk();$this->assertGuest();
        return ['sid'=>$sid,'csrf'=>session()->token()];
    }
    private function loginKader(): array
    {
        $this->browser();$res=$this->get('/login');$this->retain();$res->assertOk();
        $res=$this->post('/login',['email'=>$this->kader->email,'password'=>self::PASSWORD,'_token'=>session()->token()]);$sid=$this->retain();$res->assertRedirect('/dashboard');$this->assertAuthenticatedAs($this->kader);
        return ['sid'=>$sid,'csrf'=>session()->token()];
    }
    private function raw(array $browser,string $path,string $raw,bool $csrf=true,string $type='application/json'): \Illuminate\Testing\TestResponse
    {
        $this->browser($browser['sid']);
        $headers=['CONTENT_TYPE'=>$type,'HTTP_ACCEPT'=>'application/json','REMOTE_ADDR'=>'127.0.0.1'];
        if($csrf)$headers['HTTP_X_CSRF_TOKEN']=$browser['csrf'];
        $res=$this->call('POST','/api/v1/enrollment/'.$path,[], $this->prepareCookiesForRequest(),[],$headers,$raw);
        if($res->baseResponse->headers->getCookies())$this->retain();
        $pair=$res->json('data.pairing_id');if(is_string($pair))$this->pairs[]=$pair;
        $this->assertStringContainsString('no-store',(string)$res->headers->get('Cache-Control'));
        return $res;
    }
    private function api(array $b,string $path,array $data=[]): \Illuminate\Testing\TestResponse{return $this->raw($b,$path,json_encode((object)$data,JSON_THROW_ON_ERROR));}
    private function challenge(array $g): string{return $this->api($g,'pairing/start')->assertStatus(201)->json('data.pairing_id');}
    private function authorize(array $k,string $id,string $subject='P01'): string
    {return $this->api($k,'pairing/authorize',['pairing_id'=>$id,'kiosk_id'=>$this->kiosk,'subject_ref'=>$subject])->assertStatus(201)->json('data.pairing_code');}
    private function paired(string $subject='P01'): array
    {
        $g=$this->guest();$k=$this->loginKader();$id=$this->challenge($g);$code=$this->authorize($k,$id,$subject);
        $this->api($g,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$code])->assertOk()->assertJsonPath('data.state','PAIRED');
        return [$g,$k,$id,$code];
    }
    private function proof(string $subject='P01'): array
    {
        [$g,$k,$id,$code]=$this->paired($subject);
        $this->api($g,'consent',['pairing_id'=>$id,'accepted'=>true,'policy_version'=>'identity-demo-v1'])->assertOk();
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>$subject.'_OK'])->assertOk()->assertJsonPath('data.status','VERIFIED');
        return [$g,$k,$id,$code];
    }
    private function complete(array $g,string $id,string $password=self::PASSWORD,?string $confirm=null): \Illuminate\Testing\TestResponse
    {return $this->api($g,'complete',['pairing_id'=>$id,'password'=>$password,'password_confirmation'=>$confirm??$password]);}
    private function receipt(string $id): array
    {
        $raw=DB::table('cache')->where('key',RestrictedEnrollment::PREFIX.$id)->value('value');$this->assertIsString($raw);
        return json_decode(Crypt::decryptString($raw),true,16,JSON_THROW_ON_ERROR);
    }
    private function assertNoAccount(): void
    {
        $this->assertSame(0,DB::table('users')->where('role','WARGA')->count());$this->assertSame(0,DB::table('patient_profiles')->count());
        $this->assertSame(0,DB::table('consents')->count());$this->assertSame(0,DB::table('identity_verifications')->count());$this->assertSame(0,DB::table('visits')->count());
    }
    public function test_actual_guest_enrollment_atomic_linkage_and_real_nik_login(): void
    {
        [$g,$k,$id]=$this->proof();$receipt=$this->receipt($id);$this->assertNoAccount();
        $this->assertSame('VERIFIED',$receipt['state']);$this->assertSame(900,$receipt['deadline']-$receipt['verification_started']);
        $this->assertSame(0,DB::table('audit_logs')->where('correlation_id',$id)->where('actor_type','HUMAN')->where('action','<>','ENROLLMENT_RESERVED')->count());
        $result=$this->complete($g,$id)->assertStatus(201)->assertExactJson(['data'=>['next_action'=>'WARGA_LOGIN','simulated'=>true]]);$this->assertGuest();
        $fresh=session()->getId();$this->assertNotSame($g['sid'],$fresh);$this->assertNotSame($g['csrf'],session()->token());$this->assertFalse(DB::table('sessions')->where('id',$g['sid'])->exists());
        $uid=DB::table('users')->where('email',$this->manifest['P01']['email'])->value('id');$this->assertNotNull($uid);$this->users[]=(int)$uid;$pid=$this->manifest['P01']['patient_id'];$this->profiles[]=$pid;
        $p=DB::table('patient_profiles')->where('id',$pid)->sole();$this->assertSame((int)$uid,(int)$p->user_id);$this->assertSame(SyntheticNik::SCENARIOS['P01'],$p->synthetic_identity);
        $this->assertTrue(Hash::check(self::PASSWORD,DB::table('users')->where('id',$uid)->value('password')));
        $c=DB::table('consents')->where('kiosk_session_id',$id)->sole();$v=DB::table('identity_verifications')->where('kiosk_session_id',$id)->sole();
        $this->assertSame('SELF',$c->consenter_capacity);$this->assertTrue($c->accepted);$this->assertSame((int)$uid,(int)$c->actor_user_id);$this->assertSame((int)$uid,(int)$c->consenter_user_id);$this->assertSame($pid,$c->patient_profile_id);
        $this->assertSame($receipt['decided'],\App\Services\Identity\IdentityRules::epoch($c->decided_at));$this->assertSame($receipt['verified'],\App\Services\Identity\IdentityRules::epoch($v->verified_at));
        $this->assertSame($c->id,$v->consent_id);$this->assertSame($pid,$v->patient_profile_id);$this->assertSame((int)$uid,(int)$v->actor_user_id);$this->assertNotNull($v->consumed_at);$this->assertSame($pid,DB::table('kiosk_sessions')->where('id',$id)->value('patient_profile_id'));
        $this->assertFalse(DB::table('cache')->where('key',RestrictedEnrollment::PREFIX.$id)->exists());$this->assertSame(0,DB::table('visits')->count());
        $b=['sid'=>$fresh,'csrf'=>session()->token()];$this->complete($b,$id)->assertForbidden();
        $this->browser($fresh);$login=$this->post('/warga/login',['nik'=>SyntheticNik::SCENARIOS['P01'],'password'=>self::PASSWORD,'_token'=>$b['csrf']]);$this->retain();$login->assertRedirect('/dashboard');$this->assertAuthenticatedAs(User::findOrFail($uid));
    }
    public function test_pairing_is_bound_to_original_guest_and_three_wrong_attempts_are_durable(): void
    {
        $g=$this->guest();$other=$this->guest();$k=$this->loginKader();$id=$this->challenge($g);$code=$this->authorize($k,$id);
        $this->api($other,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$code])->assertForbidden();$this->assertSame(0,$this->receipt($id)['attempts']);
        $wrong=$code==='00000000'?'00000001':'00000000';
        for($i=1;$i<=3;$i++){$this->api($g,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$wrong])->assertForbidden();if($i<3)$this->assertSame($i,$this->receipt($id)['attempts']);}
        $this->api($g,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$code])->assertStatus(409);
        $this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();$this->assertNotNull(DB::table('kiosk_sessions')->where('id',$id)->value('closed_at'));$this->assertNoAccount();
    }
    public function test_pairing_299_seconds_authorized_and_300_seconds_rejected(): void
    {
        $g=$this->guest();$k=$this->loginKader();$id=$this->challenge($g);$this->travel(299)->seconds();$code=$this->authorize($k,$id);
        $this->travel(1)->seconds();$this->api($g,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$code])->assertStatus(409);$this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();$this->assertNoAccount();
    }
    public function test_verification_expiry_at_900_seconds_rejects_even_active_guest_session(): void
    {
        [$g,$k,$id]=$this->proof();$this->travel(899)->seconds();$this->complete($g,$id,'short')->assertStatus(422);
        $this->travel(1)->seconds();$this->complete($g,$id)->assertStatus(409);$this->assertNoAccount();
    }
    public function test_withdrawal_erases_receipt_and_original_kader_can_cancel_after_assignment_loss(): void
    {
        [$g,$k,$id]=$this->proof();$this->api($g,'cancel',['pairing_id'=>$id])->assertOk();$this->complete($g,$id)->assertForbidden();
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();$this->assertNoAccount();
    }
    public function test_role_boundaries_csrf_and_strict_body_contract(): void
    {
        $g=$this->guest();$k=$this->loginKader();$this->api($k,'pairing/start')->assertForbidden();$this->api($g,'pairing/authorize')->assertUnauthorized();
        $this->raw($g,'pairing/start','{}',false)->assertStatus(419);
        $this->raw($g,'pairing/start','[]')->assertStatus(422);$this->raw($g,'pairing/start','{"subject_ref":"P01"}')->assertStatus(422);
        $this->raw($g,'pairing/start','{}',true,'text/plain')->assertStatus(415);$this->raw($g,'pairing/start',str_repeat(' ',16385))->assertStatus(413);
        $this->raw($g,'pairing/start?subject_ref=P01','{}')->assertStatus(422);
        $this->raw($g,'complete','{"password":"x","password":"y"}')->assertStatus(422);
        $this->assertNoAccount();$this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    /** A synthetic conflict fixture, not an enrollment request. Preserve factory safety. */
    private function createConflictingAccount(): void
    {
        $this->assertTrue($this->safe);
        $previous=['session.driver'=>config('session.driver'),'cache.default'=>config('cache.default')];
        $this->assertSame(['session.driver'=>'database','cache.default'=>'database'],$previous);
        // FixtureFactory calls SeedSafety::testing(), which requires array drivers.
        // Only fixture creation runs with this temporary configuration; no HTTP call.
        try {
            config(['session.driver'=>'array','cache.default'=>'array']);
            SeedSafety::testing();
            $u=User::factory()->create(['role'=>'WARGA','email'=>$this->manifest['P01']['email'],'password'=>self::PASSWORD]);
            $this->users[]=$u->id;
        } finally {
            config($previous);
        }
        $this->assertSame('database',config('session.driver'));
        $this->assertSame('database',config('cache.default'));
        $this->assertSame(1,DB::table('users')->where('id',$u->id)->where('email',$this->manifest['P01']['email'])->where('role','WARGA')->count());
    }
    public function test_ineligible_subjects_and_existing_orphan_account_are_denied(): void
    {
        $g=$this->guest();$k=$this->loginKader();$id=$this->challenge($g);
        foreach(['A01','C01'] as $subject)$this->api($k,'pairing/authorize',['pairing_id'=>$id,'kiosk_id'=>$this->kiosk,'subject_ref'=>$subject])->assertForbidden();
        $this->createConflictingAccount();
        $this->api($k,'pairing/authorize',['pairing_id'=>$id,'kiosk_id'=>$this->kiosk,'subject_ref'=>'P01'])->assertStatus(409);
        $this->assertSame(0,DB::table('kiosk_sessions')->count());$this->assertSame(0,DB::table('patient_profiles')->count());
    }
    public function test_decline_and_cross_subject_fixture_do_not_materialize_consent(): void
    {
        [$g,$k,$id]=$this->paired();$this->api($g,'consent',['pairing_id'=>$id,'accepted'=>true,'policy_version'=>'identity-demo-v1'])->assertOk();
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>'P02_OK'])->assertForbidden();
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>'P01_MISMATCH'])->assertStatus(422);$this->complete($g,$id)->assertStatus(409);
        $this->api($g,'cancel',['pairing_id'=>$id])->assertOk();$this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();
        [$g2,$k2,$id2]=$this->paired();$this->api($g2,'consent',['pairing_id'=>$id2,'accepted'=>false,'policy_version'=>'identity-demo-v1'])->assertOk()->assertJsonPath('data.accepted',false);$this->complete($g2,$id2)->assertForbidden();$this->assertNoAccount();
    }
    public function test_conflict_after_proof_and_password_validation_preserve_receipt(): void
    {
        [$g,$k,$id]=$this->proof();$this->complete($g,$id,'short')->assertStatus(422);$this->complete($g,$id,self::PASSWORD,'different-valid-password')->assertStatus(422);
        $this->complete($g,$id,str_repeat('x',73))->assertStatus(422);$this->complete($g,$id,str_repeat('é',37))->assertStatus(422);$this->assertNoAccount();
        $this->createConflictingAccount();
        $this->complete($g,$id)->assertStatus(409);$this->assertSame('VERIFIED',$this->receipt($id)['state']);$this->assertSame(0,DB::table('patient_profiles')->count());
    }
    public function test_registration_rolls_back_on_failure_after_canonical_evidence_insert(): void
    {
        [$g,$k,$id]=$this->proof();$inject=true;
        DB::listen(function($q)use(&$inject){if($inject&&str_starts_with(strtolower($q->sql),'insert into "identity_verifications"')){$inject=false;throw new \RuntimeException('Synthetic transaction rollback probe.');}});
        $this->complete($g,$id)->assertStatus(500);$this->assertFalse($inject);$this->assertNoAccount();$this->assertNull(DB::table('kiosk_sessions')->where('id',$id)->value('patient_profile_id'));
        $this->assertSame('VERIFIED',$this->receipt($id)['state']);
        $this->complete($g,$id)->assertStatus(201);
    }
    public function test_independent_pg_session_and_subject_lock_contention_fail_closed(): void
    {
        [$g,$k,$id]=$this->proof();config(['database.connections.'.self::PEER=>config('database.connections.pgsql')]);$peer=DB::connection(self::PEER);
        $this->assertNotSame(DB::selectOne('select pg_backend_pid() as pid')->pid,$peer->selectOne('select pg_backend_pid() as pid')->pid);
        foreach([[IdentitySerializedStartSession::LOCK_NAMESPACE,$g['sid']],['sehati.enrollment.subject.v1','P01']] as [$namespace,$key]){
            $peer->beginTransaction();try{$held=$peer->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',[$namespace,$key]);$this->assertTrue($held->held);$this->complete($g,$id)->assertStatus(409);}finally{$peer->rollBack();}
            $this->assertNoAccount();$this->assertSame('VERIFIED',$this->receipt($id)['state']);
        }
        $this->complete($g,$id)->assertStatus(201);
    }
    public function test_deleted_guest_session_cannot_redeem_or_restore_receipt_binding(): void
    {
        [$g,$k,$id]=$this->proof();DB::table('sessions')->where('id',$g['sid'])->delete();
        $this->complete($g,$id)->assertStatus(419);$this->assertFalse(DB::table('sessions')->where('id',$g['sid'])->exists());$this->assertNoAccount();
    }
    public function test_assignment_loss_before_completion_denies_registration(): void
    {
        [$g,$k,$id]=$this->proof();DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->complete($g,$id)->assertForbidden();$this->assertNoAccount();$this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();
    }
    public function test_p02_at_899_seconds_with_72_byte_unicode_password(): void
    {
        [$g,$k,$id]=$this->proof('P02');$this->travel(899)->seconds();$password=str_repeat('é',36);
        $this->complete($g,$id,$password)->assertStatus(201);
        $p=DB::table('patient_profiles')->where('id',$this->manifest['P02']['patient_id'])->sole();
        $this->assertNull($p->birth_date);$this->assertSame('F',$p->sex);$this->assertSame(SyntheticNik::SCENARIOS['P02'],$p->synthetic_identity);
        $this->assertTrue(Hash::check($password,DB::table('users')->where('id',$p->user_id)->value('password')));
    }
    public function test_p03_enrollment_uses_manifest_uuid_and_preserves_unknown_birth_date(): void
    {
        [$g,$k,$id]=$this->proof('P03');$this->complete($g,$id)->assertStatus(201);
        $p=DB::table('patient_profiles')->where('id',$this->manifest['P03']['patient_id'])->sole();
        $this->assertNull($p->birth_date);$this->assertSame('M',$p->sex);$this->assertSame(SyntheticNik::SCENARIOS['P03'],$p->synthetic_identity);
    }
    public function test_existing_orphan_profile_cannot_be_adopted(): void
    {
        $g=$this->guest();$k=$this->loginKader();$id=$this->challenge($g);$pid=$this->manifest['P01']['patient_id'];
        DB::table('patient_profiles')->insert(['id'=>$pid,'name'=>'Siti Aminah','birth_date'=>'1968-05-12','sex'=>'F','synthetic_identity'=>SyntheticNik::SCENARIOS['P01'],'created_at'=>now(),'updated_at'=>now()]);$this->profiles[]=$pid;
        $this->api($k,'pairing/authorize',['pairing_id'=>$id,'kiosk_id'=>$this->kiosk,'subject_ref'=>'P01'])->assertStatus(409);
        $this->assertNull(DB::table('patient_profiles')->where('id',$pid)->value('user_id'));$this->assertSame(0,DB::table('users')->where('role','WARGA')->count());
    }
    public function test_paired_guest_cannot_access_existing_identity_or_patient_routes(): void
    {
        [$g,$k,$id]=$this->paired();
        foreach(['/api/v1/identity/verifications','/api/v1/patients','/api/v1/visits'] as $path){
            $this->browser($g['sid']);$res=$this->postJson($path,[],['X-CSRF-TOKEN'=>$g['csrf']]);$this->retain();$res->assertUnauthorized();
        }
        $this->assertNoAccount();
    }

    public function test_tampered_receipt_fails_closed_but_issuer_can_clean_reservation(): void
    {
        [$g,$k,$id]=$this->proof();DB::table('cache')->where('key',RestrictedEnrollment::PREFIX.$id)->update(['value'=>'invalid-ciphertext']);
        $this->complete($g,$id)->assertStatus(503);$this->assertNoAccount();
        $this->api($k,'reservation/cancel',['context_id'=>$id])->assertOk();$this->assertFalse(DB::table('cache')->where('key',RestrictedEnrollment::PREFIX.$id)->exists());
    }
    public function test_explicit_consent_and_one_time_pairing_and_verification(): void
    {
        [$g,$k,$id,$code]=$this->paired();$m=$this->receipt($id);
        $this->assertArrayNotHasKey('code_digest',$m);$this->assertSame('PAIRED',$m['state']);
        $this->api($g,'pairing/redeem',['pairing_id'=>$id,'pairing_code'=>$code])->assertStatus(409);
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>'P01_OK'])->assertStatus(409);
        $this->api($g,'consent',['pairing_id'=>$id,'accepted'=>true,'policy_version'=>'identity-demo-v1'])->assertOk();
        $this->api($g,'consent',['pairing_id'=>$id,'accepted'=>true,'policy_version'=>'identity-demo-v1'])->assertStatus(409);
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>'P01_OK'])->assertOk();
        $this->api($g,'verify',['pairing_id'=>$id,'fixture_id'=>'P01_OK'])->assertStatus(409);
        $this->assertNoAccount();
    }

}
