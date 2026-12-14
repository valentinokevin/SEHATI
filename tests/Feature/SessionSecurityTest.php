<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Database\Seeders\ScenarioFixtureSeeder;
use Database\Seeders\SeedSafety;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class SessionSecurityTest extends TestCase
{
    private bool $started = false;
    private const PASSWORD = 'SyntheticSessionTestPassword123';
    private const KIOSK_CONTEXT = 'sehati.test.kiosk_context';

    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        foreach (['users', 'sessions', 'personal_access_tokens', 'kiosk_sessions', 'visits'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), 'Nonempty isolated table: '.$table);
        }
        DB::beginTransaction();
        $this->started = true;
        $this->withoutVite();
        $this->withCredentials(); // Send the current cookie jar on JSON requests too.
    }

    protected function tearDown(): void
    {
        try {
            $this->travelBack();
            if ($this->started) DB::rollBack();
        } finally { parent::tearDown(); }
    }

    private function account(string $role = 'WARGA'): User
    {
        return User::factory()->create(['role' => $role, 'password' => self::PASSWORD]);
    }

    private function login(User $user, array $extra = []): void
    {
        $this->post(PortalLoginFixture::path($user), PortalLoginFixture::payload($user,self::PASSWORD) + $extra)
            ->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->retainCookie();
    }

    private function retainCookie(): void
    {
        $this->withCookie(config('session.cookie'), session()->getId());
    }

    /** Persist test-only session mutations, then reload from the actual handler.
     * withSession() alone only changes the in-memory store; StartSession can reload
     * the previous persisted value on the next HTTP request.
     */
    private function persistSession(array $values = [], array $forget = []): void
    {
        $this->withSession($values);
        $store = session()->driver();
        $store->forget($forget);
        $id = $store->getId();
        $store->save();
        $store->flush(); // In-memory attributes only; does not destroy persisted session.
        $store->start();
        $this->assertSame($id, $store->getId());
        foreach ($values as $key => $value) $this->assertSame($value, $store->get($key));
        foreach ($forget as $key) $this->assertTrue($store->missing($key));
        $this->retainCookie();
    }

    private function reloadWebGuard(): void
    {
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
    }

    public function test_login_rotates_id_and_csrf_and_discards_previous_context(): void
    {
        $user = $this->account();
        $this->get('/login')->assertOk();
        $this->retainCookie();
        $this->persistSession([self::KIOSK_CONTEXT => ['patient'=>'synthetic-old'], SessionSecurity::HISTORY=>['old'=>true]]);
        $id = session()->getId(); $token = session()->token();
        $this->login($user, ['role'=>'DOKTER', 'remember'=>true]);
        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertNull(session()->get(self::KIOSK_CONTEXT));
        $this->assertNull(session()->get(SessionSecurity::HISTORY));
        $this->assertSame((string)$user->id, session()->get(SessionSecurity::ACTIVE)['user_id']);
        $this->assertSame('WARGA', session()->get(SessionSecurity::ACTIVE)['role']);
        $this->assertNull($user->fresh()->remember_token);
        $this->get('/dashboard')->assertRedirect('/warga/home');
        $this->get('/dokter/dashboard')->assertForbidden();
    }

    public function test_sixth_invalid_login_is_rate_limited(): void
    {
        $user = $this->account();
        for ($i=0; $i<5; $i++) {
            $this->post('/warga/login', PortalLoginFixture::payload($user,'SyntheticWrongPassword'))
                ->assertRedirect('/warga/login')->assertSessionHasErrors('nik');
            $this->retainCookie();
        }
        $this->post('/warga/login', PortalLoginFixture::payload($user,self::PASSWORD))->assertStatus(429);
        $this->assertGuest();
    }

    public function test_idle_boundary_and_activity_refresh(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user=$this->account(); $this->login($user);
        $original = session()->get(SessionSecurity::ACTIVE)['at'];
        $this->travel(899)->seconds();
        $this->get('/warga/identity/choose')->assertOk();
        $this->assertSame($original + 899, session()->get(SessionSecurity::ACTIVE)['at']);
        $this->persistSession([self::KIOSK_CONTEXT=>'synthetic']);
        $this->travel(900)->seconds();
        $this->getJson('/api/v1/slots')->assertUnauthorized()->assertJsonPath('code','SESSION_EXPIRED');
        $this->assertGuest();
        $this->assertNull(session()->get(SessionSecurity::ACTIVE));
        $this->assertNull(session()->get(self::KIOSK_CONTEXT));
    }

    public function test_missing_session_marker_fails_closed(): void
    {
        $user=$this->account(); $this->login($user);
        $this->persistSession([], [SessionSecurity::ACTIVE]);
        $this->assertSame((string)$user->id, (string)session()->get(Auth::guard('web')->getName()));
        $this->reloadWebGuard();
        $this->get('/warga/identity/choose')->assertRedirect('/warga/login');
        $this->assertGuest();
        $this->assertNull(session()->get(SessionSecurity::ACTIVE));
    }

    public function test_mismatched_session_identity_fails_closed(): void
    {
        $user=$this->account(); $other=$this->account('KADER'); $this->login($user);
        $this->persistSession([SessionSecurity::ACTIVE=>SessionSecurity::marker($other)]);
        $this->assertSame((string)$user->id, (string)session()->get(Auth::guard('web')->getName()));
        $this->reloadWebGuard();
        $this->getJson('/api/v1/slots')->assertUnauthorized()->assertJsonPath('code','SESSION_EXPIRED');
        $this->assertGuest();
        $this->assertNull(session()->get(SessionSecurity::ACTIVE));
    }

    public function test_history_requires_current_account_password_and_reauth_rotates_session(): void
    {
        $user=$this->account(); $this->login($user);
        $this->get('/warga/history/index')->assertRedirect('/warga/history/verify');
        $this->getJson('/warga/history/show')->assertForbidden()->assertJsonPath('code','REAUTH_REQUIRED');
        $this->get('/warga/history/verify')->assertOk()->assertSee('Verifikasi riwayat');
        $this->post('/warga/history/verify', ['password'=>'SyntheticWrongPassword'])
            ->assertRedirect('/warga/history/verify')->assertSessionHasErrors('password')->assertSessionMissing('_old_input.password');
        $this->assertNull(session()->get(SessionSecurity::HISTORY));
        $id=session()->getId(); $token=session()->token();
        $this->post('/warga/history/verify', ['password'=>self::PASSWORD])->assertRedirect('/warga/history/index');
        $this->retainCookie();
        $this->assertNotSame($id, session()->getId());
        $this->assertNotSame($token, session()->token());
        $this->assertSame((string)$user->id,session()->get(SessionSecurity::HISTORY)['user_id']);
        $this->get('/warga/history/index')->assertOk();
        $this->get('/warga/history/show')->assertOk();
    }

    public function test_history_rejects_unsafe_password_byte_sequences(): void
    {
        $password = str_repeat('a', 72);

        $user = User::factory()->create([
            'role' => 'WARGA',
            'password' => $password,
        ]);

        $this->post(
            '/warga/login',
            PortalLoginFixture::payload($user, $password)
        )->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->retainCookie();

        $this->postJson('/warga/history/verify', [
            'password' => $password,
        ])->assertOk()
          ->assertJsonPath('data.reauthenticated', true);

        $this->retainCookie();

        foreach ([$password.'b', $password."\0"] as $invalid) {
            $this->postJson('/warga/history/verify', [
                'password' => $invalid,
            ])->assertUnprocessable()
              ->assertJsonPath('message', 'Kata sandi tidak sesuai.');

            $this->assertNull(
                session()->get(SessionSecurity::HISTORY)
            );

            $this->assertAuthenticatedAs($user);
            $this->retainCookie();
        }

        $this->get('/warga/history/index')
            ->assertRedirect('/warga/history/verify');
    }

    public function test_history_rejects_query_only_password_in_web_request(): void
    {
        $user = $this->account();
        $this->login($user);

        $this->post('/warga/history/verify', [
            'password' => self::PASSWORD,
        ])->assertRedirect('/warga/history/index');

        $this->retainCookie();

        $this->post(
            '/warga/history/verify?password='.rawurlencode(self::PASSWORD),
            []
        )->assertRedirect('/warga/history/verify')
          ->assertSessionHasErrors('password')
          ->assertSessionMissing('_old_input');

        $this->assertNull(
            session()->get(SessionSecurity::HISTORY)
        );

        $this->assertAuthenticatedAs($user);

        $this->get('/warga/history/index')
            ->assertRedirect('/warga/history/verify');
    }

    public function test_history_json_credentials_are_body_only(): void
    {
        $user = $this->account();
        $this->login($user);

        $url = '/warga/history/verify';

        $this->postJson(
            $url.'?password='.rawurlencode(self::PASSWORD),
            []
        )->assertUnprocessable();

        $this->assertNull(
            session()->get(SessionSecurity::HISTORY)
        );

        $this->retainCookie();

        $this->postJson(
            $url.'?password=SyntheticWrongPassword',
            ['password' => self::PASSWORD]
        )->assertOk()
          ->assertJsonPath('data.reauthenticated', true);

        $this->retainCookie();

        $this->postJson(
            $url.'?password='.rawurlencode(self::PASSWORD),
            ['password' => 'SyntheticWrongPassword']
        )->assertUnprocessable();

        $this->assertNull(
            session()->get(SessionSecurity::HISTORY)
        );

        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_history_input_revokes_proof_without_flashing(): void
    {
        $user = $this->account();
        $this->login($user);

        $this->post('/warga/history/verify', [
            'password' => self::PASSWORD,
        ])->assertRedirect('/warga/history/index');

        $this->retainCookie();

        $this->post('/warga/history/verify', [
            'password' => ['SyntheticInvalidArray'],
            'nik' => '0000000000000001',
            'credential_alias' => 'SYNTHETIC_SECRET_CANARY',
            'nested' => ['secret' => 'SYNTHETIC_NESTED_CANARY'],
        ])->assertRedirect('/warga/history/verify')
          ->assertSessionHasErrors('password')
          ->assertSessionMissing('_old_input');

        $this->assertNull(
            session()->get(SessionSecurity::HISTORY)
        );

        $this->assertAuthenticatedAs($user);

        $this->get('/warga/history/index')
            ->assertRedirect('/warga/history/verify');
    }

    public function test_history_proof_expires_without_ending_active_login(): void
    {
        $this->travelTo(now()->startOfSecond());
        $user=$this->account(); $this->login($user);
        $this->postJson('/warga/history/verify',['password'=>self::PASSWORD])
            ->assertOk()->assertJsonPath('data.reauthenticated',true)->assertJsonPath('data.expires_in',300);
        $this->retainCookie();
        $this->travel(299)->seconds();
        $this->get('/warga/history/index')->assertOk();
        $this->travel(1)->seconds();
        $this->get('/warga/history/show')->assertRedirect('/warga/history/verify');
        $this->assertAuthenticatedAs($user);
        $this->assertNull(session()->get(SessionSecurity::HISTORY));
        $this->get('/warga/identity/choose')->assertOk();
    }

    public function test_history_proof_is_bound_to_identity_and_failed_attempt_revokes_proof(): void
    {
        $user=$this->account(); $other=$this->account(); $this->login($user);
        $this->postJson('/warga/history/verify',['password'=>self::PASSWORD])->assertOk();
        $this->retainCookie();
        $this->get('/warga/history/index')->assertOk();
        $this->persistSession([SessionSecurity::HISTORY=>SessionSecurity::marker($other)]);
        $this->assertSame((string)$other->id, session()->get(SessionSecurity::HISTORY)['user_id']);
        $this->get('/warga/history/index')->assertRedirect('/warga/history/verify');
        $this->postJson('/warga/history/verify',['password'=>self::PASSWORD])->assertOk();
        $this->retainCookie();
        $this->postJson('/warga/history/verify',['password'=>'SyntheticWrongPassword'])->assertUnprocessable();
        $this->assertNull(session()->get(SessionSecurity::HISTORY));
        $this->get('/warga/history/index')->assertRedirect('/warga/history/verify');
    }

    public function test_history_confirmation_is_role_scoped_and_throttled(): void
    {
        $kader=$this->account('KADER'); $warga=$this->account(); $this->login($kader);
        $this->get('/warga/history/verify')->assertForbidden();
        $this->postJson('/warga/history/verify',['password'=>self::PASSWORD])->assertForbidden();
        $this->post('/logout')->assertRedirect('/login'); $this->retainCookie();
        $this->login($warga);
        for ($i=0; $i<5; $i++) $this->postJson('/warga/history/verify',['password'=>'SyntheticWrongPassword'])->assertUnprocessable();
        $this->postJson('/warga/history/verify',['password'=>self::PASSWORD])->assertStatus(429);
        $this->assertNull(session()->get(SessionSecurity::HISTORY));
        $this->assertAuthenticatedAs($warga);
    }

    public function test_logout_clears_context_and_private_responses_are_not_cached(): void
    {
        $user=$this->account(); $this->login($user);
        $this->post('/warga/history/verify',['password'=>self::PASSWORD])->assertRedirect('/warga/history/index');
        $this->retainCookie();
        $this->persistSession([self::KIOSK_CONTEXT=>'synthetic']);
        $res=$this->get('/warga/history/index')->assertOk();
        $this->assertStringContainsString('no-store',$res->headers->get('Cache-Control'));
        $id=session()->getId(); $token=session()->token();
        $res=$this->post('/logout')->assertRedirect('/warga/login');
        $this->assertStringContainsString('no-store',$res->headers->get('Cache-Control'));
        $this->assertNotSame($id,session()->getId()); $this->assertNotSame($token,session()->token());
        $this->assertGuest();
        foreach ([SessionSecurity::ACTIVE,SessionSecurity::HISTORY,self::KIOSK_CONTEXT] as $key) $this->assertNull(session()->get($key));
        $this->retainCookie();
        $this->get('/warga/history/index')->assertRedirect('/warga/login');
        $this->getJson('/api/v1/slots')->assertUnauthorized();
    }

    public function test_real_request_forgery_middleware_and_session_cookie_flags(): void
    {
        // Laravel normally skips request forgery validation in PHPUnit. Override ONLY
        // the unit-test bypass in this test; exercise the real middleware on HTTP routes.
        $this->app->bind(PreventRequestForgery::class, fn($app)=>new class($app,$app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests() { return false; }
        });
        $user=$this->account();
        $response=$this->get('/login')->assertOk();
        $this->assertStringContainsString('no-store',$response->headers->get('Cache-Control'));
        $cookies=array_values(array_filter($response->headers->getCookies(), fn($cookie)=>$cookie->getName()===config('session.cookie')));
        $this->assertCount(1,$cookies);
        $this->assertTrue($cookies[0]->isHttpOnly());
        $this->assertSame('lax',$cookies[0]->getSameSite());
        $this->assertSame('/', $cookies[0]->getPath());
        $this->assertSame((bool)config('session.secure'),$cookies[0]->isSecure());
        $this->assertSame(0,$cookies[0]->getExpiresTime());
        $this->assertTrue(config('session.encrypt')); $this->assertSame(15,config('session.lifetime'));
        $this->assertNull(config('session.domain'));
        $this->retainCookie();
        $this->post('/warga/login',PortalLoginFixture::payload($user,self::PASSWORD))->assertStatus(419);
        $this->assertGuest();
        $this->login($user,['_token'=>session()->token()]);
        $this->post('/warga/history/verify',['password'=>self::PASSWORD])->assertStatus(419);
        $this->post('/warga/history/verify',['password'=>self::PASSWORD,'_token'=>session()->token()])->assertRedirect('/warga/history/index');
        $this->retainCookie();
        $this->post('/logout')->assertStatus(419);
        $this->assertAuthenticatedAs($user);
        $this->post('/logout',['_token'=>session()->token()])->assertRedirect('/warga/login');
        $this->assertGuest();
    }

    private function browser(?string $id = null): void
    {
        // Distinct cookie jars and fresh session/guard objects; no shared in-memory auth.
        $this->defaultCookies=[]; $this->unencryptedCookies=[];
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app->forgetInstance('session.store');
        $this->app['session']->forgetDrivers();
        if ($id !== null) $this->withCookie(config('session.cookie'),$id);
    }

    public function test_database_sessions_are_independent_and_old_cookie_cannot_be_replayed(): void
    {
        // Identity and DB guard already ran in setUp with the forced PHPUnit settings.
        config(['sehati.demo_password'=>self::PASSWORD]);
        (new ScenarioFixtureSeeder())->run();
        $warga=User::where('email','warga@example.test')->firstOrFail();
        $kader=User::where('email','kader@example.test')->firstOrFail();
        $operational=DB::table('kiosk_sessions')->orderBy('id')->get()->toJson();
        // Change only the session driver inside this test, never the DB target or .env.
        config(['session.driver'=>'database']);
        $this->browser();
        $this->get('/login')->assertOk(); $this->retainCookie();
        $preLogin=session()->getId();
        $this->login($kader); $kaderId=session()->getId();
        $this->assertNotSame($preLogin,$kaderId);
        $this->assertFalse(DB::table('sessions')->where('id',$preLogin)->exists());
        $this->assertTrue(DB::table('sessions')->where('id',$kaderId)->exists());
        $this->browser();
        $this->get('/login')->assertOk(); $this->retainCookie();
        $this->login($warga); $wargaId=session()->getId();
        $this->assertNotSame($kaderId,$wargaId);
        $this->assertTrue(DB::table('sessions')->where('id',$wargaId)->exists());
        $this->post('/logout')->assertRedirect('/warga/login');
        $this->assertFalse(DB::table('sessions')->where('id',$wargaId)->exists());
        $this->browser($wargaId);
        $this->get('/warga/identity/choose')->assertRedirect('/warga/login'); $this->assertGuest();
        $this->browser($kaderId);
        $this->get('/kader/kiosk/activate')->assertOk(); $this->assertAuthenticatedAs($kader);
        $this->assertSame($operational,DB::table('kiosk_sessions')->orderBy('id')->get()->toJson());
        $this->assertSame(0,DB::table('personal_access_tokens')->count());
    }
}
