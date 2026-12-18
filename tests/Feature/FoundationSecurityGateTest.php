<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Middleware\{AuthenticateTechnicalDevice, AuthorizeResource, AuthorizeTechnicalRequest, EnforceHumanSession};
use App\Models\User;
use App\Services\Auth\DeviceTokenService as Tokens;
use Database\Factories\{ConsentFactory, DeviceFactory, DoctorProfileFactory, KaderAssignmentFactory, KioskFactory, KioskSessionFactory, PatientGuardianFactory, PatientProfileFactory, VisitFactory};
use Database\Seeders\SeedSafety;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\{Auth, DB, Route};
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Final integration tests: never exercise development or preview data. */
final class FoundationSecurityGateTest extends TestCase
{
    private bool $started = false;
    private const PASSWORD = 'SyntheticGateTestPassword123';
    private const UUID = '550e8400-e29b-41d4-a716-446655440000';
    private const MEASURE = '/api/v1/iot/measurements';
    private const SYNC = '/api/v1/sync/events';

    protected function setUp(): void
    {
        parent::setUp(); SeedSafety::testing();
        foreach (['users','patient_profiles','visits','kiosks','kiosk_sessions','devices','personal_access_tokens','sessions','measurements','synchronization_records'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), 'Nonempty isolated table: '.$table);
        }
        DB::beginTransaction(); $this->started = true;
        $this->withoutVite(); $this->withCredentials();
    }
    protected function tearDown(): void
    {
        try { $this->travelBack(); if ($this->started) DB::rollBack(); }
        finally { parent::tearDown(); }
    }
    private function inventory(): array
    { return json_decode(file_get_contents(database_path('fixtures/foundation_route_security.json')), true, 512, JSON_THROW_ON_ERROR); }
    private function apiRows(): array
    { return array_values(array_filter($this->inventory(), fn($r)=>str_starts_with($r['uri'],'api/v1/') && $r['group']==='web' && $r['auth']===true)); }
    private function path(array $r): string
    { return '/'.str_replace(['{patient}','{visit}','{appointment}','{kiosk}','{context}','{consent}'],[self::UUID,self::UUID,self::UUID,'1',self::UUID,self::UUID],$r['uri']); }
    private function account(string $role = 'WARGA'): User
    { return User::factory()->create(['role'=>$role,'password'=>self::PASSWORD]); }
    private function login(User $user): void
    {
        $this->post(PortalLoginFixture::path($user),PortalLoginFixture::payload($user,self::PASSWORD))->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user); $this->retainCookie();
    }
    private function retainCookie(): void { $this->withCookie(config('session.cookie'),session()->getId()); }
    private function reloadWebGuard(): void
    { Auth::forgetGuards(); $this->app->forgetInstance('auth.driver'); }
    private function privateResponse(TestResponse $r): void
    { $this->assertStringContainsString('no-store',(string)$r->headers->get('Cache-Control')); }
    private function jsonError(TestResponse $r, int $status): void
    {
        $r->assertStatus($status)->assertJsonStructure(['message']);
        $this->assertStringContainsString('application/json',(string)$r->headers->get('Content-Type'));
        $this->privateResponse($r);
        foreach (['exception','file','line','trace'] as $key) $r->assertJsonMissingPath($key);
    }
    private function placeholder(TestResponse $r): void
    { $r->assertStatus(501)->assertJsonPath('implemented',false)->assertJsonPath('simulated',true); $this->privateResponse($r); }
    private function graph(User $w, ?User $doctor=null, ?User $kader=null): array
    {
        $p=PatientProfileFactory::new()->loginEligible($w,PortalLoginFixture::idFor($w))->create();
        $k=KioskFactory::new()->create(['status'=>'ACTIVE']);
        $start=now()->subMinutes(5)->toIso8601String();
        $v=VisitFactory::new()->create(['patient_profile_id'=>$p->id,'kiosk_id'=>$k->id,'doctor_user_id'=>$doctor?->id,'status'=>'IN_PROGRESS','started_at'=>$start]);
        $s=KioskSessionFactory::new()->create(['kiosk_id'=>$k->id,'opened_by_user_id'=>($kader??$w)->id,'patient_profile_id'=>$p->id,'visit_id'=>$v->id,'opened_at'=>$start]);
        return [$p,$k,$v,$s];
    }

    public function test_exact_application_route_inventory_and_middleware_boundaries(): void
    {
        $router=app('router'); $expected=$this->inventory(); $this->assertCount(111,$expected);
        $routes=Route::getRoutes()->getRoutes();
        $seen=[];
        foreach ($expected as $e) {
            $matched=array_values(array_filter($routes,fn($r)=>$r->uri()===$e['uri'] && ($e['method']==='ANY'||in_array($e['method'],$r->methods(),true))));
            $this->assertCount(1,$matched,$e['method'].' '.$e['uri']);
            $r=$matched[0]; $seen[spl_object_id($r)]=true;
            $this->assertSame($e['name'],$r->getName(),$e['uri']);
            if ($e['method']==='ANY') {
                $methods=$r->methods(); sort($methods);
                // Laravel 13 includes QUERY in Route::any()/redirect; retain exact method coverage.
                $this->assertSame(['DELETE','GET','HEAD','OPTIONS','PATCH','POST','PUT','QUERY'],$methods);
            } else {
                $methods=$r->methods(); sort($methods);
                $this->assertSame($e['method']==='GET'?['GET','HEAD']:[$e['method']],$methods);
            }
            $raw=$r->gatherMiddleware(); $resolved=$router->gatherRouteMiddleware($r);
            $this->assertContains($e['group'],$raw);
            $this->assertSame($e['auth'],in_array('auth',$raw,true));
            $this->assertSame($e['guest'],in_array('guest',$raw,true));
            $this->assertSame($e['history'],in_array('history.reauth',$raw,true));
            if (in_array($e['name'],['login.store','warga.login.store'],true)) {
                $this->assertTrue($e['throttle']);
                $this->assertContains('throttle:human-login',$raw);
                $this->assertNotContains('throttle:5,1',$raw);
            } else {
                $this->assertSame($e['throttle'],in_array('throttle:5,1',$raw,true));
                $this->assertNotContains('throttle:human-login',$raw);
            }
            $roles=array_values(array_filter($raw,fn($m)=>is_string($m)&&str_starts_with($m,'role:')));
            $this->assertSame($e['role']===null?[]:['role:'.$e['role']],$roles);
            $resource=array_values(array_filter($raw,fn($m)=>is_string($m)&&str_starts_with($m,AuthorizeResource::class.':')));
            $this->assertSame($e['resource']===null?[]:[AuthorizeResource::class.':'.$e['resource']],$resource);
            foreach ([StartSession::class,PreventRequestForgery::class,EnforceHumanSession::class] as $m) {
                $this->assertSame($e['group']==='web',in_array($m,$resolved,true),$e['uri'].' '.$m);
            }
            $technical=array_values(array_filter($raw,fn($m)=>is_string($m)&&str_starts_with($m,AuthenticateTechnicalDevice::class.':')));
            $this->assertSame($e['technical']===null?[]:[AuthenticateTechnicalDevice::class.':'.$e['technical']],$technical);
            $guard=array_values(array_filter($raw,fn($m)=>is_string($m)&&str_starts_with($m,AuthorizeTechnicalRequest::class.':')));
            $this->assertSame($e['technical']===null?[]:[AuthorizeTechnicalRequest::class.':'.($e['technical']===Tokens::MEASURE?'measurement':'sync')],$guard);
        }
        $this->assertCount(111,$seen);
        $restricted=array_values(array_filter($expected,fn($e)=>($e['restricted_guest']??false)===true));
        $this->assertCount(6,$restricted);
        foreach($restricted as $e){$this->assertFalse($e['auth']);$this->assertNull($e['role']);$this->assertSame('POST',$e['method']);}
        // Only known framework-managed endpoints can remain outside the application inventory.
        foreach ($routes as $r) if (!isset($seen[spl_object_id($r)])) {
            $this->assertContains($r->uri(),['up','sanctum/csrf-cookie','storage/{path}'],'Unexpected route: '.$r->uri());
        }
        $this->assertInstanceOf(\App\Http\Middleware\IdentitySerializedStartSession::class,app(StartSession::class));
        \Tests\Support\IdentityCandidateRoutes::register();
        $this->assertSame([],config('sanctum.guard'));
        $this->assertFalse(config('app.debug'));
    }
    public function test_all_thirty_four_human_json_endpoints_reject_guest_without_accept_header(): void
    {
        $rows=$this->apiRows(); $this->assertCount(53,$rows);
        $this->assertCount(13,array_filter($rows,fn($r)=>$r['method']==='GET'));
        $this->assertCount(2,array_filter($this->inventory(),fn($r)=>$r['technical']!==null && $r['method']==='POST'));
        foreach ($rows as $r) $this->jsonError($this->call($r['method'],$this->path($r)),401);
        $this->get('/login')->assertOk(); $this->get('/warga/home')->assertOk();
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('scope','bootstrap-only');
    }
    private function roleMatrix(string $role): void
    {
        $this->login($this->account($role));
        foreach ($this->inventory() as $r) {
            if ($r['role']===null) continue;
            $allowed=in_array($role,explode(',',$r['role']),true);
            if (!$allowed) {
                $res=$this->call($r['method'],$this->path($r));
                if (str_starts_with($r['uri'],'api/v1/')) $this->jsonError($res,403);
                else { $res->assertForbidden(); $this->privateResponse($res); }
            } elseif (!str_starts_with($r['uri'],'api/v1/')) {
                if ($r['method']!=='GET') continue; // history confirmation exercised separately.
                $res=$this->get($this->path($r));
                if ($r['history']) $res->assertRedirect('/warga/history/verify'); else $res->assertOk();
                $this->privateResponse($res);
            } elseif ($r['resource']===null) {
                if ($r['name']==='api.v1.appointments.transition') {
                    $this->jsonError($this->post($this->path($r),[]),415);
                } elseif ($r['uri']==='api/v1/slots') {
                    $this->jsonError($this->get($this->path($r)),422);
                } elseif (in_array($r['uri'],['api/v1/doctor/appointments','api/v1/doctor/queue'],true)) {
                    $this->jsonError($this->get($this->path($r)),403);
                } elseif ($r['name']==='api.v1.patients.health-profile.show') {
                    $res=$this->get($this->path($r));
                    $this->jsonError($res,403);
                    $res->assertJsonPath('code','REAUTH_REQUIRED');
                } elseif (str_starts_with((string)$r['name'],'api.v1.f31.')) {
                    $this->jsonError($this->call($r['method'],$this->path($r)),$r['history']?403:401);
                } elseif ($r['name']==='api.v1.screening.symptoms.validate') {
                    // Array sessions cannot authorize sensitive F2.3 operations.
                    $this->jsonError($this->post($this->path($r)),401);
                } elseif (str_starts_with($r['uri'],'api/v1/identity/')||str_starts_with($r['uri'],'api/v1/enrollment/')) {
                    // No JSON media type: strict validation before any business operation.
                    $this->jsonError($this->call($r['method'],$this->path($r)),415);
                } else $this->placeholder($this->call($r['method'],$this->path($r)));
            }
        }
    }
    public function test_warga_route_role_matrix(): void { $this->roleMatrix('WARGA'); }
    public function test_kader_route_role_matrix(): void { $this->roleMatrix('KADER'); }
    public function test_dokter_route_role_matrix(): void { $this->roleMatrix('DOKTER'); }
    public function test_real_csrf_on_all_twenty_three_human_api_post_routes(): void
    {
        $this->app->bind(PreventRequestForgery::class,fn($app)=>new class($app,$app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests() { return false; }
        });
        $w=$this->account(); $this->get('/login')->assertOk(); $this->retainCookie();
        $this->post('/warga/login',PortalLoginFixture::payload($w,self::PASSWORD)+['_token'=>session()->token()])->assertRedirect('/dashboard');
        $this->retainCookie();
        $posts=array_values(array_filter($this->apiRows(),fn($r)=>$r['method']==='POST')); $this->assertCount(40,$posts);
        foreach ($posts as $r) $this->jsonError($this->post($this->path($r),[]),419);
        foreach ($this->inventory() as $r) if(($r['restricted_guest']??false)===true)$this->jsonError($this->post($this->path($r),[]),419);
        $this->jsonError($this->post('/api/v1/patients',[],['X-CSRF-TOKEN'=>'incorrect']),419);
        $this->placeholder($this->post('/api/v1/patients',[],['X-CSRF-TOKEN'=>session()->token()]));
        $this->assertAuthenticatedAs($w);
        $this->assertSame(1,DB::table('patient_profiles')->count()); // Only the explicit login profile; no API-created profile.
        $this->assertSame($w->id,DB::table('patient_profiles')->sole()->user_id);
    }
    public function test_session_expiry_precedes_valid_resource_access(): void
    {
        $this->travelTo(now()->startOfSecond()); $w=$this->account(); [,,$v]=$this->graph($w);
        $this->login($w); $url='/api/v1/visits/'.$v->id.'/ews';
        $this->jsonError($this->get($url),401);
        $this->travel(900)->seconds();
        $this->jsonError($this->get($url),401);
        $this->assertGuest();
        $this->jsonError($this->get($url),401);
    }
    public function test_guardian_http_access_is_revoked_by_consent_with_same_session(): void
    {
        $w=$this->account(); $kader=$this->account('KADER'); $k=KioskFactory::new()->create(['status'=>'ACTIVE']);
        $child=PatientProfileFactory::new()->child()->create();
        $v=VisitFactory::new()->create(['patient_profile_id'=>$child->id,'kiosk_id'=>$k->id]);
        $t=now()->subMinutes(2)->toIso8601String();
        $s=KioskSessionFactory::new()->create(['kiosk_id'=>$k->id,'opened_by_user_id'=>$kader->id,'patient_profile_id'=>$child->id,'visit_id'=>null,'opened_at'=>$t,'closed_at'=>$t,'closed_by_user_id'=>$kader->id,'close_reason'=>'COMPLETED']);
        $c=ConsentFactory::new()->create(['kiosk_session_id'=>$s->id,'actor_user_id'=>$kader->id,'consenter_user_id'=>$w->id,'patient_profile_id'=>$child->id,'purpose'=>'GUARDIAN','consenter_capacity'=>'GUARDIAN','decided_at'=>$t]);
        PatientGuardianFactory::new()->create(['patient_profile_id'=>$child->id,'guardian_user_id'=>$w->id,'verified_by_user_id'=>$kader->id,'consent_id'=>$c->id,'verified_at'=>$t]);
        $this->login($w); $url='/api/v1/visits/'.$v->id.'/ews'; $this->jsonError($this->get($url),401);
        $c->forceFill(['revoked_at'=>now()->toIso8601String()])->save();
        $this->jsonError($this->get($url),403); $this->assertAuthenticatedAs($w);
    }
    public function test_doctor_assignment_and_role_revocation_on_existing_http_session(): void
    {
        $d=$this->account('DOKTER'); $other=$this->account('DOKTER'); $w=$this->account();
        foreach ([$d,$other] as $doctor) DoctorProfileFactory::new()->create(['user_id'=>$doctor->id]);
        [,,$v]=$this->graph($w,$d); $this->login($d);
        $url='/api/v1/doctor/visits/'.$v->id.'/reviews'; $this->jsonError($this->post($url,[]),415);
        $v->forceFill(['doctor_user_id'=>$other->id])->save(); $this->jsonError($this->post($url,[]),403);
        // Persist a role change and force the next request to reload the account from DB.
        DB::table('users')->where('id',$d->id)->update(['role'=>'WARGA']); $this->reloadWebGuard();
        $this->jsonError($this->get('/api/v1/slots'),401); $this->assertGuest();
        $this->assertSame(0,DB::table('doctor_reviews')->count());
    }
    public function test_mixed_human_session_and_device_bearer_remain_independent(): void
    {
        $w=$this->account(); $other=$this->account(); [, $k,$v]=$this->graph($w);
        $sensor=DeviceFactory::new()->create(['kiosk_id'=>$k->id,'device_type'=>'PULSE_OXIMETER','status'=>'READY','is_authorized'=>true]);
        $token=app(Tokens::class)->issue($sensor->id,[Tokens::MEASURE]);
        $header=['Authorization'=>'Bearer '.$token->plainTextToken];
        $body=['acquisition_id'=>(string)Str::uuid(),'event_id'=>(string)Str::uuid(),'visit_id'=>$v->id,'device_id'=>$sensor->id,'parameter'=>'spo2','value'=>98,'unit'=>'%','quality'=>'VALID','measured_at'=>now()->subSecond()->toIso8601String()];
        $this->login($other);
        $this->jsonError($this->postJson(self::MEASURE,$body,$header),403);
        $this->jsonError($this->getJson('/api/v1/visits/'.$v->id.'/ews',$header),403);
        $this->assertAuthenticatedAs($other);
        $this->post('/logout')->assertRedirect('/warga/login'); $this->retainCookie(); $this->assertGuest();
        $this->jsonError($this->getJson('/api/v1/visits/'.$v->id.'/ews',$header),401);
        $this->jsonError($this->postJson(self::MEASURE,$body,$header),403);
        $this->assertSame(0,DB::table('measurements')->count());
        $this->assertSame(0,DB::table('synchronization_records')->count());
    }
    public function test_idor_errors_are_equivalent_and_missing_http_actions_are_scoped(): void
    {
        $w=$this->account(); $other=$this->account(); [,,$v]=$this->graph($w); [,,$foreign]=$this->graph($other);
        $this->login($w);
        foreach ([$v,$foreign] as $target) $this->jsonError($this->post('/api/v1/visits/'.$target->id.'/symptoms',[]),401);
        foreach (['assistance'] as $action) {
            $this->jsonError($this->post('/api/v1/visits/'.$v->id.'/'.$action,[]),415);
            $this->jsonError($this->post('/api/v1/visits/'.$foreign->id.'/'.$action,[]),403);
        }
        $foreignResponse=$this->get('/api/v1/visits/'.$foreign->id.'/ews');
        $missingResponse=$this->get('/api/v1/visits/'.Str::uuid().'/ews');
        $this->jsonError($foreignResponse,403); $this->jsonError($missingResponse,403);
        $this->assertSame($foreignResponse->json(),$missingResponse->json());
        $this->assertFalse(str_contains($foreignResponse->getContent(),$foreign->id));
        $this->jsonError($this->get('/api/v1/visits/'.rawurlencode("' OR 1=1--").'/ews'),404);
        $this->assertSame(0,DB::table('visit_symptoms')->count());
        $this->assertSame(0,DB::table('assistance_requests')->count());
    }
    public function test_kader_http_access_is_revoked_when_assignment_becomes_inactive(): void
    {
        $kader=$this->account('KADER'); $w=$this->account(); [, $k,$v]=$this->graph($w,null,$kader);
        $assignment=KaderAssignmentFactory::new()->create(['user_id'=>$kader->id,'kiosk_id'=>$k->id]);
        $this->login($kader);
        $urls=['/api/v1/visits/'.$v->id.'/manual-measurements','/api/v1/visits/'.$v->id.'/symptoms','/api/v1/visits/'.$v->id.'/assistance'];
        foreach ($urls as $url) {
            if (str_ends_with($url,'/symptoms')) $this->jsonError($this->post($url,[]),403);
            else $this->jsonError($this->post($url,[]),415);
        }
        $this->jsonError($this->get('/api/v1/kiosks/'.$k->id.'/assistance'),401);
        $assignment->forceFill(['is_active'=>false])->save();
        foreach ($urls as $url) $this->jsonError($this->post($url,[]),403);
        $this->jsonError($this->get('/api/v1/kiosks/'.$k->id.'/assistance'),403);
        $this->assertAuthenticatedAs($kader);
        $this->assertSame(0,DB::table('measurements')->count());
    }
    public function test_malformed_technical_envelopes_and_generic_errors_do_not_disclose_secrets(): void
    {
        $w=$this->account(); [, $k,$v]=$this->graph($w);
        $gateway=DeviceFactory::new()->create(['kiosk_id'=>$k->id,'device_type'=>'GATEWAY','status'=>'READY','is_authorized'=>true]);
        $token=app(Tokens::class)->issue($gateway->id,[Tokens::SYNC]);
        $header=['HTTP_AUTHORIZATION'=>'Bearer '.$token->plainTextToken,'CONTENT_TYPE'=>'application/json'];
        foreach (['{broken','[]',str_repeat(' ',65537)] as $body) {
            $r=$this->call('POST',self::SYNC,[],[],[],$header,$body); $this->jsonError($r,422);
            $this->assertFalse(str_contains($r->getContent(),$token->plainTextToken),'Synthetic bearer leaked into response.');
        }
        // Test-only route; no actual application route added. APP_DEBUG=false is enforced by SeedSafety.
        $canary='SYNTHETIC_EXCEPTION_CANARY_81';
        // A generic RuntimeException should produce a generic server error with debug off.
        Route::get('api/v1/__test_runtime_error',function() use($canary){ throw new \RuntimeException($canary); });
        Route::get('api/v1/__test_http_error',function() use($canary){ abort(500,$canary); });
        foreach (['/api/v1/__test_runtime_error','/api/v1/__test_http_error'] as $url) {
            $r=$this->get($url); $this->jsonError($r,500);
            $r->assertExactJson(['message'=>'Terjadi kesalahan pada server.']);
            $this->assertFalse(str_contains($r->getContent(),$canary));
        }
        $this->assertSame(0,DB::table('synchronization_records')->count());
    }
}
