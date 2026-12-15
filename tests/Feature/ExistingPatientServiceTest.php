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
final class ExistingPatientServiceTest extends TestCase
{
    private const PEER='f221_peer';
    private array $userIds=[];
    private ?int $kiosk=null;
    private bool $safe=false;
    private User $k,$w,$other,$third,$guardian,$doctor;
    private array $patientIds=[];
    private \App\Services\Identity\ExistingPatientService $patients;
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
            foreach(['k'=>['KADER','kader@example.test'],'w'=>['WARGA','warga@example.test'],'other'=>['WARGA','warga-p02@example.test'],'third'=>['WARGA','warga-p03@example.test'],'guardian'=>['WARGA','guardian-f2@example.test'],'doctor'=>['DOKTER','dokter@example.test']] as $key=>[$role,$email]){
                $this->$key=User::factory()->create(['role'=>$role,'email'=>$email,'password'=>'SyntheticF213TestPassword123']);$this->userIds[]=$this->$key->id;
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
        $this->patients=new \App\Services\Identity\ExistingPatientService($this->registry,$this->contexts,$this->verification);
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
                    if($this->patientIds)DB::table('patient_profiles')->whereIn('id',$this->patientIds)->delete();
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
    private function profile(string $subject,?User $owner,array $overrides=[]): string
    {
        $ref=$this->registry->referenceFor($this->registry->authorization->subject($subject)['synthetic_identity']);
        [, $manifest]=\Database\Seeders\ScenarioFixtureSeeder::catalog();
        $id=$subject==='A01'?(string)Str::uuid():$manifest['scenarios'][$subject]['patient_id'];$this->patientIds[]=$id;
        DB::table('patient_profiles')->insert($overrides+['id'=>$id,'user_id'=>$owner?->id,'name'=>$ref->name,'birth_date'=>$ref->birthDate,'sex'=>$ref->sex,'synthetic_identity'=>$ref->syntheticIdentity,'created_at'=>now(),'updated_at'=>now()]);return $id;
    }
    private function verified(string $subject='P01',?User $owner=null): array
    {
        if($subject==='A01'){
            $x=$this->reserve('KADER_RECORDED_SUBJECT','A01');$r=$this->kr;
            $c=$this->consents->decide($r,$x['context_id'],true,'identity-demo-v1',null,true);
        }else{
            $u=$owner??$this->w;$x=$this->reserve('WARGA_SELF',$subject,$u);$this->act($u);$r=$this->request($u);
            $c=$this->consents->decide($r,$x['context_id'],true,'identity-demo-v1',$x['handoff_token']);
        }
        $v=$this->verification->verify($r,$x['context_id'],$c['consent_id'],$subject.'_OK');
        $this->assertSame('VERIFIED',$v['status']);return [$r,$x['context_id'],$c['consent_id'],$v['verification_id']];
    }
    private function assertUnlinked(array $a): void
    {
        [, $ctx,$c,$v]=$a;
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$ctx)->value('patient_profile_id'));
        $this->assertNull(DB::table('consents')->where('id',$c)->value('patient_profile_id'));
        $row=DB::table('identity_verifications')->where('id',$v)->first();$this->assertNull($row->patient_profile_id);$this->assertNull($row->consumed_at);
        $this->assertSame(0,DB::table('audit_logs')->where('action','PATIENT_CONFIRMED')->count());
    }
    public static function adults(): array {return [['P01','w','S. A.',1968,'F'],['P02','other','W. D. H.',null,'F'],['P03','third','S.',null,'M'],['A01',null,'D. A. A.',1990,'F']];}
    #[DataProvider('adults')]
    public function test_resolve_and_confirm_existing_adult(string $subject,?string $owner,string $initials,?int $year,string $sex): void
    {
        $u=$owner===null?null:$this->$owner;$id=$this->profile($subject,$u);$a=$this->verified($subject,$u);[$r,$ctx,$c,$v]=$a;
        $before=(array)DB::table('patient_profiles')->where('id',$id)->first();
        $usersBefore=DB::table('users')->orderBy('id')->get()->toJson();
        $masked=$this->patients->resolve(...$a);
        $this->assertSame(['patient_id'=>$id,'name_initials'=>$initials,'birth_year'=>$year,'sex'=>$sex],$masked['masked_profile']);
        $this->assertSame('CONFIRM_EXISTING_PATIENT',$masked['next_action']);$this->assertUnlinked($a);
        $result=$this->patients->confirm(...[...$a,$id,true]);$this->assertSame(['patient_id'=>$id,'next_action'=>'WAIT_PATIENT_PROFILE_MODULE','simulated'=>true],$result);
        $this->assertSame($id,DB::table('kiosk_sessions')->where('id',$ctx)->value('patient_profile_id'));
        $this->assertSame($id,DB::table('consents')->where('id',$c)->value('patient_profile_id'));
        $row=DB::table('identity_verifications')->where('id',$v)->first();$this->assertSame($id,$row->patient_profile_id);$this->assertNotNull($row->consumed_at);$this->assertSame('VERIFIED',$row->status);
        $this->assertSame($before,(array)DB::table('patient_profiles')->where('id',$id)->first());$this->assertSame(1,DB::table('patient_profiles')->count());$this->assertSame(0,DB::table('visits')->count());
        $audit=DB::table('audit_logs')->where('action','PATIENT_CONFIRMED')->sole();$this->assertSame($id,$audit->resource_id);$this->assertSame($ctx,$audit->correlation_id);
        $metadata=json_decode($audit->metadata,true);ksort($metadata);$this->assertSame(['context_id'=>$ctx,'verification_id'=>$v],$metadata);
        $this->deny(409,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertSame(1,DB::table('audit_logs')->where('action','PATIENT_CONFIRMED')->count());
        $this->assertSame(1,$this->ocrCalls);$this->assertSame(1,$this->providerCalls);
        $this->assertSame($usersBefore,DB::table('users')->orderBy('id')->get()->toJson());
        foreach(['patient_guardians','patient_health_profiles','appointments','visits','measurements','ews_assessments'] as $table)$this->assertSame(0,DB::table($table)->count());
        if($subject==='A01'){
            $life=new \App\Services\Identity\IdentityPreActivationLifecycle($this->contexts);
            $this->deny(422,fn()=>$life->withdraw($r,$c,'WITHDRAWN'));
            $this->assertSame($c,$life->withdraw($r,$c,'WITHDRAWN',true)['consent_id']);
            $this->assertNotNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
            $this->assertNotNull(DB::table('identity_verifications')->where('id',$v)->value('consumed_at'));
        }
    }
    public function test_missing_profile_registration_required_without_creation(): void
    {
        $a=$this->verified('A01');$this->assertSame('REGISTER_PATIENT',$this->patients->resolve(...$a)['next_action']);$this->assertNull($this->patients->resolve(...$a)['masked_profile']);
        $this->deny(409,fn()=>$this->patients->confirm(...[...$a,(string)Str::uuid(),true]));$this->assertSame(0,DB::table('patient_profiles')->count());$this->assertUnlinked($a);
    }
    public function test_wrong_owner_and_accountless_takeover_denied(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();
        DB::table('patient_profiles')->where('id',$id)->update(['user_id'=>$this->other->id]);$this->deny(403,fn()=>$this->patients->resolve(...$a));
        DB::table('patient_profiles')->where('id',$id)->update(['user_id'=>null]);$this->deny(403,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
    }
    public function test_kader_cannot_claim_account_linked_profile(): void
    {
        $id=$this->profile('A01',null);$a=$this->verified('A01');DB::table('patient_profiles')->where('id',$id)->update(['user_id'=>$this->w->id]);$this->deny(403,fn()=>$this->patients->resolve(...$a));$this->deny(403,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
    }
    public function test_own_conflicting_identity_and_canonical_mismatch(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();
        DB::table('patient_profiles')->where('id',$id)->update(['synthetic_identity'=>'0000000000000002']);$this->deny(403,fn()=>$this->patients->resolve(...$a));
        DB::table('patient_profiles')->where('id',$id)->update(['synthetic_identity'=>'0000000000000001','name'=>'Demo Conflicting Name']);$this->deny(403,fn()=>$this->patients->resolve(...$a));$this->assertUnlinked($a);
    }
    public function test_explicit_confirmation_and_exact_profile_required(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();$this->deny(422,fn()=>$this->patients->confirm(...[...$a,$id,false]));$this->deny(403,fn()=>$this->patients->confirm(...[...$a,(string)Str::uuid(),true]));$this->assertUnlinked($a);
    }
    public function test_wrong_actor_context_and_verification_are_denied(): void
    {
        $this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;
        $this->deny(403,fn()=>$this->patients->resolve($r,$ctx,$c,(string)Str::uuid()));$this->deny(403,fn()=>$this->patients->resolve($r,$ctx,(string)Str::uuid(),$v));
        $this->act($this->other);$this->deny(403,fn()=>$this->patients->resolve($this->otherR,$ctx,$c,$v));$this->assertUnlinked($a);
    }
    public function test_expiry_exact_boundary_persists_without_consumption(): void
    {
        $this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;
        $this->travel(899)->seconds();SessionSecurity::touch($r,$this->w);$this->assertSame('CONFIRM_EXISTING_PATIENT',$this->patients->resolve(...$a)['next_action']);
        $this->travel(1)->seconds();SessionSecurity::touch($r,$this->w);$this->deny(409,fn()=>$this->patients->resolve(...$a));$this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$v)->value('status'));$this->assertUnlinked($a);
    }
    public function test_revoked_consent_and_assignment_loss_block_confirmation(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);$this->deny(403,fn()=>$this->patients->confirm(...[...$a,$id,true]));
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);$this->peer();$this->onPeer(fn()=>$this->consents->revoke($r,$ctx,$c,'WITHDRAWN'));$this->deny(409,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
    }
    public function test_rollback_if_audit_write_fails(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();$armed=true;
        DB::listen(function($query)use(&$armed){if($armed&&str_contains(strtolower($query->sql),'insert into "audit_logs"')){$armed=false;throw new \RuntimeException('Synthetic confirmation audit failure.');}});
        try{$this->patients->confirm(...[...$a,$id,true]);$this->fail('Expected audit failure');}catch(\RuntimeException $e){$this->assertSame('Synthetic confirmation audit failure.',$e->getMessage());}finally{$armed=false;}
        $this->assertUnlinked($a);$this->assertSame($id,$this->patients->confirm(...[...$a,$id,true])['patient_id']);
    }
    public function test_overlapping_confirmation_two_connections_only_one_consumes(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();$peer=$this->peer();$peer->statement("SET lock_timeout = '150ms'");$armed=true;$overlap=false;
        DB::listen(function($query)use(&$armed,&$overlap,$a,$id){if($armed&&str_contains(strtolower($query->sql),'insert into "audit_logs"')){$armed=false;$overlap=true;$this->onPeer(fn()=>$this->deny(409,fn()=>$this->patients->confirm(...[...$a,$id,true])));}});
        try{$this->assertSame($id,$this->patients->confirm(...[...$a,$id,true])['patient_id']);}finally{$armed=false;$peer->statement('SET lock_timeout TO DEFAULT');}
        $this->assertTrue($overlap);$this->onPeer(fn()=>$this->deny(409,fn()=>$this->patients->confirm(...[...$a,$id,true])));$this->assertSame(1,DB::table('audit_logs')->where('action','PATIENT_CONFIRMED')->count());
    }
    public function test_linked_adult_can_withdraw_preserving_consumption_and_links(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;$this->patients->confirm(...[...$a,$id,true]);
        $old=(array)DB::table('identity_verifications')->where('id',$v)->first();
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);$fresh=$this->request($this->w);
        $life=new \App\Services\Identity\IdentityPreActivationLifecycle($this->contexts);$this->assertSame($c,$life->withdraw($fresh,$c,'WITHDRAWN')['consent_id']);
        $this->assertNotNull(DB::table('consents')->where('id',$c)->value('revoked_at'));$this->assertSame($id,DB::table('consents')->where('id',$c)->value('patient_profile_id'));$this->assertSame($old,(array)DB::table('identity_verifications')->where('id',$v)->first());
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$ctx)->value('closed_at'));$this->deny(409,fn()=>$life->withdraw($fresh,$c,'WITHDRAWN'));
    }
    public function test_guardian_and_durable_boundary_do_not_grant_patient_access(): void
    {
        $this->deny(403,fn()=>$this->reserve('GUARDIAN','C01',$this->guardian));
        $this->act($this->guardian);$this->deny(403,fn()=>$this->patients->resolve($this->gr,(string)Str::uuid(),(string)Str::uuid(),(string)Str::uuid()));
        $this->profile('P01',$this->w);$a=$this->verified();
        $this->deny(401,fn()=>IdentityServices::make(true)->existingPatients->resolve(...$a));
        $this->assertSame(0,DB::table('patient_guardians')->count());$this->assertUnlinked($a);
    }
    public function test_failed_verification_never_resolves_patient(): void
    {
        $this->profile('P01',$this->w);[$ctx,$c]=$this->adult();$v=$this->verify($ctx,$c,'P01_MISMATCH');$this->assertSame('FAILED',$v['status']);
        $this->deny(409,fn()=>$this->patients->resolve($this->wr,$ctx,$c,$v['verification_id']));$this->assertUnlinked([$this->wr,$ctx,$c,$v['verification_id']]);
    }
    public function test_tampered_verified_identity_and_unrelated_linked_withdrawal_denied(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;
        DB::table('identity_verifications')->where('id',$v)->update(['synthetic_identity'=>'0000000000000002']);$this->deny(409,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
        DB::table('kiosk_sessions')->where('id',$ctx)->update(['patient_profile_id'=>$id]);DB::table('consents')->where('id',$c)->update(['patient_profile_id'=>$id]);
        $life=new \App\Services\Identity\IdentityPreActivationLifecycle($this->contexts);$this->deny(409,fn()=>$life->withdraw($r,$c,'WITHDRAWN'));$this->assertNull(DB::table('consents')->where('id',$c)->value('revoked_at'));
    }

    public function test_self_missing_profile_denied_before_reservation_and_after_verification(): void
    {
        $this->deny(403,fn()=>$this->reserve());
        $id=$this->profile('P01',$this->w);$a=$this->verified();
        DB::table('patient_profiles')->where('id',$id)->delete();
        $this->deny(403,fn()=>$this->patients->resolve(...$a));
        $this->deny(403,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
    }
    public function test_other_session_of_same_actor_cannot_resolve_or_confirm(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();[$r,$ctx,$c,$v]=$a;
        $second=$this->request($this->w);
        $second->session()->put(PreVisitContextService::MARKER,$r->session()->get(PreVisitContextService::MARKER));
        $this->deny(403,fn()=>$this->patients->resolve($second,$ctx,$c,$v));
        $this->deny(403,fn()=>$this->patients->confirm($second,$ctx,$c,$v,$id,true));$this->assertUnlinked($a);
    }
    public function test_profile_change_after_resolution_blocks_confirmation(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();
        $this->assertSame($id,$this->patients->resolve(...$a)['masked_profile']['patient_id']);
        DB::table('patient_profiles')->where('id',$id)->update(['name'=>'Changed Synthetic Name']);
        $this->deny(403,fn()=>$this->patients->confirm(...[...$a,$id,true]));$this->assertUnlinked($a);
    }
    public function test_composition_root_existing_patient_service_uses_shared_context(): void
    {
        $id=$this->profile('P01',$this->w);$a=$this->verified();
        $service=IdentityServices::make()->existingPatients;
        $this->assertSame($id,$service->resolve(...$a)['masked_profile']['patient_id']);
        $this->assertSame($id,$service->confirm(...[...$a,$id,true])['patient_id']);
    }
}
