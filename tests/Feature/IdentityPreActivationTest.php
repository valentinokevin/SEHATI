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
final class IdentityPreActivationTest extends TestCase
{
    private const PEER='f214_peer';
    private array $userIds=[];
    private array $profileIds=[];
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
            DB::setDefaultConnection('pgsql');DB::purge(self::PEER);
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
    public function test_self_withdrawal_after_marker_loss_and_assignment_revocation(): void
    {
        [$ctx,$c]=$this->adult();
        $this->assertSame('VERIFIED',$this->verify($ctx,$c)['status']);
        $this->wr=$this->request($this->w);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $out=$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN');
        $this->assertSame($c,$out['consent_id']);
        $this->assertNotNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
        $this->assertSame(1,DB::table('audit_logs')->where('resource_id',$c)->where('action','CONSENT_REVOKED')->count());
        $this->deny(409,fn()=>$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN'));
        $this->assertNull($this->wr->session()->get(PreVisitContextService::MARKER));
    }
    public function test_withdrawal_after_cancel_without_adopting_context(): void
    {
        [$ctx,$c]=$this->adult();$this->act($this->k);
        $this->contexts->cancel($this->kr,$ctx,'ABANDONED');
        $this->act($this->w);$this->wr=$this->request($this->w);
        $this->assertSame($c,$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN')['consent_id']);
        $this->assertNull($this->wr->session()->get(PreVisitContextService::MARKER));
        $this->assertNotNull(DB::table('kiosk_sessions')->where('id',$ctx)->value('closed_at'));
    }
    public function test_other_account_cannot_withdraw_or_discover_consent(): void
    {
        [$ctx,$c]=$this->adult();$this->act($this->other);
        $this->deny(403,fn()=>$this->lifecycle->withdraw($this->otherR,$c,'WITHDRAWN'));
        $this->deny(403,fn()=>$this->lifecycle->withdraw($this->otherR,(string)Str::uuid(),'WITHDRAWN'));
        $this->act($this->k);$this->deny(403,fn()=>$this->lifecycle->withdraw($this->kr,$c,'WITHDRAWN',true));
        $this->assertNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
    }
    public function test_recorded_subject_withdrawal_requires_original_recorder_and_attestation(): void
    {
        $x=$this->reserve('KADER_RECORDED_SUBJECT','A01');
        $c=$this->consents->decide($this->kr,$x['context_id'],true,'identity-demo-v1',null,true)['consent_id'];
        $this->kr=$this->request($this->k);
        $this->deny(422,fn()=>$this->lifecycle->withdraw($this->kr,$c,'WITHDRAWN'));
        $this->deny(422,fn()=>$this->lifecycle->withdraw($this->kr,$c,'WITHDRAWN',false));
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->assertSame($c,$this->lifecycle->withdraw($this->kr,$c,'WITHDRAWN',true)['consent_id']);
    }
    public function test_guardian_lifecycle_remains_deferred_without_grant(): void
    {
        $this->deny(403,fn()=>$this->reserve('GUARDIAN','C01',$this->guardian));
        $this->act($this->guardian);
        $this->deny(403,fn()=>$this->lifecycle->withdraw($this->gr,(string)Str::uuid(),'WITHDRAWN'));
        $this->assertSame(0,DB::table('patient_guardians')->count());
        $this->assertSame(0,DB::table('consents')->count());
    }
    public function test_wrong_purpose_and_declined_consent_not_rewritten(): void
    {
        [$ctx,$c]=$this->adult(false);$this->deny(409,fn()=>$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN'));
        DB::table('consents')->where('id',$c)->update(['purpose'=>'SCREENING']);
        $this->deny(403,fn()=>$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN'));
        $this->assertNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
    }
    public function test_recovery_hint_requires_assignment_and_never_auto_closes(): void
    {
        $x=$this->reserve();$this->kr=$this->request($this->k);
        $this->assertSame($x['context_id'],$this->lifecycle->recoverableContext($this->kr,$this->kiosk));
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$x['context_id'])->value('closed_at'));
        $this->act($this->w);$this->deny(403,fn()=>$this->lifecycle->recoverableContext($this->wr,$this->kiosk));
        $this->act($this->k);DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->deny(403,fn()=>$this->lifecycle->recoverableContext($this->kr,$this->kiosk));
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);
        $this->contexts->cancel($this->kr,$x['context_id'],'SESSION_LOST');
        $this->assertNull($this->lifecycle->recoverableContext($this->kr,$this->kiosk));
    }
    public function test_recovery_hint_excludes_context_without_provenance(): void
    {
        $this->act($this->k);$id=(string)Str::uuid();$t=IdentityRules::stamp(now()->timestamp);
        DB::table('kiosk_sessions')->insert(['id'=>$id,'kiosk_id'=>$this->kiosk,'opened_by_user_id'=>$this->k->id,'kind'=>'SCREENING','opened_at'=>$t]);
        $this->assertNull($this->lifecycle->recoverableContext($this->kr,$this->kiosk));
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$id)->value('closed_at'));
    }
    public function test_persisted_session_check_rejects_missing_row_after_independent_deletion(): void
    {
        $this->act($this->w);$r=$this->request($this->w);$id=$r->session()->getId();$this->sessionIds[]=$id;
        $peer=$this->peer();
        $guard=new IdentityPersistedSession();$old=config('session.driver');
        $oldConnection=config('session.connection');$oldTable=config('session.table');
        try {
            config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions']);
            $this->deny(503,fn()=>$guard->assertCurrent($r,$this->w));
            DB::table('sessions')->insert(['id'=>$id,'user_id'=>$this->w->id,'payload'=>'synthetic-test-not-auth-payload','last_activity'=>now()->timestamp]);
            DB::transaction(fn()=>$guard->assertCurrent($r,$this->w));
            $this->assertTrue(SessionSecurity::active($r,$this->w));
            $peer->table('sessions')->where('id',$id)->where('user_id',$this->w->id)->delete();
            $this->deny(401,fn()=>DB::transaction(fn()=>$guard->assertCurrent($r,$this->w)));
            $this->assertTrue(SessionSecurity::active($r,$this->w));
        } finally {config(['session.driver'=>$old,'session.connection'=>$oldConnection,'session.table'=>$oldTable]);}
    }
    public function test_persisted_session_check_exact_expiry_and_wrong_user(): void
    {
        $this->act($this->w);$r=$this->request($this->w);$id=$r->session()->getId();$this->sessionIds[]=$id;
        $guard=new IdentityPersistedSession();$old=config('session.driver');$oldConnection=config('session.connection');$oldTable=config('session.table');
        try {
            config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions']);
            DB::table('sessions')->insert(['id'=>$id,'user_id'=>$this->w->id,'payload'=>'synthetic-test-not-auth-payload','last_activity'=>now()->timestamp-899]);
            DB::transaction(fn()=>$guard->assertCurrent($r,$this->w));
            $this->assertTrue(SessionSecurity::active($r,$this->w));
            DB::table('sessions')->where('id',$id)->update(['last_activity'=>now()->timestamp-900]);
            $this->deny(401,fn()=>DB::transaction(fn()=>$guard->assertCurrent($r,$this->w)));
            DB::table('sessions')->where('id',$id)->update(['last_activity'=>now()->timestamp,'user_id'=>$this->other->id]);
            $this->deny(401,fn()=>DB::transaction(fn()=>$guard->assertCurrent($r,$this->w)));
        } finally {config(['session.driver'=>$old,'session.connection'=>$oldConnection,'session.table'=>$oldTable]);}
    }
    public function test_withdrawal_of_consumed_verification_requires_later_lifecycle(): void
    {
        [$ctx,$c]=$this->adult();$v=$this->verify($ctx,$c);
        DB::table('identity_verifications')->where('id',$v['verification_id'])->update(['consumed_at'=>IdentityRules::stamp(now()->timestamp)]);
        $this->deny(409,fn()=>$this->lifecycle->withdraw($this->wr,$c,'WITHDRAWN'));
        $this->assertNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
    }
    public function test_independent_withdrawal_during_provider_blocks_finalization(): void
    {
        [$ctx,$c]=$this->adult();$this->peer();$fresh=$this->request($this->w);
        $this->duringProvider=function()use($c,$fresh){
            $this->assertSame(0,DB::transactionLevel());
            $this->onPeer(fn()=>$this->lifecycle->withdraw($fresh,$c,'WITHDRAWN'));
        };
        $this->deny(409,fn()=>$this->verify($ctx,$c));
        $this->assertSame(1,$this->providerCalls);
        $this->assertNull(DB::table('identity_verifications')->value('verified_at'));
        $this->assertNotNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
    }

    private function worker(string $mode,?string $cookie=null,array $extra=[],?int $at=null): \Symfony\Component\Process\Process
    {
        $p=new \Symfony\Component\Process\Process([PHP_BINARY,base_path('tests/Support/identity_session_worker.php')],base_path());
        $p->setTimeout(30);$p->setInput(json_encode(['mode'=>$mode,'cookie'=>$cookie,'at'=>$at??now()->timestamp]+$extra,JSON_THROW_ON_ERROR));
        return $p;
    }
    private function workerResult(\Symfony\Component\Process\Process $p): array
    {
        $p->wait();
        // Never include cookies, credentials or raw worker output in assertion messages.
        $this->assertSame(0,$p->getExitCode(),'Independent worker failed');
        $v=json_decode($p->getOutput(),true,16,JSON_THROW_ON_ERROR);
        $this->assertTrue(is_array($v)&&is_int($v['status']??null),'Invalid worker result');
        if(is_string($v['id']??null))$this->sessionIds[]=$v['id'];
        return $v;
    }
    private function callWorker(string $mode,?string $cookie=null,array $extra=[],?int $at=null): array
    {
        $p=$this->worker($mode,$cookie,$extra,$at);$p->start();return $this->workerResult($p);
    }
    private function workerLogin(string $mode): array
    {
        $guest=$this->callWorker('guest');$this->assertSame(200,$guest['status']);
        $this->assertTrue(is_string($guest['cookie'])&&is_string($guest['id']));
        $login=$this->callWorker($mode,$guest['cookie']);
        $this->assertSame(302,$login['status']);$this->assertTrue($login['active']);
        $this->assertTrue(is_string($login['cookie'])&&is_string($login['id'])&&$guest['id']!==$login['id']);
        $this->assertFalse(DB::table('sessions')->where('id',$guest['id'])->exists());
        $this->assertTrue(DB::table('sessions')->where('id',$login['id'])->exists());
        $row=DB::table('sessions')->where('id',$login['id'])->first();
        $this->assertTrue(is_string($row->payload));
        $encrypted=base64_decode($row->payload,true);
        $this->assertTrue(is_string($encrypted)&&!str_contains($encrypted,SessionSecurity::ACTIVE));
        $decoded=\Illuminate\Support\Facades\Crypt::decrypt($encrypted);
        // Laravel Store::put uses Arr::set: dotted keys become nested attributes.
        // Inspect the actual decrypted session without exposing its contents in failures.
        $this->assertTrue(is_string($decoded),'Decrypted session payload must be a string');
        $this->assertTrue(config('session.serialization','php')==='php','Unexpected session serialization');
        $attributes=unserialize($decoded,['allowed_classes'=>false]);
        $this->assertTrue(is_array($attributes),'Invalid decoded session attributes');
        $owner=$mode==='login_warga'?$this->w:$this->k;
        $marker=\Illuminate\Support\Arr::get($attributes,SessionSecurity::ACTIVE);
        $this->assertTrue($marker===SessionSecurity::marker($owner),'Persisted active marker mismatch');
        $this->assertTrue((string)$row->user_id===(string)$owner->getAuthIdentifier(),'Persisted session owner mismatch');
        return $login;
    }
    public function test_real_independent_login_history_rotation_idle_and_logout_replay(): void
    {
        $w=$this->workerLogin('login_warga');$k=$this->workerLogin('login_kader');
        $this->assertTrue($w['id']!==$k['id']);
        $fresh=$this->callWorker('reauth',$w['cookie']);
        $this->assertSame(200,$fresh['status']);$this->assertTrue($fresh['active']&&$fresh['history']&&$fresh['id']!==$w['id']);
        $this->assertFalse(DB::table('sessions')->where('id',$w['id'])->exists());
        $this->assertSame(401,$this->callWorker('probe',$w['cookie'])['status']);
        $this->assertSame(200,$this->callWorker('probe',$fresh['cookie'],[],now()->timestamp+899)['status']);
        $this->assertSame(401,$this->callWorker('probe',$fresh['cookie'],[],now()->timestamp+1799)['status']);
        $this->assertSame(302,$this->callWorker('logout',$k['cookie'])['status']);
        $this->assertFalse(DB::table('sessions')->where('id',$k['id'])->exists());
        $this->assertSame(401,$this->callWorker('probe',$k['cookie'])['status']);
        $this->assertFalse(DB::table('sessions')->where('id',$k['id'])->exists());
    }
    public function test_actual_same_session_overlap_blocks_logout_and_releases_lock(): void
    {
        $w=$this->workerLogin('login_warga');
        $dir=sys_get_temp_dir().'/sehati-http-'.bin2hex(random_bytes(16));
        $this->assertTrue(mkdir($dir,0700));$hold=$this->worker('hold',$w['cookie'],['dir'=>$dir]);
        try{
            $hold->start();$deadline=hrtime(true)+8_000_000_000;
            while(!is_file($dir.'/entered')&&$hold->isRunning()&&hrtime(true)<$deadline){usleep(20000);clearstatcache(true,$dir.'/entered');}
            $this->assertTrue(is_file($dir.'/entered'),'Worker never acquired serialization lock');
            $this->assertSame(409,$this->callWorker('logout',$w['cookie'])['status']);
            $this->assertSame(409,$this->callWorker('probe',$w['cookie'])['status']);
            $this->assertTrue(DB::table('sessions')->where('id',$w['id'])->exists());
            file_put_contents($dir.'/release','1');$this->assertSame(200,$this->workerResult($hold)['status']);
            $this->assertSame(302,$this->callWorker('logout',$w['cookie'])['status']);
            $this->assertSame(401,$this->callWorker('probe',$w['cookie'])['status']);
            $this->assertFalse(DB::table('sessions')->where('id',$w['id'])->exists());
        }finally{
            if($hold->isRunning()){file_put_contents($dir.'/release','1');$hold->stop(2);}
            foreach(['entered','release'] as $f)if(is_file($dir.'/'.$f))unlink($dir.'/'.$f);
            rmdir($dir);
        }
    }
    public function test_lost_session_lock_fails_closed_before_writeback(): void
    {
        $w=$this->workerLogin('login_warga');
        $before=DB::table('sessions')->where('id',$w['id'])->value('payload');
        $lost=$this->callWorker('lose_lock',$w['cookie']);
        $this->assertSame(503,$lost['status']);$this->assertNull($lost['cookie']);
        $this->assertTrue($before===DB::table('sessions')->where('id',$w['id'])->value('payload'));
        $this->assertSame(200,$this->callWorker('probe',$w['cookie'])['status']);
    }
    public function test_durable_services_bind_context_to_recipient_session_and_reject_rotation(): void
    {
        $k=$this->workerLogin('login_kader');$w=$this->workerLogin('login_warga');
        $reserve=$this->callWorker('reserve',$k['cookie'],['kiosk'=>$this->kiosk,'participant'=>(int)$this->w->id]);
        $this->assertSame(200,$reserve['status']);
        $ctx=$reserve['data']['context_id'];$token=$reserve['data']['handoff_token'];
        $consent=$this->callWorker('consent',$w['cookie'],['context'=>$ctx,'handoff'=>$token]);
        $this->assertSame(200,$consent['status']);$id=$consent['data']['consent_id'];
        $other=$this->workerLogin('login_warga');
        $this->assertSame(403,$this->callWorker('verify',$other['cookie'],['context'=>$ctx,'consent'=>$id])['status']);
        $this->assertSame(409,$this->callWorker('consent',$other['cookie'],['context'=>$ctx,'handoff'=>$token])['status']);
        $result=$this->callWorker('verify',$w['cookie'],['context'=>$ctx,'consent'=>$id]);
        $this->assertSame(200,$result['status']);$this->assertSame('SUCCESS',$result['data']['outcome_code']);
        $rotated=$this->callWorker('reauth',$w['cookie']);$this->assertSame(200,$rotated['status']);
        $this->assertSame(403,$this->callWorker('verify',$rotated['cookie'],['context'=>$ctx,'consent'=>$id])['status']);
        $this->assertSame(1,DB::table('identity_verifications')->where('kiosk_session_id',$ctx)->count());
    }
    public function test_shared_database_rate_counter_and_contention_across_processes(): void
    {
        $scope='r3-test:'.bin2hex(random_bytes(16));$key=\App\Services\Identity\IdentityRateLimit::PREFIX.$scope;
        try{
            DB::beginTransaction();
            try{
                $held=DB::selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) AS held',['sehati.identity.rate.v1',$key]);
                $this->assertTrue($held->held);
                $this->assertSame(503,$this->callWorker('rate',null,['scope'=>$scope])['status']);
            }finally{DB::rollBack();}
            $this->assertSame(200,$this->callWorker('rate',null,['scope'=>$scope])['status']);
            $this->assertSame(200,$this->callWorker('rate',null,['scope'=>$scope])['status']);
            $blocked=$this->callWorker('rate',null,['scope'=>$scope]);$this->assertSame(429,$blocked['status']);
            $this->assertTrue(is_int($blocked['retry'])&&$blocked['retry']>=1&&$blocked['retry']<=60);
            $this->assertSame(200,$this->callWorker('rate',null,['scope'=>$scope],now()->timestamp+60)['status']);
        }finally{
            config(['cache.stores.database.connection'=>'pgsql','cache.stores.database.table'=>'cache']);
            $store=\Illuminate\Support\Facades\Cache::store('database');$store->forget($key);$store->forget($key.':timer');
        }
    }
    public function test_identity_ip_throttle_shared_scope_and_nonidentity_bypass(): void
    {
        $middleware=new \App\Http\Middleware\IdentityIpThrottle();
        $next=fn($r)=>response()->json(['sentinel'=>true]);
        for($i=0;$i<60;$i++){
            $r=Request::create('/api/v1/identity/verifications','POST',[],[],[],['REMOTE_ADDR'=>'192.0.2.10']);
            $this->assertSame(200,$middleware->handle($r,$next)->getStatusCode());
        }
        $r=Request::create('/api/v1/identity/verifications','POST',[],[],[],['REMOTE_ADDR'=>'::ffff:192.0.2.10','HTTP_X_FORWARDED_FOR'=>'192.0.2.11']);
        $response=$middleware->handle($r,$next);
        $this->assertSame(429,$response->getStatusCode());
        $this->assertTrue((int)$response->headers->get('Retry-After')>=1);
        $r=Request::create('/api/v1/slots','GET',[],[],[],['REMOTE_ADDR'=>'192.0.2.10']);
        $this->assertSame(200,$middleware->handle($r,$next)->getStatusCode());
    }
}
