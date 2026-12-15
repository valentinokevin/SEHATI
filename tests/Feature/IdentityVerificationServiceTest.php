<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Integrations\Identity\{FixtureCase,FixtureRegistry,IdentityData,OcrResult,ProviderResult};
use App\Integrations\OCR\{OcrProvider,MockOcrProvider};
use App\Integrations\Dukcapil\{DukcapilProvider,MockDukcapilProvider};
use App\Models\User;
use App\Services\Auth\SessionSecurity;
use App\Services\Identity\{IdentityConsentService,IdentityRules,IdentityServiceException,IdentityServices,IdentityVerificationService,PreVisitContextService};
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
final class IdentityVerificationServiceTest extends TestCase
{
    private const PEER='f213_peer';
    private array $userIds=[];
    private array $profileIds=[];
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
                    if($this->profileIds)DB::table('patient_profiles')->whereIn('id',$this->profileIds)->delete();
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
    public function test_guest_stale_marker_and_doctor_denied(): void
    {
        Auth::guard('web')->forgetUser();
        $this->deny(401,fn()=>$this->contexts->reserve($this->kr,$this->kiosk,'WARGA_SELF','P01',(int)$this->w->id));
        $this->act($this->w);$this->wr->session()->forget(SessionSecurity::ACTIVE);
        $this->deny(401,fn()=>$this->contexts->reserve($this->wr,$this->kiosk,'WARGA_SELF','P01',(int)$this->w->id));
        $this->act($this->doctor);$d=$this->request($this->doctor);
        $this->deny(403,fn()=>$this->contexts->reserve($d,$this->kiosk,'WARGA_SELF','P01',(int)$this->w->id));
        $this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    public function test_reservation_requires_assignment_calendar_hours_and_free_kiosk(): void
    {
        DB::table('kader_assignments')->update(['is_active'=>false]);$this->deny(403,fn()=>$this->reserve());DB::table('kader_assignments')->update(['is_active'=>true]);
        DB::table('kiosk_service_days')->update(['screening_enabled'=>false]);$this->deny(409,fn()=>$this->reserve());DB::table('kiosk_service_days')->update(['screening_enabled'=>true]);
        DB::table('kiosks')->update(['status'=>'INACTIVE']);$this->deny(409,fn()=>$this->reserve());DB::table('kiosks')->update(['status'=>'ACTIVE']);
        $this->travelTo(Carbon::parse('2026-12-14T12:00:00+07:00'));SessionSecurity::touch($this->kr,$this->k);$this->deny(409,fn()=>$this->reserve());
        $this->travelTo(Carbon::parse('2026-12-14T08:30:00+07:00'));SessionSecurity::touch($this->kr,$this->k);$x=$this->reserve();
        $this->deny(409,fn()=>$this->contexts->reserve($this->request($this->k),$this->kiosk,'WARGA_SELF','P01',(int)$this->w->id));
        $s=DB::table('kiosk_sessions')->where('id',$x['context_id'])->first();$this->assertNull($s->patient_profile_id);$this->assertNull($s->visit_id);$this->assertNull($s->appointment_id);$this->assertSame(1,DB::table('kiosk_sessions')->count());
    }
    public function test_handoff_scope_tampering_expiry_and_replay(): void
    {
        $this->deny(403,fn()=>$this->reserve('WARGA_SELF','P01',$this->other));$x=$this->reserve();$ctx=$x['context_id'];$token=$x['handoff_token'];
        $this->act($this->other);$this->deny(403,fn()=>$this->consents->decide($this->otherR,$ctx,true,'identity-demo-v1',$token));
        $this->act($this->w);$this->deny(403,fn()=>$this->consents->decide($this->wr,$ctx,true,'identity-demo-v1',($token[0]==='A'?'B':'A').substr($token,1)));
        $this->deny(403,fn()=>$this->consents->decide($this->wr,(string)Str::uuid(),true,'identity-demo-v1',$token));
        $this->travel(299)->seconds();$c=$this->consents->decide($this->wr,$ctx,true,'identity-demo-v1',$token);
        $this->deny(409,fn()=>$this->consents->decide($this->request($this->w),$ctx,true,'identity-demo-v1',$token));
        $this->travel(1)->seconds();$this->deny(409,fn()=>$this->consents->decide($this->wr,$ctx,true,'identity-demo-v1',$token));
        $this->assertSame(1,DB::table('consents')->count());$this->assertTrue($c['accepted']);
    }
    public function test_declined_missing_and_wrong_consent_never_call_adapters(): void
    {
        $x=$this->reserve();$this->act($this->w);$this->deny(403,fn()=>$this->verify($x['context_id'],(string)Str::uuid()));
        $this->deny(422,fn()=>$this->consents->decide($this->wr,$x['context_id'],true,'wrong',$x['handoff_token']));
        $c=$this->consents->decide($this->wr,$x['context_id'],false,'identity-demo-v1',$x['handoff_token']);
        $this->deny(409,fn()=>$this->verify($x['context_id'],$c['consent_id']));
        $this->assertSame(0,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);$this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_success_audit_privacy_and_no_patient_visit_writes(): void
    {
        $before=DB::table('patient_profiles')->orderBy('id')->get()->toJson();
        $users=DB::table('users')->orderBy('id')->get()->toJson();
        [$ctx,$c,$token]=$this->adult();$r=$this->verify($ctx,$c);$id=$r['verification_id'];
        $this->assertSame('VERIFIED',$r['status']);$this->assertSame('SUCCESS',$r['outcome_code']);$this->assertNull($r['masked_profile']);$this->assertTrue($r['simulated']);$this->assertSame('WAIT_REGISTRATION_MODULE',$r['next_action']);
        $v=DB::table('identity_verifications')->where('id',$id)->first();$this->assertSame(900,IdentityRules::epoch($v->expires_at)-IdentityRules::epoch($v->created_at));$this->assertNull($v->consumed_at);$this->assertNull($v->patient_profile_id);
        $this->assertSame('SELF',DB::table('consents')->where('id',$c)->value('consenter_capacity'));
        $this->assertSame($r,$this->verification->assertUsable($this->wr,$ctx,$c,$id));$this->deny(409,fn()=>$this->verify($ctx,$c));
        $this->assertSame(1,$this->ocrCalls);$this->assertSame(1,$this->providerCalls);
        $this->assertSame(2,DB::table('patient_profiles')->count());$this->assertSame($before,DB::table('patient_profiles')->orderBy('id')->get()->toJson());$this->assertSame($users,DB::table('users')->orderBy('id')->get()->toJson());$this->assertSame(0,DB::table('visits')->count());$this->assertSame(4,DB::table('audit_logs')->count());
        $audit=json_encode(DB::table('audit_logs')->get(),JSON_THROW_ON_ERROR);$response=json_encode($r,JSON_THROW_ON_ERROR);
        foreach(['Siti Aminah','1968-05-12','0000000000000001','P01_OK',$token] as $secret){$this->assertStringNotContainsString($secret,$audit);$this->assertStringNotContainsString($secret,$response);}
        $session=json_encode($this->wr->session()->all(),JSON_THROW_ON_ERROR);foreach(['Siti Aminah','1968-05-12','0000000000000001',$token] as $secret)$this->assertStringNotContainsString($secret,$session);
    }
    public static function failures(): array {return [['P01_NOT_FOUND','NOT_FOUND',1],['P01_MISMATCH','MISMATCH',1],['P01_NO_TEXT','OCR_FAILED',0],['P01_TIMEOUT','TIMEOUT',1],['P01_UNAVAILABLE','UNAVAILABLE',1]];}
    #[DataProvider('failures')]
    public function test_failure_is_persisted_then_retry_new_uuid(string $case,string $expected,int $providerCalls): void
    {
        [$ctx,$c]=$this->adult();$r=$this->verify($ctx,$c,$case);$this->assertSame('FAILED',$r['status']);$this->assertSame($expected,$r['outcome_code']);
        $v=DB::table('identity_verifications')->where('id',$r['verification_id'])->first();$this->assertNull($v->synthetic_identity);$this->assertNull($v->verified_at);$this->assertSame(1,$this->ocrCalls);$this->assertSame($providerCalls,$this->providerCalls);
        $new=$this->verify($ctx,$c);$this->assertSame('VERIFIED',$new['status']);$this->assertNotSame($r['verification_id'],$new['verification_id']);$this->assertSame(2,DB::table('identity_verifications')->count());
    }
    public function test_wrong_subject_context_role_or_assignment_never_invokes_provider(): void
    {
        [$ctx,$c]=$this->adult();$this->deny(403,fn()=>$this->verify($ctx,$c,'P02_OK'));$this->deny(422,fn()=>$this->verify($ctx,$c,'UNKNOWN_CASE'));
        $this->deny(403,fn()=>$this->verify((string)Str::uuid(),$c));$this->deny(403,fn()=>$this->verify($ctx,(string)Str::uuid()));
        $this->act($this->other);$this->deny(401,fn()=>$this->verify($ctx,$c));$this->act($this->w);
        DB::table('kader_assignments')->update(['is_active'=>false]);$this->deny(403,fn()=>$this->verify($ctx,$c));DB::table('kader_assignments')->update(['is_active'=>true]);
        DB::table('users')->where('id',$this->w->id)->update(['role'=>'DOKTER']);$this->deny(403,fn()=>$this->verify($ctx,$c));
        $this->assertSame(0,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);
    }
    public function test_accountless_consent_requires_actual_recorded_decision(): void
    {
        $x=$this->reserve('KADER_RECORDED_SUBJECT','A01');$ctx=$x['context_id'];$this->assertNull($x['handoff_token']);
        $this->deny(422,fn()=>$this->consents->decide($this->kr,$ctx,true,'identity-demo-v1'));
        $c=$this->consents->decide($this->kr,$ctx,true,'identity-demo-v1',null,true);$row=DB::table('consents')->where('id',$c['consent_id'])->first();
        $this->assertSame('RECORDED_SUBJECT',$row->consenter_capacity);$this->assertNull($row->consenter_user_id);$this->assertSame((int)$this->k->id,(int)$row->actor_user_id);
        $this->assertSame('VERIFIED',$this->verification->verify($this->kr,$ctx,$c['consent_id'],'A01_OK')['status']);
    }
    public function test_guardian_is_deferred_without_reservation_consent_or_grant(): void
    {
        $this->deny(403,fn()=>$this->reserve('GUARDIAN','C01',$this->guardian));
        $this->assertSame(0,DB::table('kiosk_sessions')->count());$this->assertSame(0,DB::table('consents')->count());
        $this->assertSame(0,DB::table('patient_guardians')->count());$this->assertSame(0,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);
    }
    public function test_expiry_899_900_seconds_under_non_utc_database_timezone(): void
    {
        [$ctx,$c]=$this->adult();$db=DB::connection();$db->statement("SET TIME ZONE 'Pacific/Honolulu'");
        try{$v=$this->verify($ctx,$c);$id=$v['verification_id'];$this->travel(899)->seconds();SessionSecurity::touch($this->wr,$this->w);
            $this->assertSame('VERIFIED',$this->verification->assertUsable($this->wr,$ctx,$c,$id)['status']);
            $this->travel(1)->seconds();SessionSecurity::touch($this->wr,$this->w);$this->deny(409,fn()=>$this->verification->assertUsable($this->wr,$ctx,$c,$id));
            $this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$id)->value('status'));$this->assertNotSame($id,$this->verify($ctx,$c)['verification_id']);
        }finally{$db->statement('SET TIME ZONE DEFAULT');}
    }
    public function test_consumed_verification_cannot_be_reused_or_reopened(): void
    {
        [$ctx,$c]=$this->adult();$v=$this->verify($ctx,$c);$id=$v['verification_id'];
        // Test-only consumed marker, not a registration implementation.
        DB::table('identity_verifications')->where('id',$id)->update(['consumed_at'=>IdentityRules::stamp(now()->timestamp)]);
        $this->deny(409,fn()=>$this->verification->assertUsable($this->wr,$ctx,$c,$id));$this->deny(409,fn()=>$this->verify($ctx,$c));
        $this->assertSame(1,DB::table('identity_verifications')->count());$this->assertSame(1,$this->ocrCalls);
    }
    public function test_cancel_and_lost_session_do_not_allow_adoption(): void
    {
        [$ctx,$c]=$this->adult();$this->wr->session()->forget(PreVisitContextService::MARKER);
        $this->deny(403,fn()=>$this->verify($ctx,$c));$this->act($this->k);$this->kr->session()->forget(PreVisitContextService::MARKER);
        $this->contexts->cancel($this->kr,$ctx,'SESSION_LOST');$this->assertSame('CANCELLED',DB::table('kiosk_sessions')->where('id',$ctx)->value('close_reason'));
        $this->assertNotSame($ctx,$this->reserve()['context_id']);
    }
    public function test_revocation_during_ocr_stops_provider_on_independent_connection(): void
    {
        [$ctx,$c]=$this->adult();$this->peer();$this->duringOcr=function()use($ctx,$c){$this->assertSame(0,DB::transactionLevel());$this->onPeer(fn()=>$this->consents->revoke($this->wr,$ctx,$c,'WITHDRAWN'));};
        $this->deny(409,fn()=>$this->verify($ctx,$c));$this->assertSame(1,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);$this->assertSame('PENDING',DB::table('identity_verifications')->value('status'));
        $this->assertNotNull(DB::table('consents')->where('id',$c)->value('revoked_at'));$this->deny(409,fn()=>$this->verify($ctx,$c));
    }
    public function test_revocation_during_provider_blocks_success(): void
    {
        [$ctx,$c]=$this->adult();$this->peer();$this->duringProvider=function()use($ctx,$c){$this->assertSame(0,DB::transactionLevel());$this->onPeer(fn()=>$this->consents->revoke($this->wr,$ctx,$c,'WITHDRAWN'));};
        $this->deny(409,fn()=>$this->verify($ctx,$c));$this->assertSame(1,$this->providerCalls);$this->assertSame('PENDING',DB::table('identity_verifications')->value('status'));$this->assertNull(DB::table('identity_verifications')->value('verified_at'));
    }
    public function test_overlapping_attempt_from_second_connection_is_denied(): void
    {
        [$ctx,$c]=$this->adult();$this->peer();$this->duringProvider=function()use($ctx,$c){$this->assertSame(0,DB::transactionLevel());$this->onPeer(fn()=>$this->deny(409,fn()=>$this->verify($ctx,$c)));};
        $this->assertSame('VERIFIED',$this->verify($ctx,$c)['status']);$this->assertSame(1,DB::table('identity_verifications')->count());$this->assertSame(1,$this->providerCalls);
    }
    public function test_actual_postgres_row_contention_and_single_reservation(): void
    {
        $peer=$this->peer();$peer->beginTransaction();DB::statement("SET lock_timeout = '150ms'");
        try{$peer->table('kiosks')->where('id',$this->kiosk)->lockForUpdate()->first();$this->deny(409,fn()=>$this->reserve());$this->assertSame(0,DB::table('kiosk_sessions')->count());}
        finally{$peer->rollBack();DB::statement('SET lock_timeout TO DEFAULT');}
        $x=$this->reserve();$this->onPeer(fn()=>$this->deny(409,fn()=>$this->contexts->reserve($this->request($this->k),$this->kiosk,'WARGA_SELF','P01',(int)$this->w->id)));
        $this->assertSame(1,DB::table('kiosk_sessions')->count());$this->assertNotEmpty($x['context_id']);
    }
    public function test_pending_timeout_after_provider_delay_and_safe_exception(): void
    {
        [$ctx,$c]=$this->adult();$this->duringProvider=function(){throw new \RuntimeException('SYNTHETIC_F213_PRIVATE_CANARY');};
        try{$this->verify($ctx,$c);$this->fail('Expected safe provider exception.');}catch(IdentityServiceException $e){$this->assertSame(503,$e->httpStatus);$this->assertStringNotContainsString('SYNTHETIC_F213_PRIVATE_CANARY',$e->getMessage());$this->assertNull($e->getPrevious());}
        $old=DB::table('identity_verifications')->first();$this->assertSame('PENDING',$old->status);
        $this->travel(900)->seconds();SessionSecurity::touch($this->wr,$this->w);$this->duringProvider=null;$new=$this->verify($ctx,$c);
        $this->assertNotSame($old->id,$new['verification_id']);$this->assertSame('TIMEOUT',DB::table('identity_verifications')->where('id',$old->id)->value('outcome_code'));
        $this->assertSame('FAILED',DB::table('identity_verifications')->where('id',$old->id)->value('status'));$this->assertSame('VERIFIED',$new['status']);
    }
    public function test_provider_finishing_at_exact_deadline_is_failed_timeout(): void
    {
        [$ctx,$c]=$this->adult();$this->duringProvider=function(){ $this->travel(900)->seconds();SessionSecurity::touch($this->wr,$this->w); };
        $r=$this->verify($ctx,$c);$this->assertSame('FAILED',$r['status']);$this->assertSame('TIMEOUT',$r['outcome_code']);
        $this->assertNull(DB::table('identity_verifications')->value('verified_at'));$this->assertNull(DB::table('identity_verifications')->value('synthetic_identity'));
    }
    public function test_two_connections_contend_for_handoff_and_only_first_decision_persists(): void
    {
        $x=$this->reserve();$ctx=$x['context_id'];$token=$x['handoff_token'];$this->act($this->w);$peer=$this->peer();$otherSession=$this->request($this->w);
        $primary=DB::connection('pgsql');$primary->beginTransaction();$peer->statement("SET lock_timeout = '150ms'");
        try{$primary->table('kiosks')->where('id',$this->kiosk)->lockForUpdate()->first();
            $this->onPeer(fn()=>$this->deny(409,fn()=>$this->consents->decide($otherSession,$ctx,true,'identity-demo-v1',$token)));
            $this->assertSame(0,$primary->table('consents')->count());
        }finally{$primary->rollBack();$peer->statement('SET lock_timeout TO DEFAULT');}
        $c=$this->consents->decide($this->wr,$ctx,false,'identity-demo-v1',$token);
        $this->onPeer(fn()=>$this->deny(409,fn()=>$this->consents->decide($otherSession,$ctx,true,'identity-demo-v1',$token)));
        $this->assertFalse($c['accepted']);$this->assertSame(1,DB::table('consents')->count());
    }
    public function test_cancel_rejects_non_previsit_session_without_provenance(): void
    {
        $this->act($this->k);$id=(string)Str::uuid();$t=IdentityRules::stamp(now()->timestamp);
        DB::table('kiosk_sessions')->insert(['id'=>$id,'kiosk_id'=>$this->kiosk,'opened_by_user_id'=>$this->k->id,'kind'=>'SCREENING','opened_at'=>$t]);
        $this->deny(409,fn()=>$this->contexts->cancel($this->kr,$id,'SESSION_LOST'));
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$id)->value('closed_at'));
    }
    public function test_audit_failure_rolls_back_reservation_and_session_marker(): void
    {
        $armed=true;DB::listen(function($query)use(&$armed){
            if($armed&&str_contains(strtolower($query->sql),'insert into "audit_logs"')){$armed=false;throw new \RuntimeException('Synthetic audit failure.');}
        });
        try{$this->reserve();$this->fail('Expected synthetic audit write failure.');}catch(\RuntimeException $e){$this->assertSame('Synthetic audit failure.',$e->getMessage());}
        $this->assertFalse($armed);$this->assertSame(0,DB::table('kiosk_sessions')->count());$this->assertSame(0,DB::table('audit_logs')->count());
        $this->assertNull($this->kr->session()->get(PreVisitContextService::MARKER));
    }
    public function test_existing_context_can_finish_after_noon(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T11:59:00+07:00'));SessionSecurity::touch($this->kr,$this->k);SessionSecurity::touch($this->wr,$this->w);
        [$ctx,$c]=$this->adult();$this->travel(60)->seconds();
        $this->assertSame('VERIFIED',$this->verify($ctx,$c)['status']);
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$ctx)->value('closed_at'));
    }
    public function test_wrong_purpose_consent_never_authorizes_identity_processing(): void
    {
        [$ctx,$c]=$this->adult();DB::table('consents')->where('id',$c)->update(['purpose'=>'SCREENING']);
        $this->deny(403,fn()=>$this->verify($ctx,$c));$this->assertSame(0,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);$this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_composition_root_mock_only_and_no_outer_transaction(): void
    {
        $this->assertInstanceOf(IdentityServices::class,IdentityServices::make());config(['sehati.identity.mode'=>'real']);$this->deny(503,fn()=>IdentityServices::make());
        [$ctx,$c]=$this->adult();DB::beginTransaction();try{$this->expectException(\LogicException::class);$this->verify($ctx,$c);}finally{DB::rollBack();}
    }

    public function test_account_alias_without_linked_profile_is_denied(): void
    {
        DB::table('patient_profiles')->where('user_id',$this->w->id)->update(['user_id'=>null]);
        $this->deny(403,fn()=>$this->reserve());
        $this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    public function test_noncanonical_profile_demographics_are_denied(): void
    {
        DB::table('patient_profiles')->where('user_id',$this->w->id)->update(['name'=>'Modified synthetic profile']);
        $this->deny(403,fn()=>$this->reserve());
        $this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    public function test_profile_linkage_is_rechecked_after_consent(): void
    {
        [$ctx,$c]=$this->adult();
        DB::table('patient_profiles')->where('user_id',$this->w->id)->update(['user_id'=>null]);
        $this->deny(403,fn()=>$this->verify($ctx,$c));
        $this->assertSame(0,$this->ocrCalls);$this->assertSame(0,$this->providerCalls);
    }
    public function test_account_linked_a01_is_not_a_kader_recorded_subject(): void
    {
        $id=(string)Str::uuid();
        (new \App\Models\PatientProfile())->forceFill(['id'=>$id,'user_id'=>$this->guardian->id,'synthetic_identity'=>'0000000000000101','name'=>'Demo Adult A01','birth_date'=>'1990-01-15','sex'=>'F'])->saveOrFail();
        $this->profileIds[]=$id;
        $this->deny(403,fn()=>$this->reserve('KADER_RECORDED_SUBJECT','A01'));
        $this->assertSame(0,DB::table('kiosk_sessions')->count());
    }
    public function test_cancel_reconciles_expired_unused_verification(): void
    {
        [$ctx,$c]=$this->adult();$v=$this->verify($ctx,$c);
        $this->travel(900)->seconds();$this->act($this->k);SessionSecurity::touch($this->kr,$this->k);
        $this->contexts->cancel($this->kr,$ctx,'ABANDONED');
        $this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$v['verification_id'])->value('status'));
        $this->assertSame(1,DB::table('audit_logs')->where('action','VERIFICATION_EXPIRED')->count());
    }
    public function test_guardian_handoff_cannot_be_opened_even_when_encrypted(): void
    {
        $id=(string)Str::uuid();$t=now()->timestamp;
        $token=\App\Services\Identity\IdentityHandoff::issue(['context_id'=>$id,'issuer_id'=>(int)$this->k->id,'participant_id'=>(int)$this->guardian->id,'issued_at'=>$t,'mode'=>'GUARDIAN','subject_ref'=>'C01']);
        $this->deny(403,fn()=>\App\Services\Identity\IdentityHandoff::open($token,(int)$this->guardian->id,$id,$t));
    }

    public static function linkedSubjects(): array {return [['P02','0000000000000002','Warga Demo Hijau','F'],['P03','0000000000000003','Sugeno','M']];}
    #[DataProvider('linkedSubjects')]
    public function test_other_linked_warga_subjects_can_verify(string $subject,string $nik,string $name,string $sex): void
    {
        $owner=$this->other;
        if($subject==='P03'){
            $owner=User::factory()->create(['role'=>'WARGA','email'=>'warga-p03@example.test']);$this->userIds[]=$owner->id;
            [, $manifest]=\Database\Seeders\ScenarioFixtureSeeder::catalog();
            $id=$manifest['scenarios'][$subject]['patient_id'];
            (new \App\Models\PatientProfile())->forceFill(['id'=>$id,'user_id'=>$owner->id,'synthetic_identity'=>$nik,'name'=>$name,'birth_date'=>null,'sex'=>$sex])->saveOrFail();$this->profileIds[]=$id;
        }
        $x=$this->reserve('WARGA_SELF',$subject,$owner);$this->act($owner);$r=$this->request($owner);
        $c=$this->consents->decide($r,$x['context_id'],true,'identity-demo-v1',$x['handoff_token']);
        $result=$this->verification->verify($r,$x['context_id'],$c['consent_id'],$subject.'_OK');
        $this->assertSame('VERIFIED',$result['status']);
        $this->assertSame($nik,DB::table('identity_verifications')->where('id',$result['verification_id'])->value('synthetic_identity'));
    }
}
