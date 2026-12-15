<?php
declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Middleware\IdentitySerializedStartSession;
use App\Models\User;
use App\Services\Auth\ResourceScope;
use App\Services\Identity\{GuardianReceipt,GuardianVerificationService,IdentityRateLimit};
use Database\Factories\{KioskFactory,KaderAssignmentFactory,KioskServiceDayFactory};
use Database\Seeders\{SeedSafety,SyntheticLoginIdentity};
use Illuminate\Cache\RateLimiter;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\{Auth,Cache,DB};
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Committed fixture graph, real login/CSRF/durable HTTP, no external database. */
final class GuardianHttpTest extends TestCase
{
    private const PASSWORD='SyntheticGuardianTestPassword123';
    private const PEER='guardian_test_peer';
    private bool $safe=false;
    private array $users=[],$profiles=[],$sessions=[];
    private ?int $kiosk=null;
    private User $kader,$guardian,$other;
    private ?User $otherKader=null;
    protected function setUp(): void
    {
        parent::setUp();SeedSafety::testing();
        foreach(DB::select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $row)if(DB::table($row->tablename)->count()!==0)throw new \RuntimeException('Nonempty isolated database.');
        $this->safe=true;$this->travelTo(Carbon::parse('2026-12-14T08:30:00+07:00'));
        $this->kader=User::factory()->create(['role'=>'KADER','email'=>'kader@example.test','password'=>self::PASSWORD]);$this->users[]=$this->kader->id;
        $this->guardian=User::factory()->create(['role'=>'WARGA','email'=>'warga@example.test','name'=>'Demo WARGA','password'=>self::PASSWORD]);$this->users[]=$this->guardian->id;
        $this->other=User::factory()->create(['role'=>'WARGA','email'=>'warga-p02@example.test','name'=>'Demo P02','password'=>self::PASSWORD]);$this->users[]=$this->other->id;
        foreach([[$this->guardian,'P01'],[$this->other,'P02']] as [$u,$ref])$this->profiles[]=DB::transaction(fn()=>SyntheticLoginIdentity::ensureProfile($u,$ref))->id;
        $this->kiosk=(int)KioskFactory::new()->create(['status'=>'ACTIVE'])->id;
        KaderAssignmentFactory::new()->create(['user_id'=>$this->kader->id,'kiosk_id'=>$this->kiosk]);
        KioskServiceDayFactory::new()->create(['kiosk_id'=>$this->kiosk,'service_date'=>'2026-12-14','screening_enabled'=>true]);
        // Create the comparison actor under the original SeedSafety configuration, before durable HTTP.
        if($this->name()==='test_revoke_rollback_and_actual_kader_correction_authority'){
            $this->otherKader=User::factory()->create(['role'=>'KADER','password'=>self::PASSWORD]);$this->users[]=$this->otherKader->id;
        }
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
            if($this->safe){
                SeedSafety::testing();$ids=$this->kiosk===null?[]:DB::table('kiosk_sessions')->where('kiosk_id',$this->kiosk)->pluck('id')->all();
                $limiter=new RateLimiter(Cache::store('database'));
                foreach(['127.0.0.1','127.0.0.2'] as $ip)$limiter->clear(IdentityRateLimit::PREFIX.'ip:'.hash('sha256',inet_pton($ip)));
                foreach($this->users as $uid)foreach(['reserve','verify','guardian:consent','guardian:complete','guardian:withdraw','guardian:cancel','guardian:revoke'] as $op)$limiter->clear(IdentityRateLimit::PREFIX.$op.':'.$uid);
                DB::transaction(function()use($ids){
                    if($ids){
                        foreach($ids as $id)DB::table('cache')->where('key',GuardianReceipt::PREFIX.$id)->delete();
                        $consents=DB::table('consents')->whereIn('kiosk_session_id',$ids)->pluck('id')->all();
                        DB::table('patient_guardians')->whereIn('consent_id',$consents)->delete();
                        DB::table('identity_verifications')->whereIn('kiosk_session_id',$ids)->delete();
                        DB::table('consents')->whereIn('id',$consents)->delete();
                        DB::table('audit_logs')->whereIn('correlation_id',$ids)->delete();
                        DB::table('kiosk_sessions')->whereIn('id',$ids)->where('kiosk_id',$this->kiosk)->delete();
                    }
                    if($this->kiosk!==null){DB::table('kiosk_service_days')->where('kiosk_id',$this->kiosk)->delete();DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->delete();DB::table('kiosks')->where('id',$this->kiosk)->delete();}
                    if($this->sessions)DB::table('sessions')->whereIn('id',array_unique($this->sessions))->where(fn($q)=>$q->whereNull('user_id')->orWhereIn('user_id',$this->users))->delete();
                    DB::table('patient_profiles')->where('id',GuardianVerificationService::CHILD_ID)->whereNull('user_id')->where('synthetic_identity','0000000000000201')->delete();
                    if($this->profiles)DB::table('patient_profiles')->whereIn('id',$this->profiles)->whereIn('user_id',$this->users)->delete();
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
        $id=session()->getId();$this->sessions[]=$id;$this->withCookie(config('session.cookie'),$id);return $id;
    }
    private function login(User $u): array
    {
        $this->browser();$staff=$u->role->value==='KADER';$path=$staff?'/login':'/warga/login';
        $this->get($path)->assertOk();$this->retain();
        $body=$staff?['email'=>$u->email]:['nik'=>$u->id===$this->guardian->id?'0000000000000001':'0000000000000002'];
        $res=$this->post($path,$body+['password'=>self::PASSWORD,'_token'=>session()->token()])->assertRedirect('/dashboard');
        $sid=$this->retain();$this->assertAuthenticatedAs($u);$cookie=null;foreach($res->baseResponse->headers->getCookies() as $c)if($c->getName()===config('session.cookie'))$cookie=$c->getValue();
        $this->assertIsString($cookie);return ['sid'=>$sid,'csrf'=>session()->token(),'cookie'=>$cookie];
    }
    private function api(array $b,string $path,array $data,bool $csrf=true): \Illuminate\Testing\TestResponse
    {
        $this->browser($b['sid']);$headers=['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','REMOTE_ADDR'=>'127.0.0.1'];if($csrf)$headers['HTTP_X_CSRF_TOKEN']=$b['csrf'];
        $res=$this->call('POST','/api/v1/identity/guardian/'.$path,[],$this->prepareCookiesForRequest(),[],$headers,json_encode((object)$data,JSON_THROW_ON_ERROR));
        if($res->baseResponse->headers->getCookies())$this->retain();
        $this->assertStringContainsString('no-store',(string)$res->headers->get('Cache-Control'));return $res;
    }
    private function reserve(array $k): array {return $this->api($k,'contexts',['kiosk_id'=>$this->kiosk,'subject_ref'=>'C01'])->assertStatus(201)->json('data');}
    private function decide(array $g,array $m,bool $yes=true): \Illuminate\Testing\TestResponse
    {return $this->api($g,'consents',['context_id'=>$m['context_id'],'handoff_token'=>$m['handoff_token'],'accepted'=>$yes,'policy_version'=>'guardian-demo-v1']);}
    private function verify(array $k,string $id): \Illuminate\Testing\TestResponse
    {return $this->api($k,'verifications',['context_id'=>$id,'fixture_id'=>'C01_GUARDIAN','relationship_confirmed'=>true,'recorded_decision'=>true]);}
    private function finish(array $g,string $id): \Illuminate\Testing\TestResponse
    {return $this->api($g,'grants',['context_id'=>$id,'confirmed'=>true]);}
    private function proof(): array
    { $k=$this->login($this->kader);$g=$this->login($this->guardian);$m=$this->reserve($k);$this->decide($g,$m)->assertStatus(201);$v=$this->verify($k,$m['context_id'])->assertStatus(201)->json('data');return [$k,$g,$m,$v]; }
    private function allowed(): bool {return (new ResourceScope())->patients($this->guardian)->whereKey(GuardianVerificationService::CHILD_ID)->exists();}
    public function test_real_guardian_grant_revoke_and_regrant(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$this->assertFalse($this->allowed());$this->assertSame(0,DB::table('patient_guardians')->count());
        $verifiedAt=\App\Services\Identity\IdentityRules::epoch(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('verified_at'));
        $this->travel(30)->seconds();
        $this->finish($g,$id)->assertStatus(201)->assertJsonPath('data.patient_id',GuardianVerificationService::CHILD_ID);
        $grant=DB::table('patient_guardians')->where('consent_id',$v['consent_id'])->sole();
        $this->assertSame((int)$this->kader->id,(int)$grant->verified_by_user_id);
        $this->assertSame($verifiedAt,\App\Services\Identity\IdentityRules::epoch($grant->verified_at));
        $this->assertSame($verifiedAt+30,\App\Services\Identity\IdentityRules::epoch($grant->created_at));
        $this->assertSame($verifiedAt+30,\App\Services\Identity\IdentityRules::epoch(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at')));
        $this->assertTrue($this->allowed());$this->assertFalse((new ResourceScope())->patients($this->other)->whereKey(GuardianVerificationService::CHILD_ID)->exists());
        $c=DB::table('consents')->where('id',$v['consent_id'])->sole();$this->assertSame((int)$this->kader->id,(int)$c->actor_user_id);$this->assertSame((int)$this->guardian->id,(int)$c->consenter_user_id);
        $this->assertNull(DB::table('patient_profiles')->where('id',GuardianVerificationService::CHILD_ID)->value('user_id'));
        $this->assertNotNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at'));
        $this->assertSame('COMPLETED',DB::table('kiosk_sessions')->where('id',$id)->value('close_reason'));
        $this->assertFalse(DB::table('cache')->where('key',GuardianReceipt::PREFIX.$id)->exists());$this->finish($g,$id)->assertStatus(409);
        $this->api($g,'consents/'.$v['consent_id'].'/revoke',['reason'=>'WITHDRAWN'])->assertOk();$this->assertFalse($this->allowed());
        $this->assertNotNull(DB::table('consents')->where('id',$v['consent_id'])->value('revoked_at'));
        $m2=$this->reserve($k);$this->decide($g,$m2)->assertStatus(201);$this->verify($k,$m2['context_id'])->assertStatus(201);$this->finish($g,$m2['context_id'])->assertStatus(201);
        $this->assertSame(2,DB::table('patient_guardians')->count());$this->assertSame(1,DB::table('patient_guardians')->whereNull('revoked_at')->count());$this->assertSame(1,DB::table('patient_profiles')->where('id',GuardianVerificationService::CHILD_ID)->count());$this->assertSame(0,DB::table('visits')->count());
    }
    public function test_wrong_account_decline_replay_and_cleanup(): void
    {
        $k=$this->login($this->kader);$g=$this->login($this->guardian);$other=$this->login($this->other);$m=$this->reserve($k);$id=$m['context_id'];
        $this->decide($other,$m)->assertForbidden();$this->verify($k,$id)->assertStatus(409);$this->decide($g,$m,false)->assertStatus(201);$this->decide($g,$m)->assertStatus(409);$this->finish($g,$id)->assertStatus(409);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);$this->api($k,'contexts/'.$id.'/cancel',['reason'=>'DECLINED'])->assertOk();$this->assertSame(0,DB::table('patient_guardians')->count());
    }
    public function test_cross_session_and_withdrawal_after_receipt_loss(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$second=$this->login($this->guardian);$this->finish($second,$id)->assertForbidden();
        DB::table('cache')->where('key',GuardianReceipt::PREFIX.$id)->delete();$this->api($second,'contexts/'.$id.'/withdraw',['reason'=>'WITHDRAWN'])->assertOk();
        $this->assertNotNull(DB::table('consents')->where('id',$v['consent_id'])->value('revoked_at'));$this->finish($g,$id)->assertStatus(409);$this->api($k,'contexts/'.$id.'/cancel',['reason'=>'ABANDONED'])->assertOk();$this->assertFalse($this->allowed());
    }
    public function test_expiry_and_independent_connection_receipt_contention(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];config(['database.connections.'.self::PEER=>config('database.connections.pgsql')]);$peer=DB::connection(self::PEER);
        $peer->beginTransaction();try{$peer->table('cache')->where('key',GuardianReceipt::PREFIX.$id)->lockForUpdate()->first();$this->finish($g,$id)->assertStatus(409);$this->assertFalse($this->allowed());}finally{$peer->rollBack();DB::purge(self::PEER);}
        // Keep the human session live while exercising the absolute proof deadline.
        $this->travel(899)->seconds();$this->finish($g,$id)->assertStatus(201);$this->assertTrue($this->allowed());
    }
    public function test_noon_boundary_and_csrf(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T11:58:00+07:00'));$k=$this->login($this->kader);$g=$this->login($this->guardian);
        $this->api($k,'contexts',['kiosk_id'=>$this->kiosk,'subject_ref'=>'C01'],false)->assertStatus(419);$m=$this->reserve($k);$this->decide($g,$m)->assertStatus(201);
        $this->travel(240)->seconds();$this->verify($k,$m['context_id'])->assertStatus(201);$this->finish($g,$m['context_id'])->assertStatus(201);
        $this->api($k,'contexts',['kiosk_id'=>$this->kiosk,'subject_ref'=>'C01'])->assertStatus(409);
    }

    /** Preserve the exact staged graph on a failure anywhere in the final transaction. */
    private function assertStaged(string $id,array $v): void
    {
        $this->assertSame(0,DB::table('patient_guardians')->count());
        $this->assertFalse(DB::table('patient_profiles')->where('id',GuardianVerificationService::CHILD_ID)->exists());
        $this->assertNull(DB::table('consents')->where('id',$v['consent_id'])->value('patient_profile_id'));
        $this->assertNull(DB::table('consents')->where('id',$v['consent_id'])->value('revoked_at'));
        $this->assertNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('patient_profile_id'));
        $this->assertNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at'));
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$id)->value('patient_profile_id'));
        $this->assertNull(DB::table('kiosk_sessions')->where('id',$id)->value('closed_at'));
        $this->assertTrue(DB::table('cache')->where('key',GuardianReceipt::PREFIX.$id)->exists());
        $this->assertFalse(DB::table('audit_logs')->where('correlation_id',$id)->where('action','GUARDIAN_GRANTED')->exists());
        $this->assertFalse($this->allowed());
    }
    public function test_grant_rollback_after_consumption_and_after_audit_insert(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$phase=null;$hits=0;
        // QueryExecuted fires after the real write, before the transaction commits. No schema/trigger changes.
        DB::listen(function($event)use(&$phase,&$hits){
            $sql=strtolower($event->sql);
            if(($phase==='consume'&&str_starts_with($sql,'update "identity_verifications"')&&str_contains($sql,'"consumed_at"'))
                ||($phase==='audit'&&str_starts_with($sql,'insert into "audit_logs"')&&in_array('GUARDIAN_GRANTED',$event->bindings,true))){
                ++$hits;throw new \RuntimeException('SYNTHETIC_GUARDIAN_ROLLBACK');
            }
        });
        foreach(['consume','audit'] as $i=>$point){$phase=$point;try{$this->finish($g,$id)->assertStatus(500)->assertJsonMissingPath('exception');}finally{$phase=null;}
            $this->assertSame($i+1,$hits);$this->assertStaged($id,$v);}
        $this->finish($g,$id)->assertStatus(201);$this->assertTrue($this->allowed());
    }
    public function test_revoke_rollback_and_actual_kader_correction_authority(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$this->finish($g,$id)->assertStatus(201);$consent=$v['consent_id'];$path='consents/'.$consent.'/revoke';
        $other=$this->login($this->other);$this->api($other,$path,['reason'=>'WITHDRAWN'])->assertForbidden();
        $this->assertInstanceOf(User::class,$this->otherKader);
        $kb=$this->login($this->otherKader);$this->api($kb,$path,['reason'=>'RELATIONSHIP_INVALID'])->assertForbidden();
        $this->api($k,$path,['reason'=>'WITHDRAWN'])->assertStatus(422);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->api($k,$path,['reason'=>'RELATIONSHIP_INVALID'])->assertForbidden();
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);
        $armed=true;$hits=0;DB::listen(function($event)use(&$armed,&$hits){if($armed&&str_starts_with(strtolower($event->sql),'insert into "audit_logs"')&&in_array('GUARDIAN_REVOKED',$event->bindings,true)){++$hits;throw new \RuntimeException('SYNTHETIC_REVOKE_ROLLBACK');}});
        try{$this->api($g,$path,['reason'=>'WITHDRAWN'])->assertStatus(500);}finally{$armed=false;}
        $this->assertSame(1,$hits);$this->assertTrue($this->allowed());
        $this->assertNull(DB::table('consents')->where('id',$consent)->value('revoked_at'));
        $this->assertNull(DB::table('patient_guardians')->where('consent_id',$consent)->value('revoked_at'));
        $this->assertFalse(DB::table('audit_logs')->where('correlation_id',$id)->where('action','GUARDIAN_REVOKED')->exists());
        $this->api($k,$path,['reason'=>'RELATIONSHIP_INVALID'])->assertOk();$this->assertFalse($this->allowed());
        $grant=DB::table('patient_guardians')->where('consent_id',$consent)->sole();
        $this->assertSame('RELATIONSHIP_INVALID',$grant->revocation_reason);
        $this->assertSame($grant->revoked_at,DB::table('consents')->where('id',$consent)->value('revoked_at'));
        $this->assertSame((int)$this->kader->id,(int)DB::table('audit_logs')->where('correlation_id',$id)->where('action','GUARDIAN_REVOKED')->value('actor_user_id'));
    }
    public function test_canonical_child_collision_does_not_adopt_or_overwrite(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$pid=GuardianVerificationService::CHILD_ID;
        DB::table('patient_profiles')->insert(['id'=>$pid,'user_id'=>null,'name'=>'Synthetic collision','birth_date'=>'2019-05-01','sex'=>'F','synthetic_identity'=>'0000000000000201']);
        $this->finish($g,$id)->assertStatus(409);
        $this->assertSame('Synthetic collision',DB::table('patient_profiles')->where('id',$pid)->value('name'));
        $this->assertSame(0,DB::table('patient_guardians')->count());$this->assertNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at'));
        $this->assertFalse($this->allowed());
        // Correct only this explicitly created test fixture, then test exact profile reuse.
        DB::table('patient_profiles')->where('id',$pid)->where('name','Synthetic collision')->update(['name'=>'Demo Child C01']);
        $this->finish($g,$id)->assertStatus(201);$this->assertSame(1,DB::table('patient_profiles')->where('id',$pid)->count());
    }
    public function test_handoff_boundary_tamper_and_confirmation_gates(): void
    {
        $k=$this->login($this->kader);$g=$this->login($this->guardian);$m=$this->reserve($k);$id=$m['context_id'];
        $bad=$m;$bad['handoff_token']='AAAA';$this->decide($g,$bad)->assertForbidden();
        $this->travel(299)->seconds();$this->decide($g,$m)->assertStatus(201);
        $this->api($k,'verifications',['context_id'=>$id,'fixture_id'=>'P01_OK','relationship_confirmed'=>true,'recorded_decision'=>true])->assertStatus(422);
        $this->api($k,'verifications',['context_id'=>$id,'fixture_id'=>'C01_GUARDIAN','relationship_confirmed'=>false,'recorded_decision'=>true])->assertStatus(422);
        $this->api($k,'verifications',['context_id'=>$id,'fixture_id'=>'C01_GUARDIAN','relationship_confirmed'=>true,'recorded_decision'=>false])->assertStatus(422);
        $this->assertSame(0,DB::table('identity_verifications')->count());
        $this->api($k,'contexts/'.$id.'/cancel',['reason'=>'ABANDONED'])->assertOk();
        $m=$this->reserve($k);$this->travel(300)->seconds();$this->decide($g,$m)->assertStatus(409);
        $this->api($k,'contexts/'.$m['context_id'].'/cancel',['reason'=>'LOST_HANDOFF'])->assertOk();
    }
    public function test_proof_deadline_exclusive_with_live_session(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];$this->travel(899)->seconds();
        // A valid authenticated request refreshes human inactivity, not the absolute receipt deadline.
        $this->api($g,'grants',['context_id'=>$id,'confirmed'=>false])->assertStatus(422);
        $this->travel(1)->seconds();$this->finish($g,$id)->assertStatus(409);$this->assertStaged($id,$v);
        $k=$this->login($this->kader);$this->api($k,'contexts/'.$id.'/cancel',['reason'=>'ABANDONED'])->assertOk();
        $this->assertSame('EXPIRED',DB::table('identity_verifications')->where('id',$v['verification_id'])->value('status'));
    }
    public function test_assignment_and_calendar_rechecks_before_completion(): void
    {
        $k=$this->login($this->kader);$g=$this->login($this->guardian);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);
        $this->api($k,'contexts',['kiosk_id'=>$this->kiosk,'subject_ref'=>'C01'])->assertForbidden();
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);
        $m=$this->reserve($k);$id=$m['context_id'];$this->decide($g,$m)->assertStatus(201);$v=$this->verify($k,$id)->assertStatus(201)->json('data');
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>false]);$this->finish($g,$id)->assertForbidden();$this->assertStaged($id,$v);
        DB::table('kader_assignments')->where('kiosk_id',$this->kiosk)->update(['is_active'=>true]);
        DB::table('kiosk_service_days')->where('kiosk_id',$this->kiosk)->update(['screening_enabled'=>false,'closure_reason'=>'Synthetic test closure']);
        $this->finish($g,$id)->assertStatus(409);$this->assertStaged($id,$v);
        DB::table('kiosk_service_days')->where('kiosk_id',$this->kiosk)->update(['screening_enabled'=>true,'closure_reason'=>null]);
        $this->finish($g,$id)->assertStatus(201);
    }
    public function test_independent_http_workers_race_cancel_against_complete(): void
    {
        [$k,$g,$m,$v]=$this->proof();$id=$m['context_id'];
        // Two real kernels and two durable browser sessions. The barrier contains no credentials.
        $dir=sys_get_temp_dir().'/sehati-guardian-race-'.bin2hex(random_bytes(16));
        if(!mkdir($dir,0700))throw new \RuntimeException('Cannot create race barrier.');
        $worker=<<<'WORKER'
if(PHP_SAPI!=='cli'||getenv('APP_ENV')!=='testing')exit(1);
try{
    $in=json_decode(stream_get_contents(STDIN,32768),true,16,JSON_THROW_ON_ERROR);
    require 'vendor/autoload.php';$app=require 'bootstrap/app.php';$kernel=$app->make(\Illuminate\Contracts\Http\Kernel::class);$kernel->bootstrap();
    \Database\Seeders\SeedSafety::testing();
    \Illuminate\Support\Carbon::setTestNow(\Illuminate\Support\Carbon::createFromTimestampUTC($in['at']));
    config(['session.driver'=>'database','session.connection'=>null,'session.table'=>'sessions','session.lottery'=>[0,100],
        'cache.default'=>'database','cache.limiter'=>'array','cache.stores.database.connection'=>'pgsql','cache.stores.database.table'=>'cache']);
    $app->bind(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,fn($a)=>new class($a,$a['encrypter']) extends \Illuminate\Foundation\Http\Middleware\PreventRequestForgery {protected function runningUnitTests(){return false;}});
    $app['session']->forgetDrivers();$app->forgetInstance('session.store');\Illuminate\Support\Facades\Auth::forgetGuards();$app->forgetInstance('auth.driver');
    if(!in_array($in['op'],['complete','cancel'],true)||!\Illuminate\Support\Str::isUuid($in['context'])||!in_array($in['slot'],[0,1],true)||!is_dir($in['dir'])||is_link($in['dir'])||realpath(dirname($in['dir']))!==realpath(sys_get_temp_dir())||!preg_match('/^sehati-guardian-race-[a-f0-9]{32}$/D',basename($in['dir'])))exit(1);
    $path=$in['op']==='complete'?'grants':'contexts/'.$in['context'].'/cancel';
    $data=$in['op']==='complete'?['context_id'=>$in['context'],'confirmed'=>true]:['reason'=>'ABANDONED'];
    $request=\Illuminate\Http\Request::create('/api/v1/identity/guardian/'.$path,'POST',[],[config('session.cookie')=>$in['cookie']],[],['CONTENT_TYPE'=>'application/json','HTTP_ACCEPT'=>'application/json','HTTP_X_CSRF_TOKEN'=>$in['csrf'],'REMOTE_ADDR'=>'127.0.0.'.($in['slot']+1)],json_encode($data,JSON_THROW_ON_ERROR));
    if(file_put_contents($in['dir'].'/ready-'.$in['slot'],'1',LOCK_EX)!==1)exit(1);
    $deadline=hrtime(true)+15_000_000_000;
    while(true){clearstatcache(true,$in['dir'].'/go');if(is_file($in['dir'].'/go'))break;if(hrtime(true)>$deadline)exit(1);usleep(10000);}
    $response=$kernel->handle($request);$kernel->terminate($request,$response);
    echo json_encode(['status'=>$response->getStatusCode(),'sid'=>$request->hasSession()?$request->session()->getId():null],JSON_THROW_ON_ERROR);
}catch(\Throwable){fwrite(STDERR,"GUARDIAN WORKER FAILED\n");exit(1);}
WORKER;
        $workers=[];$results=[];
        try{
            foreach([[$g,'complete'],[$k,'cancel']] as $slot=>[$browser,$op]){
                $pipes=[];$proc=proc_open([PHP_BINARY,'-r',$worker],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,base_path());
                if(!is_resource($proc))throw new \RuntimeException('Independent worker failed to start.');
                $workers[$slot]=['proc'=>$proc,'pipes'=>$pipes,'out'=>'','exit'=>null];
                fwrite($pipes[0],json_encode(['op'=>$op,'context'=>$id,'at'=>now()->timestamp,'cookie'=>$browser['cookie'],'csrf'=>$browser['csrf'],'dir'=>$dir,'slot'=>$slot],JSON_THROW_ON_ERROR));fclose($pipes[0]);unset($workers[$slot]['pipes'][0]);
                stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);
            }
            $deadline=hrtime(true)+15_000_000_000;
            while(true){clearstatcache();if(is_file($dir.'/ready-0')&&is_file($dir.'/ready-1'))break;if(hrtime(true)>$deadline)throw new \RuntimeException('Race barrier not reached.');foreach($workers as $w)if(!proc_get_status($w['proc'])['running'])throw new \RuntimeException('Worker exited before barrier.');usleep(10000);}
            touch($dir.'/go');$deadline=hrtime(true)+20_000_000_000;
            do{
                $done=true;
                foreach($workers as &$w){if($w['exit']!==null)continue;$w['out'].=stream_get_contents($w['pipes'][1]);stream_get_contents($w['pipes'][2]);$status=proc_get_status($w['proc']);if($status['running']){$done=false;continue;}$w['exit']=$status['exitcode'];$w['out'].=stream_get_contents($w['pipes'][1]);}unset($w);
                if(!$done&&hrtime(true)>$deadline)throw new \RuntimeException('Independent worker deadline exceeded.');if(!$done)usleep(10000);
            }while(!$done);
            foreach($workers as $slot=>$w){$this->assertSame(0,$w['exit'],'Independent HTTP worker failed');$result=json_decode($w['out'],true,8,JSON_THROW_ON_ERROR);if(is_string($result['sid']??null))$this->sessions[]=$result['sid'];$results[$slot]=$result['status']??null;}
            $this->assertTrue($results===[201,409]||$results===[409,200],'Only one terminal action may succeed.');
            $this->assertFalse(DB::table('cache')->where('key',GuardianReceipt::PREFIX.$id)->exists());
            $this->assertSame(0,DB::table('visits')->count());
            if($results[0]===201){$this->assertTrue($this->allowed());$this->assertSame(1,DB::table('patient_guardians')->count());$this->assertNotNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at'));$this->assertSame('COMPLETED',DB::table('kiosk_sessions')->where('id',$id)->value('close_reason'));}
            else{$this->assertFalse($this->allowed());$this->assertSame(0,DB::table('patient_guardians')->count());$this->assertNull(DB::table('identity_verifications')->where('id',$v['verification_id'])->value('consumed_at'));$this->assertNotNull(DB::table('consents')->where('id',$v['consent_id'])->value('revoked_at'));$this->assertSame('CANCELLED',DB::table('kiosk_sessions')->where('id',$id)->value('close_reason'));}
        }finally{
            foreach($workers as $w){if(proc_get_status($w['proc'])['running'])proc_terminate($w['proc']);foreach($w['pipes'] as $pipe)if(is_resource($pipe))fclose($pipe);proc_close($w['proc']);}
            foreach(['ready-0','ready-1','go'] as $file)if(is_file($dir.'/'.$file))unlink($dir.'/'.$file);rmdir($dir);
        }
    }
}
