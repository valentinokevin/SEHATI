<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Integrations\Identity\{FixtureCase,FixtureRegistry,IdentityData,OcrResult,ProviderResult};
use App\Integrations\OCR\{OcrProvider,MockOcrProvider};
use App\Integrations\Dukcapil\{DukcapilProvider,MockDukcapilProvider};
use App\Models\User;
use App\Services\Auth\SessionSecurity;
use App\Services\Identity\{IdentityPreActivationLifecycle,IdentityPersistedSession,IdentityConsentService,IdentityRules,IdentityServiceException,IdentityServices,IdentityVerificationService,PreVisitContextService};
use Database\Factories\{KioskFactory,KaderAssignmentFactory,KioskServiceDayFactory};
use Database\Seeders\SeedSafety;
use Illuminate\Http\Request;
use Illuminate\Session\{Store,ArraySessionHandler};
use Illuminate\Support\Facades\{Auth,DB};
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Committed synthetic setup is necessary to test two independently connected PG sessions.
 * Never run on another database. Cleanup only this test's exact synthetic graph. */
final class IdentityHttpCandidateTest extends TestCase
{
    private const PEER='f214b_peer';
    private array $userIds=[];
    private array $profileIds=[];
    private array $profileSnapshot=[];
    private array $userSnapshot=[];
    private array $sessionIds=[];
    private IdentityPreActivationLifecycle $lifecycle;
    private ?int $kiosk=null;
    private bool $safe=false;
    private User $k,$w,$other,$guardian,$doctor;
    private Request $kr,$wr,$otherR,$gr;
    private FixtureRegistry $registry;
    private PreVisitContextService $contexts;
    private IdentityConsentService $consents;
    private IdentityVerificationService $verification;
    private int $ocrCalls=0,$providerCalls=0;
    private ?\Closure $duringOcr=null,$duringProvider=null;
    protected function setUp(): void
    {
        parent::setUp();SeedSafety::testing();
        foreach(DB::select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $row){
            if(DB::table($row->tablename)->count()!==0)throw new \RuntimeException('Nonempty isolated test database; no fixture writes.');
        }
        $this->safe=true;
        $this->travelTo(Carbon::parse('2026-12-14T08:30:00+07:00'));
        DB::transaction(function(){
            foreach(['k'=>['KADER','kader@example.test'],'w'=>['WARGA','warga@example.test'],'other'=>['WARGA','warga-p02@example.test'],'guardian'=>['WARGA','guardian-f2@example.test'],'doctor'=>['DOKTER','dokter@example.test']] as $key=>[$role,$email]){
                $this->$key=User::factory()->create(['role'=>$role,'email'=>$email,'password'=>'SyntheticF213TestPassword123']);$this->userIds[]=$this->$key->id;
            }
            [, $manifest]=\Database\Seeders\ScenarioFixtureSeeder::catalog();
            foreach(['P01'=>[$this->w,'0000000000000001','Siti Aminah','1968-05-12','F'], 'P02'=>[$this->other,'0000000000000002','Warga Demo Hijau',null,'F']] as $subject=>[$owner,$nik,$name,$dob,$sex]){
                $id=$manifest['scenarios'][$subject]['patient_id'];
                (new \App\Models\PatientProfile())->forceFill(['id'=>$id,'user_id'=>$owner->id,'synthetic_identity'=>$nik,'name'=>$name,'birth_date'=>$dob,'sex'=>$sex])->saveOrFail();
                $this->profileIds[]=$id;
            }
            $this->kiosk=(int)KioskFactory::new()->create(['status'=>'ACTIVE'])->id;
            KaderAssignmentFactory::new()->create(['user_id'=>$this->k->id,'kiosk_id'=>$this->kiosk]);
            KioskServiceDayFactory::new()->create(['kiosk_id'=>$this->kiosk,'service_date'=>'2026-12-14']);
        });
        $this->profileSnapshot=DB::table('patient_profiles')->orderBy('id')->get()->map(fn($r)=>(array)$r)->all();
        $this->userSnapshot=DB::table('users')->orderBy('id')->get()->map(fn($r)=>(array)$r)->all();
        $this->kr=$this->request($this->k);$this->wr=$this->request($this->w);$this->otherR=$this->request($this->other);$this->gr=$this->request($this->guardian);
        $this->registry=FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));
        $this->contexts=new PreVisitContextService($this->registry);$this->consents=new IdentityConsentService($this->contexts);
        $ocr=new class(new MockOcrProvider($this->registry),function(){++$this->ocrCalls;if($this->duringOcr)($this->duringOcr)();}) implements OcrProvider {
            public function __construct(private OcrProvider $inner,private \Closure $hook){}
            public function extract(FixtureCase $case): OcrResult {($this->hook)();return $this->inner->extract($case);}
        };
        $provider=new class(new MockDukcapilProvider($this->registry),function(){++$this->providerCalls;if($this->duringProvider)($this->duringProvider)();}) implements DukcapilProvider {
            public function __construct(private DukcapilProvider $inner,private \Closure $hook){}
            public function verify(IdentityData $identity,FixtureCase $case): ProviderResult {($this->hook)();return $this->inner->verify($identity,$case);}
        };
        $this->lifecycle=new IdentityPreActivationLifecycle($this->contexts);
        $this->verification=new IdentityVerificationService($this->registry,$this->contexts,$this->consents,$ocr,$provider);
    }
    protected function tearDown(): void
    {
        try{
            DB::setDefaultConnection('pgsql');DB::purge(self::PEER);DB::purge(\App\Http\Middleware\IdentitySerializedStartSession::CONNECTION);
            config(['session.driver'=>'array','session.connection'=>null,'session.table'=>'sessions']);
            if($this->safe){SeedSafety::testing();
                // Only delete test-owned rows, in FK order. No TRUNCATE, migration or general cleanup.
                DB::transaction(function(){
                    if($this->kiosk!==null){
                        $sessions=DB::table('kiosk_sessions')->where('kiosk_id',$this->kiosk)->pluck('id')->all();
                        if($sessions){DB::table('identity_verifications')->whereIn('kiosk_session_id',$sessions)->delete();DB::table('consents')->whereIn('kiosk_session_id',$sessions)->delete();DB::table('audit_logs')->whereIn('correlation_id',$sessions)->whereIn('actor_user_id',$this->userIds)->delete();DB::table('kiosk_sessions')->whereIn('id',$sessions)->where('kiosk_id',$this->kiosk)->delete();}
                        DB::table('kiosk_service_days')->where('kiosk_id',$this->kiosk)->delete();DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->whereIn('user_id',$this->userIds)->delete();DB::table('kiosks')->where('id',$this->kiosk)->delete();
                    }
                    if($this->sessionIds)DB::table('sessions')->whereIn('id',$this->sessionIds)->where(function($q){$q->whereIn('user_id',$this->userIds)->orWhereNull('user_id');})->delete();
                    if($this->profileIds)DB::table('patient_profiles')->whereIn('id',$this->profileIds)->delete();
                    // History reauthentication has its own correlation ID outside the kiosk fixture.
                    DB::table('audit_logs')->whereIn('actor_user_id', $this->userIds)
                        ->where('resource_type', 'history')
                        ->whereIn('action', ['HISTORY_REAUTH_CONFIRMED', 'HISTORY_REAUTH_REJECTED'])->delete();
                    if($this->userIds)DB::table('users')->whereIn('id',$this->userIds)->delete();
                });
            }
        }finally{$this->travelBack();parent::tearDown();}
    }
    private function request(User $u): Request
    {
        $r=Request::create('/internal-test','POST');$store=new Store('f213_test',new ArraySessionHandler(15));$store->start();$r->setLaravelSession($store);SessionSecurity::start($r,$u);return $r;
    }
    private function act(User $u): void {Auth::guard('web')->setUser($u);}
    private function deny(int $status,callable $call): void
    {
        try{$call();$this->fail('Expected safe identity rejection.');}catch(IdentityServiceException $e){$this->assertSame($status,$e->httpStatus);}
    }
    private function reserve(string $mode='WARGA_SELF',string $subject='P01',?User $participant=null): array
    {
        $this->act($this->k);return $this->contexts->reserve($this->kr,$this->kiosk,$mode,$subject,$mode==='KADER_RECORDED_SUBJECT'?null:(int)($participant??$this->w)->id);
    }
    private function adult(bool $accepted=true): array
    {
        $x=$this->reserve();$this->act($this->w);$c=$this->consents->decide($this->wr,$x['context_id'],$accepted,'identity-demo-v1',$x['handoff_token']);return [$x['context_id'],$c['consent_id'],$x['handoff_token']];
    }
    private function verify(string $ctx,string $c,string $fixture='P01_OK'): array {return $this->verification->verify($this->wr,$ctx,$c,$fixture);}
    private function peer(): \Illuminate\Database\Connection
    {
        config(['database.connections.'.self::PEER=>config('database.connections.pgsql')]);
        $peer=DB::connection(self::PEER);$sql="SELECT pg_backend_pid() AS pid,current_database() AS db,current_user AS role,host(inet_server_addr()) AS addr,inet_server_port() AS port,current_schema() AS schema,current_setting('server_version_num')::int AS version";
        $a=DB::connection('pgsql')->selectOne($sql);$b=$peer->selectOne($sql);
        $this->assertNotSame($a->pid,$b->pid);$this->assertSame('sehati_test',$b->db);$this->assertSame('postgres',$b->role);$this->assertSame($a->addr,$b->addr);$this->assertSame(5432,(int)$b->port);$this->assertSame('public',$b->schema);$this->assertSame((int)$a->version,(int)$b->version);return $peer;
    }
    private function onPeer(callable $call): mixed {DB::setDefaultConnection(self::PEER);try{return $call();}finally{DB::setDefaultConnection('pgsql');}}

    private function browser(?string $id=null): void
    {
        $this->defaultCookies=[];$this->unencryptedCookies=[];
        Auth::forgetGuards();$this->app->forgetInstance('auth.driver');$this->app->forgetInstance('session.store');$this->app['session']->forgetDrivers();
        if ($id!==null) $this->withCookie(config('session.cookie'),$id);
    }
    private function httpSetup(): void
    {
        config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions','session.lottery'=>[0,100]]);
        $this->withoutVite();$this->withCredentials();
        \Tests\Support\IdentityCandidateRoutes::register();
        $this->app->bind(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,fn($app)=>new class($app,$app['encrypter']) extends \Illuminate\Foundation\Http\Middleware\PreventRequestForgery {
            protected function runningUnitTests(){return false;}
        });
    }
    private function remember(): string { $id=session()->getId();$this->sessionIds[]=$id;$this->withCookie(config('session.cookie'),$id);return $id; }
    private ?string $encryptedCookie = null;
    private function loginHttp(User $u): string
    {
        $this->browser();$this->get('/login')->assertOk();$this->remember();
        $login=$this->post(PortalLoginFixture::path($u),PortalLoginFixture::payload($u,'SyntheticF213TestPassword123')+['_token'=>session()->token()])->assertRedirect('/dashboard');
        $this->encryptedCookie=null;
        foreach($login->baseResponse->headers->getCookies() as $cookie) if($cookie->getName()===config('session.cookie')) $this->encryptedCookie=$cookie->getValue();
        $this->assertAuthenticatedAs($u);return $this->remember();
    }
    private function api(string $uri,array $body): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/v1/identity/'.$uri,$body,['X-CSRF-TOKEN'=>session()->token()]);
    }
    public function test_candidate_http_end_to_end_and_independent_withdrawal(): void
    {
        $this->httpSetup();$k=$this->loginHttp($this->k);
        $x=$this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id])->assertStatus(201)->json('data');
        $w=$this->loginHttp($this->w);
        $c=$this->api('consents',['context_id'=>$x['context_id'],'accepted'=>true,'policy_version'=>'identity-demo-v1','handoff_token'=>$x['handoff_token']])->assertStatus(201)->json('data.consent_id');
        $this->api('verifications',['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>'P01_OK'])->assertStatus(201)->assertJsonPath('data.status','VERIFIED')->assertJsonPath('data.masked_profile',null)->assertJsonPath('data.simulated',true);
        $this->api('verifications',['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>'P01_OK'])->assertStatus(409);
        $this->api('consents/'.$c.'/revoke',['reason'=>'WITHDRAWN'])->assertOk();
        $this->browser($k);$this->get('/kader/kiosk/activate')->assertOk();$this->remember();
        $this->api('contexts/'.$x['context_id'].'/cancel',['reason'=>'ABANDONED'])->assertOk();
        $this->assertSame($this->profileSnapshot,DB::table('patient_profiles')->orderBy('id')->get()->map(fn($r)=>(array)$r)->all());$this->assertSame(0,DB::table('visits')->count());
    }
    public function test_real_http_csrf_and_role_and_strict_body(): void
    {
        $this->httpSetup();$this->loginHttp($this->w);
        $this->postJson('/api/v1/identity/verifications',[])->assertStatus(419);
        $this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id])->assertForbidden();
        $this->api('verifications',['actor_user_id'=>$this->w->id])->assertStatus(422);
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_same_session_http_logout_contends_and_old_cookie_does_not_return(): void
    {
        $this->httpSetup();$id=$this->loginHttp($this->w);$csrf=session()->token();$peer=$this->peer();$peer->beginTransaction();
        try{
            $locked=$peer->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',[\App\Http\Middleware\IdentitySerializedStartSession::LOCK_NAMESPACE,$id]);
            $this->assertTrue($locked->held);
            $this->post('/logout',['_token'=>$csrf])->assertStatus(409);
            $this->assertTrue($peer->table('sessions')->where('id',$id)->exists());
        }finally{$peer->rollBack();}
        $this->post('/logout',['_token'=>$csrf])->assertRedirect('/warga/login');$this->remember();
        $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
        $this->browser($id);$this->get('/warga/identity/choose')->assertRedirect('/warga/login');$fresh=$this->remember();
        $this->assertNotSame($id,$fresh);$this->assertGuest();$this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
    }
    public function test_http_deleted_persisted_session_does_not_write_back_or_authorize(): void
    {
        $this->httpSetup();$id=$this->loginHttp($this->w);$peer=$this->peer();
        \Illuminate\Support\Facades\Route::middleware(['web','auth'])->get('/api/v1/identity-test-session-loss',function(Request $r)use($peer,$id){
            $peer->table('sessions')->where('id',$id)->delete();
            try{DB::transaction(fn()=>(new IdentityPersistedSession())->assertCurrent($r,Auth::guard('web')->user()));}
            catch(IdentityServiceException $e){return response()->json(['denied'=>true],$e->httpStatus);}
            return response()->json(['denied'=>false],500);
        });
        $this->getJson('/api/v1/identity-test-session-loss')->assertStatus(503)->assertJsonMissingPath('denied');
        $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
        $this->browser($id);$this->get('/warga/identity/choose')->assertRedirect('/warga/login');$this->remember();$this->assertGuest();
        $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
    }
    public function test_closed_pending_attempt_reconciled_on_later_reservation(): void
    {
        [$ctx,$c]=$this->adult();$this->duringProvider=function(){throw new \RuntimeException('synthetic failure');};
        $this->deny(503,fn()=>$this->verify($ctx,$c));$old=DB::table('identity_verifications')->first();
        $this->act($this->k);$this->contexts->cancel($this->kr,$ctx,'ABANDONED');
        $this->assertSame('PENDING',DB::table('identity_verifications')->where('id',$old->id)->value('status'));
        $this->travel(900)->seconds();$this->kr=$this->request($this->k);$this->reserve();
        $this->assertSame('FAILED',DB::table('identity_verifications')->where('id',$old->id)->value('status'));
        $this->assertSame('TIMEOUT',DB::table('identity_verifications')->where('id',$old->id)->value('outcome_code'));
        $this->assertSame(1,DB::table('audit_logs')->where('resource_id',$old->id)->where('action','VERIFICATION_EXPIRED')->count());
    }
    public function test_revoked_expired_attempt_is_reconciled_without_new_provider_call(): void
    {
        [$ctx,$c]=$this->adult();$this->duringProvider=function(){throw new \RuntimeException('synthetic failure');};
        $this->deny(503,fn()=>$this->verify($ctx,$c));$old=DB::table('identity_verifications')->first();
        $this->travel(900)->seconds();$this->wr=$this->request($this->w);$this->act($this->w);
        $this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN');
        $this->assertSame('FAILED',DB::table('identity_verifications')->where('id',$old->id)->value('status'));
        $this->assertSame('TIMEOUT',DB::table('identity_verifications')->where('id',$old->id)->value('outcome_code'));
        $this->assertSame(1,$this->providerCalls);
    }
    public function test_http_provider_failure_statuses_and_no_store(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);
        $x=$this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id])->assertStatus(201)->json('data');
        $this->loginHttp($this->w);$c=$this->api('consents',['context_id'=>$x['context_id'],'accepted'=>true,'policy_version'=>'identity-demo-v1','handoff_token'=>$x['handoff_token']])->assertStatus(201)->json('data.consent_id');
        foreach(['P01_MISMATCH'=>[422,'MISMATCH'],'P01_TIMEOUT'=>[503,'TIMEOUT'],'P01_UNAVAILABLE'=>[503,'UNAVAILABLE'],'P01_NO_TEXT'=>[422,'OCR_FAILED'],'P01_NOT_FOUND'=>[422,'NOT_FOUND']] as $fixture=>[$status,$outcome]){
            $res=$this->api('verifications',['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>$fixture])->assertStatus($status)->assertJsonPath('data.status','FAILED')->assertJsonPath('data.outcome_code',$outcome);
            $this->assertStringContainsString('no-store',(string)$res->baseResponse->headers->get('Cache-Control'));
            foreach(['0000000000000001','0000000000000099','Siti Aminah','1968-05-12','Demo Mismatch P01','warga@example.test'] as $private) $this->assertFalse(str_contains($res->getContent(),$private),'Identity result disclosed private fixture data.');
        }
        $this->assertSame(5,DB::table('identity_verifications')->where('status','FAILED')->count());
    }
    public function test_http_scoped_recovery_no_automatic_adoption(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);$body=['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id];
        $x=$this->api('contexts',$body)->assertStatus(201)->json('data');
        $this->post('/logout',['_token'=>session()->token()])->assertRedirect('/login');$this->remember();$this->loginHttp($this->k);
        $this->api('contexts',$body)->assertStatus(409)->assertJsonPath('recoverable_context_id',$x['context_id']);
        $this->assertNull(session()->get(PreVisitContextService::MARKER));
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->api('contexts',$body)->assertForbidden()->assertJsonMissingPath('recoverable_context_id');
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$x['context_id'])->value('closed_at'));
    }
    public function test_http_verification_actor_rate_limit(): void
    {
        $this->httpSetup();$this->loginHttp($this->w);
        for($i=0;$i<10;$i++)$this->api('verifications',['unknown_field'=>true])->assertStatus(422);
        $this->api('verifications',['unknown_field'=>true])->assertStatus(429)->assertHeader('Retry-After');
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_history_rotation_old_cookie_cannot_resume_identity(): void
    {
        $this->httpSetup();$id=$this->loginHttp($this->w);
        $this->postJson('/warga/history/verify',['password'=>'SyntheticF213TestPassword123'],['X-CSRF-TOKEN'=>session()->token()])->assertOk();
        $new=$this->remember();$this->assertNotSame($id,$new);$this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
        $this->browser($id);$this->get('/warga/identity/choose')->assertRedirect('/warga/login');$this->remember();$this->assertGuest();
        $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
        $this->browser($new);$this->get('/warga/identity/choose')->assertOk();$this->remember();$this->assertAuthenticatedAs($this->w);
    }

    public function test_two_independent_http_kernels_overlap_logout_and_replay(): void
    {
        $this->httpSetup();$id=$this->loginHttp($this->w);$csrf=session()->token();
        $this->assertNotEmpty($this->encryptedCookie);
        $dir=rtrim(sys_get_temp_dir(),DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR.'sehati-http-'.bin2hex(random_bytes(16));
        if(!mkdir($dir,0700))throw new \RuntimeException('Cannot create isolated process coordination directory.');
        $process=null;$pipes=[];
        try {
            // No token or credential in argv, output or temp files. Worker input via private pipe only.
            $process=proc_open([PHP_BINARY,base_path('tests/Support/identity_session_worker.php')], [0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']], $pipes,base_path());
            if(!is_resource($process))throw new \RuntimeException('Cannot start independent HTTP kernel.');
            fwrite($pipes[0],json_encode(['mode'=>'hold','dir'=>$dir,'cookie'=>$this->encryptedCookie,'at'=>now()->timestamp],JSON_THROW_ON_ERROR));fclose($pipes[0]);unset($pipes[0]);
            stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
            $deadline=hrtime(true)+15_000_000_000;
            while(true){clearstatcache(true,$dir.'/entered');if(is_file($dir.'/entered'))break;$status=proc_get_status($process);if(!$status['running']||hrtime(true)>$deadline)$this->fail('Independent HTTP kernel did not enter locked request.');usleep(20000);}
            $this->post('/logout',['_token'=>$csrf])->assertStatus(409);
            $this->assertTrue(DB::table('sessions')->where('id',$id)->exists());
            touch($dir.'/release');
            $out='';$deadline=hrtime(true)+15_000_000_000;
            do{$out.=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$status=proc_get_status($process);if(!$status['running'])break;if(hrtime(true)>$deadline)$this->fail('Independent HTTP kernel did not finish.');usleep(20000);}while(true);
            $out.=stream_get_contents($pipes[1]);
            $this->assertSame(0,$status['exitcode']);
            $worker=json_decode($out,true,16,JSON_THROW_ON_ERROR);
            $this->assertTrue(is_array($worker)&&($worker['status']??null)===200&&($worker['active']??null)===true,'Independent locked request failed');
            if(is_string($worker['id']??null))$this->sessionIds[]=$worker['id'];
            $this->post('/logout',['_token'=>$csrf])->assertRedirect('/warga/login');$this->remember();
            $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
            $this->browser($id);$this->get('/warga/identity/choose')->assertRedirect('/warga/login');$this->remember();$this->assertGuest();
            $this->assertFalse(DB::table('sessions')->where('id',$id)->exists());
        }finally{
            if(is_resource($process)){if(proc_get_status($process)['running'])proc_terminate($process);foreach($pipes as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($process);}
            foreach(['entered','release'] as $file)if(is_file($dir.'/'.$file))unlink($dir.'/'.$file);rmdir($dir);
        }
    }

    public function test_actual_guest_ip_limit_shared_across_routes_and_forwarded_header_spoofing(): void
    {
        // Default array session + cache in PHPUnit; no auth session or test-only routes needed.
        \Tests\Support\IdentityCandidateRoutes::register();
        $paths=['contexts','consents','verifications','contexts/550e8400-e29b-41d4-a716-446655440000/cancel','consents/550e8400-e29b-41d4-a716-446655440000/revoke'];
        for($i=0;$i<60;$i++) $this->postJson('/api/v1/identity/'.$paths[$i%5],[],['X-Forwarded-For'=>'192.0.2.'.($i+1)])->assertUnauthorized();
        $r=$this->postJson('/api/v1/identity/verifications',[],['X-Forwarded-For'=>'192.0.2.100'])->assertStatus(429)->assertHeader('Retry-After');
        $this->assertStringContainsString('no-store',(string)$r->headers->get('Cache-Control'));
        $this->travel(60)->seconds();
        $this->postJson('/api/v1/identity/contexts',[])->assertUnauthorized();
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_actual_reservation_actor_limit_and_no_double_ip_charge(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);
        for($i=0;$i<5;$i++) $this->api('contexts',['unknown_field'=>true])->assertStatus(422);
        $this->api('contexts',['unknown_field'=>true])->assertStatus(429)->assertHeader('Retry-After');
        $key=\App\Services\Identity\IdentityRateLimit::PREFIX.'ip:'.hash('sha256',inet_pton('127.0.0.1'));
        $limiter=new \Illuminate\Cache\RateLimiter(\Illuminate\Support\Facades\Cache::store('array'));
        $this->assertSame(6,(int)$limiter->attempts($key));
        $this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    public function test_actual_http_body_size_media_and_duplicate_json_rejected(): void
    {
        $this->httpSetup();$this->loginHttp($this->w);$csrf=session()->token();
        $url='/api/v1/identity/verifications';
        foreach([['application/json',str_repeat(' ',16385),413],['text/plain','{}',415],['application/json','{"fixture_id":"A","fixture_id":"B"}',422]] as [$type,$raw,$status]) {
            $r=$this->call('POST',$url,[],[],[],['CONTENT_TYPE'=>$type,'HTTP_ACCEPT'=>'application/json','HTTP_X_CSRF_TOKEN'=>$csrf],$raw);
            $r->assertStatus($status);$this->assertStringContainsString('no-store',(string)$r->headers->get('Cache-Control'));
        }
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_actual_routes_do_not_activate_patient_registration_or_technical_logic(): void
    {
        $this->httpSetup();$this->loginHttp($this->w);
        $this->postJson('/api/v1/patients',[],['X-CSRF-TOKEN'=>session()->token()])->assertStatus(501)->assertJsonPath('implemented',false);
        $this->assertSame($this->profileSnapshot,DB::table('patient_profiles')->orderBy('id')->get()->map(fn($r)=>(array)$r)->all());
        $this->assertSame(0,DB::table('visits')->count());
    }
    public function test_database_rate_counter_shared_across_independent_connections(): void
    {
        $scope='probe:'.bin2hex(random_bytes(16));$key=\App\Services\Identity\IdentityRateLimit::PREFIX.$scope;
        $cache=\Illuminate\Support\Facades\Cache::store('database');
        config(['cache.default'=>'database']);
        try {
            $this->assertNull(\App\Services\Identity\IdentityRateLimit::charge($scope,2));
            // Independent backend sees the committed counter, without copying array cache.
            $peer=$this->peer();
            $peerStore=new \Illuminate\Cache\DatabaseStore($peer,config('cache.stores.database.table','cache'),$cache->getStore()->getPrefix(),'cache_locks');
            $peerLimiter=new \Illuminate\Cache\RateLimiter(new \Illuminate\Cache\Repository($peerStore));
            $this->assertSame(1,(int)$peerLimiter->attempts($key));
            $peer->beginTransaction();
            try {
                $held=$peer->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',['sehati.identity.rate.v1',$key]);
                $this->assertTrue($held->held);
                $this->deny(503,fn()=>\App\Services\Identity\IdentityRateLimit::charge($scope,2));
            } finally { $peer->rollBack(); }
            $this->assertSame(1,(int)$peerLimiter->attempts($key));
            $this->assertNull(\App\Services\Identity\IdentityRateLimit::charge($scope,2));
            $this->assertSame(2,(int)$peerLimiter->attempts($key));
            $this->assertGreaterThan(0,\App\Services\Identity\IdentityRateLimit::charge($scope,2));
        } finally {
            (new \Illuminate\Cache\RateLimiter($cache))->clear($key);
            config(['cache.default'=>'array']);
        }
    }

    public function test_actual_identity_idor_equivalence_and_revocation_authority(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);
        $x=$this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id])->assertStatus(201)->json('data');
        $this->loginHttp($this->w);
        $c=$this->api('consents',['context_id'=>$x['context_id'],'accepted'=>true,'policy_version'=>'identity-demo-v1','handoff_token'=>$x['handoff_token']])->assertStatus(201)->json('data.consent_id');
        $this->loginHttp($this->other);
        $a=$this->api('consents/'.$c.'/revoke',['reason'=>'WITHDRAWN'])->assertForbidden();
        $b=$this->api('consents/'.(string)Str::uuid().'/revoke',['reason'=>'WITHDRAWN'])->assertForbidden();
        $this->assertSame($a->json(),$b->json());
        $this->api('verifications',['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>'P01_OK'])->assertForbidden();
        $this->assertNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }


    public function test_actual_handoff_wrong_account_and_first_recipient_session_only(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);
        $x=$this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'WARGA_SELF','subject_ref'=>'P01','participant_user_id'=>(int)$this->w->id])->assertStatus(201)->json('data');
        $body=['context_id'=>$x['context_id'],'accepted'=>true,'policy_version'=>'identity-demo-v1','handoff_token'=>$x['handoff_token']];
        $this->loginHttp($this->other);$this->api('consents',$body)->assertForbidden();
        $this->assertSame(0,DB::table('consents')->count());
        $first=$this->loginHttp($this->w);$c=$this->api('consents',$body)->assertStatus(201)->json('data.consent_id');
        $verify=['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>'P01_OK'];
        $second=$this->loginHttp($this->w);$this->assertNotSame($first,$second);
        $this->api('consents',$body)->assertStatus(409);
        $this->api('verifications',$verify)->assertForbidden();
        $this->assertSame(1,DB::table('consents')->count());$this->assertSame(0,DB::table('identity_verifications')->count());
        $this->browser($first);$this->get('/warga/identity/choose')->assertOk();$this->remember();
        $this->api('verifications',$verify)->assertStatus(201)->assertJsonPath('data.status','VERIFIED');
        $this->assertSame(1,DB::table('identity_verifications')->count());
    }
    public function test_actual_kader_accountless_consent_verification_and_withdrawal(): void
    {
        $this->httpSetup();$this->loginHttp($this->k);
        $x=$this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'KADER_RECORDED_SUBJECT','subject_ref'=>'A01'])->assertStatus(201)->json('data');
        $this->assertNull($x['handoff_token']);
        $body=['context_id'=>$x['context_id'],'accepted'=>true,'policy_version'=>'identity-demo-v1'];
        $this->api('consents',$body)->assertStatus(422);
        $c=$this->api('consents',$body+['recorded_decision'=>true])->assertStatus(201)->json('data.consent_id');
        $this->api('verifications',['context_id'=>$x['context_id'],'consent_id'=>$c,'fixture_id'=>'A01_OK'])->assertStatus(201)->assertJsonPath('data.status','VERIFIED');
        $this->api('consents/'.$c.'/revoke',['reason'=>'WITHDRAWN'])->assertStatus(422);
        $this->api('consents/'.$c.'/revoke',['reason'=>'WITHDRAWN','recorded_withdrawal'=>true])->assertOk();
        $this->api('contexts/'.$x['context_id'].'/cancel',['reason'=>'ABANDONED'])->assertOk();
        $this->assertSame($this->profileSnapshot,DB::table('patient_profiles')->orderBy('id')->get()->map(fn($r)=>(array)$r)->all());
        $this->assertSame(0,DB::table('visits')->count());
    }
    public function test_actual_guardian_guest_and_registration_remain_inactive(): void
    {
        $this->httpSetup();$this->browser();$this->get('/login')->assertOk();$this->remember();
        $this->api('contexts',[])->assertUnauthorized();
        $this->loginHttp($this->k);
        $this->api('contexts',['kiosk_id'=>$this->kiosk,'mode'=>'GUARDIAN','subject_ref'=>'C01','participant_user_id'=>(int)$this->guardian->id])->assertStatus(422);
        $this->postJson('/api/v1/patients',[],['X-CSRF-TOKEN'=>session()->token()])->assertStatus(501);
        $this->assertSame(0,DB::table('kiosk_sessions')->count());$this->assertSame(0,DB::table('consents')->count());$this->assertSame(0,DB::table('patient_guardians')->count());
    }
}
