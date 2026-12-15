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
final class NewPatientRegistrationServiceTest extends TestCase
{
    private const PEER='f222_peer';
    private array $userIds=[];
    private ?int $kiosk=null;
    private bool $safe=false;
    private User $k,$w,$other,$third,$guardian,$doctor;
    private array $patientIds=[];
    private \App\Services\Identity\NewPatientRegistrationService $patients;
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
        $this->patients=new \App\Services\Identity\NewPatientRegistrationService($this->registry,$this->contexts,$this->verification);
    }
    protected function tearDown(): void
    {
        try{
            DB::setDefaultConnection('pgsql');DB::purge(self::PEER);
            if($this->safe){SeedSafety::testing();
                // Only delete test-owned rows, in FK order. No TRUNCATE, migration or general cleanup.
                DB::transaction(function(){
                    if($this->kiosk!==null){
                        $owned=DB::table('kiosk_sessions')->where('kiosk_id',$this->kiosk)->whereIn('opened_by_user_id',$this->userIds);
                        $sessions=(clone $owned)->pluck('id')->all();
                        $this->patientIds=array_unique(array_merge($this->patientIds,(clone $owned)->whereNotNull('patient_profile_id')->pluck('patient_profile_id')->all()));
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
    private function verified(string $subject='A01',?User $owner=null): array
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
        $this->assertSame(0,DB::table('audit_logs')->where('action','PATIENT_REGISTERED')->count());
    }
    public static function adults(): array {return [['A01',null]];}
    #[DataProvider('adults')]
    public function test_register_canonical_adult(string $subject,?string $owner): void
    {
        $u=$owner===null?null:$this->$owner;$a=$this->verified($subject,$u);[$r,$ctx,$c,$v]=$a;
        $ref=$this->registry->referenceFor($this->registry->authorization->subject($subject)['synthetic_identity']);
        $this->assertSame(0,DB::table('patient_profiles')->count());$users=DB::table('users')->count();
        $result=$this->patients->register(...[...$a,['confirmed'=>true,'name'=>$ref->name,'birth_date'=>$ref->birthDate,'sex'=>$ref->sex]]);
        $id=$result['patient_id'];$this->patientIds[]=$id;
        $this->assertSame(['patient_id'=>$id,'next_action'=>'WAIT_PATIENT_PROFILE_MODULE','simulated'=>true],$result);
        $p=DB::table('patient_profiles')->where('id',$id)->sole();
        $this->assertSame($u?->id,$p->user_id);$this->assertSame($ref->name,$p->name);$this->assertSame($ref->birthDate,$p->birth_date);$this->assertSame($ref->sex,$p->sex);$this->assertSame($ref->syntheticIdentity,$p->synthetic_identity);
        $this->assertSame($id,DB::table('kiosk_sessions')->where('id',$ctx)->value('patient_profile_id'));
        $this->assertSame($id,DB::table('consents')->where('id',$c)->value('patient_profile_id'));
        $row=DB::table('identity_verifications')->where('id',$v)->sole();$this->assertSame($id,$row->patient_profile_id);$this->assertNotNull($row->consumed_at);$this->assertSame('VERIFIED',$row->status);
        $audit=DB::table('audit_logs')->where('action','PATIENT_REGISTERED')->sole();$this->assertSame($id,$audit->resource_id);$this->assertSame($ctx,$audit->correlation_id);$this->assertSame($u?->id??$this->k->id,$audit->actor_user_id);
        $meta=json_decode($audit->metadata,true);ksort($meta);$this->assertSame(['context_id'=>$ctx,'verification_id'=>$v],$meta);
        $this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));
        $this->assertSame(1,DB::table('patient_profiles')->count());$this->assertSame(1,DB::table('audit_logs')->where('action','PATIENT_REGISTERED')->count());
        foreach(['visits','patient_guardians','patient_health_profiles'] as $table)$this->assertSame(0,DB::table($table)->count());
        $this->assertSame($users,DB::table('users')->count());$this->assertSame(1,$this->ocrCalls);$this->assertSame(1,$this->providerCalls);
    }
    public function test_explicit_confirmation_and_types(): void
    {
        $a=$this->verified();foreach([[],['confirmed'=>false],['confirmed'=>'true'],['confirmed'=>1],['confirmed'=>null]] as $p)$this->deny(422,fn()=>$this->patients->register(...[...$a,$p]));
        $this->assertUnlinked($a);$this->assertSame(0,DB::table('patient_profiles')->count());
    }
    public function test_client_cannot_override_canonical_or_owner(): void
    {
        $a=$this->verified();foreach([['name'=>'Other name'],['birth_date'=>null],['birth_date'=>'1968-02-31'],['sex'=>'M'],['sex'=>false],['synthetic_identity'=>'0000000000000002'],['user_id'=>$this->other->id],['id'=>(string)Str::uuid()],['guardian_id'=>$this->guardian->id]] as $p)$this->deny(422,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]+$p]));
        $this->assertUnlinked($a);$this->assertSame(0,DB::table('patient_profiles')->count());
    }
    public function test_canonical_dob_cannot_be_overridden(): void
    {
        $a=$this->verified();$this->deny(422,fn()=>$this->patients->register(...[...$a,['confirmed'=>true,'birth_date'=>'1996-01-01']]));$this->assertUnlinked($a);
    }

    public function test_profile_appears_after_resolution(): void
    {
        $a=$this->verified();$existing=new \App\Services\Identity\ExistingPatientService($this->registry,$this->contexts,$this->verification);
        $this->assertSame('REGISTER_PATIENT',$existing->resolve(...$a)['next_action']);$id=$this->profile('A01',null);
        $before=(array)DB::table('patient_profiles')->where('id',$id)->first();$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));
        $this->assertSame($before,(array)DB::table('patient_profiles')->where('id',$id)->first());$this->assertUnlinked($a);
    }

    public function test_existing_owner_and_account_conflict(): void
    {
        $a=$this->verified();$id=$this->profile('A01',$this->other);
        $this->deny(403,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));
        DB::table('patient_profiles')->where('id',$id)->update(['user_id'=>null]);$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertUnlinked($a);
    }

    public function test_kader_cannot_register_linked_or_existing_adult(): void
    {
        $a=$this->verified('A01');$id=$this->profile('A01',$this->w);$this->deny(403,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));
        DB::table('patient_profiles')->where('id',$id)->update(['user_id'=>null]);$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertUnlinked($a);
    }
    public function test_exact_expiry_without_registration(): void
    {
        $a=$this->verified();[$r,$ctx,$c,$v]=$a;$this->travel(900)->seconds();SessionSecurity::touch($r,$this->k);
        $this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$v)->value('status'));$this->assertUnlinked($a);
    }
    public function test_revocation_assignment_and_wrong_actor(): void
    {
        $a=$this->verified();[$r,$ctx,$c,$v]=$a;$this->act($this->other);$this->deny(403,fn()=>$this->patients->register($this->otherR,$ctx,$c,$v,['confirmed'=>true]));$this->act($this->k);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);$this->deny(403,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);$this->consents->revoke($r,$ctx,$c,'WITHDRAWN');$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertUnlinked($a);
    }
    public function test_invalid_verification_and_wrong_ids(): void
    {
        $a=$this->verified();[$r,$ctx,$c,$v]=$a;
        $this->deny(403,fn()=>$this->patients->register($r,$ctx,$c,(string)Str::uuid(),['confirmed'=>true]));
        DB::table('identity_verifications')->where('id',$v)->update(['synthetic_identity'=>'0000000000000002']);
        $this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertUnlinked($a);
    }

    public function test_audit_failure_rolls_back_insert_and_links(): void
    {
        $a=$this->verified();$armed=true;DB::listen(function($q)use(&$armed){if($armed&&str_contains(strtolower($q->sql),'insert into "audit_logs"')){$armed=false;throw new \RuntimeException('Synthetic registration audit failure.');}});
        try{$this->patients->register(...[...$a,['confirmed'=>true]]);$this->fail('Expected audit failure');}catch(\RuntimeException $e){$this->assertSame('Synthetic registration audit failure.',$e->getMessage());}finally{$armed=false;}
        $this->assertUnlinked($a);$this->assertSame(0,DB::table('patient_profiles')->count());$this->patientIds[]=$this->patients->register(...[...$a,['confirmed'=>true]])['patient_id'];
    }
    public function test_overlapping_registration_single_consumption(): void
    {
        $a=$this->verified();$peer=$this->peer();$peer->statement("SET lock_timeout = '150ms'");$armed=true;$overlap=false;
        DB::listen(function($q)use(&$armed,&$overlap,$a){if($armed&&str_contains(strtolower($q->sql),'insert into "audit_logs"')){$armed=false;$overlap=true;$this->onPeer(fn()=>$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]])));}});
        try{$this->patientIds[]=$this->patients->register(...[...$a,['confirmed'=>true]])['patient_id'];}finally{$armed=false;$peer->statement('SET lock_timeout TO DEFAULT');}
        $this->assertTrue($overlap);$this->onPeer(fn()=>$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]])));$this->assertSame(1,DB::table('patient_profiles')->count());$this->assertSame(1,DB::table('audit_logs')->where('action','PATIENT_REGISTERED')->count());
    }
    public function test_actual_unique_index_race_rolls_back_loser(): void
    {
        $a=$this->verified('A01');$this->peer();$armed=true;$winner=null;$lookups=0;
        // Independent DB writer wins after the empty locked lookup. This specifically tests the unique-index backstop, not a second authorized service actor.
        DB::listen(function($q)use(&$armed,&$winner,&$lookups){if($armed&&str_contains(strtolower($q->sql),'from "patient_profiles"')&&str_contains(strtolower($q->sql),'for update')&&++$lookups===2){$armed=false;$winner=$this->onPeer(fn()=>$this->profile('A01',null));}});
        try{$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));}finally{$armed=false;}
        $this->assertNotNull($winner);$this->assertSame(1,DB::table('patient_profiles')->count());$this->assertSame($winner,DB::table('patient_profiles')->value('id'));$this->assertUnlinked($a);
    }
    public function test_authenticated_self_registration_is_rejected_for_all_catalog_adults(): void
    {
        foreach(['P01'=>'w','P02'=>'other','P03'=>'third'] as $subject=>$key){
            $owner=$this->$key;$this->deny(403,fn()=>$this->reserve('WARGA_SELF',$subject,$owner));
        }
        $this->profile('P01',$this->w);$a=$this->verified('P01',$this->w);
        $this->deny(403,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertUnlinked($a);
    }

    public function test_accountless_withdrawal_attestation(): void
    {
        $a=$this->verified('A01');[$r,$ctx,$c,$v]=$a;$this->patientIds[]=$this->patients->register(...[...$a,['confirmed'=>true]])['patient_id'];
        $life=new \App\Services\Identity\IdentityPreActivationLifecycle($this->contexts);$this->deny(422,fn()=>$life->withdraw($r,$c,'WITHDRAWN'));$this->assertSame($c,$life->withdraw($r,$c,'WITHDRAWN',true)['consent_id']);$this->assertNotNull(DB::table('identity_verifications')->where('id',$v)->value('consumed_at'));
    }
    public function test_guardian_and_durable_boundary(): void
    {
        $this->deny(403,fn()=>$this->reserve('GUARDIAN','C01',$this->guardian));
        $this->act($this->guardian);$this->deny(403,fn()=>$this->patients->register($this->gr,(string)Str::uuid(),(string)Str::uuid(),(string)Str::uuid(),['confirmed'=>true]));
        $a=$this->verified();$this->deny(401,fn()=>IdentityServices::make(true)->newPatients->register(...[...$a,['confirmed'=>true]]));$this->assertSame(0,DB::table('patient_profiles')->count());$this->assertUnlinked($a);
    }

    public function test_registration_at_899_seconds_preserves_deadline(): void
    {
        $a=$this->verified();[$r,$ctx,$c,$v]=$a;$this->travel(899)->seconds();SessionSecurity::touch($r,$this->k);
        $this->patientIds[]=$this->patients->register(...[...$a,['confirmed'=>true]])['patient_id'];
        $row=DB::table('identity_verifications')->where('id',$v)->sole();$this->assertSame(899,IdentityRules::epoch($row->consumed_at)-IdentityRules::epoch($row->created_at));
    }
    public function test_deadline_reached_after_insert_rolls_back_profile(): void
    {
        $a=$this->verified();[$r,$ctx,$c,$v]=$a;$this->travel(899)->seconds();SessionSecurity::touch($r,$this->k);$armed=true;
        DB::listen(function($q)use(&$armed){if($armed&&str_contains(strtolower($q->sql),'insert into "patient_profiles"')){$armed=false;$this->travel(1)->seconds();}});
        try{$this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));}finally{$armed=false;}
        $this->assertUnlinked($a);$this->assertSame(0,DB::table('patient_profiles')->count());
        $this->deny(409,fn()=>$this->patients->register(...[...$a,['confirmed'=>true]]));$this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$v)->value('status'));
    }
}
