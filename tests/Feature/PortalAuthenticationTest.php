<?php
declare(strict_types=1);
namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Database\Factories\PatientProfileFactory;
use Database\Seeders\SeedSafety;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\{DB,Hash};
use Tests\TestCase;

final class PortalAuthenticationTest extends TestCase
{
    private bool $started = false;
    private const PASSWORD = 'SyntheticPortalPassword123';
    protected function setUp(): void
    {
        parent::setUp(); SeedSafety::testing();
        foreach (DB::select("SELECT tablename FROM pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $t) {
            $this->assertSame(0, DB::table($t->tablename)->count(), 'Nonempty isolated table.');
        }
        DB::beginTransaction(); $this->started = true;
        $this->withoutVite(); $this->withCredentials();
    }
    protected function tearDown(): void
    {
        try { $this->travelBack(); if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    private function account(string $role = 'WARGA', string $password = self::PASSWORD): User
    { return User::factory()->create(['role'=>$role,'password'=>$password]); }
    private function retain(): void { $this->withCookie(config('session.cookie'),session()->getId()); }
    public function test_forms_and_guest_redirects_are_portal_specific(): void
    {
        $this->get('/warga/login')->assertOk()->assertSee('name="nik"',false)->assertDontSee('name="email"',false)->assertSee('name="_token"',false);
        $this->get('/login')->assertOk()->assertSee('name="email"',false)->assertDontSee('name="nik"',false);
        $this->get('/dokter/login')->assertOk()->assertSee('name="email"',false);
        $this->get('/warga/identity/choose')->assertRedirect('/warga/login');
        $this->get('/kader/kiosk/activate')->assertRedirect('/login');
        $this->get('/dokter/dashboard')->assertRedirect('/login');
        $this->getJson('/api/v1/slots')->assertUnauthorized();
    }
    public function test_warga_exact_nik_and_password_login_without_remember(): void
    {
        $u=$this->account(); $nik=PortalLoginFixture::nik($u);
        $this->get('/warga/login')->assertOk(); $this->retain();
        $id=session()->getId(); $token=session()->token();
        $before=$u->getRawOriginal('password');
        $this->post('/warga/login',['nik'=>$nik,'password'=>self::PASSWORD,'role'=>'DOKTER','remember'=>true,'redirect'=>'https://example.test'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u); $this->retain();
        $this->assertNotSame($id,session()->getId()); $this->assertNotSame($token,session()->token());
        $this->assertSame('WARGA',session()->get(SessionSecurity::ACTIVE)['role']);
        $this->assertNull($u->fresh()->remember_token);
        $this->assertSame($before,$u->fresh()->getRawOriginal('password'));
        $this->get('/dashboard')->assertRedirect('/warga/home');
        $this->get('/dokter/dashboard')->assertForbidden();
        $this->assertSame(0,DB::table('visits')->count());
        $this->assertSame(0,DB::table('identity_verifications')->count());
    }
    public function test_wrong_password_unknown_nik_and_accountless_have_same_json_failure(): void
    {
        $u=$this->account(); $nik=PortalLoginFixture::nik($u);
        PatientProfileFactory::new()->create(['user_id'=>null,'synthetic_identity'=>'0000000000000002']);
        $first=$this->postJson('/warga/login',['nik'=>$nik,'password'=>'WrongSyntheticPassword'])->assertUnprocessable()->json();
        foreach (['0000000000000002','0000000000000099'] as $id) {
            $r=$this->postJson('/warga/login',['nik'=>$id,'password'=>self::PASSWORD])->assertUnprocessable();
            $this->assertSame($first,$r->json());
            $r->assertDontSee($id);
        }
        $this->assertGuest();
    }
    public function test_warga_email_and_staff_nik_cannot_authenticate(): void
    {
        $w=$this->account(); PortalLoginFixture::nik($w);
        $s=$this->account('KADER');
        PatientProfileFactory::new()->create(['user_id'=>$s->id,'synthetic_identity'=>'0000000000000003']);
        $this->post('/login',['email'=>$w->email,'password'=>self::PASSWORD])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->assertGuest(); $this->retain();
        $this->post('/warga/login',['nik'=>'0000000000000003','password'=>self::PASSWORD])->assertRedirect('/warga/login')->assertSessionHasErrors('nik');
        $this->assertGuest();
    }
    public function test_staff_invalid_credentials_are_generic_and_only_email_may_be_flashed(): void
    {
        $u=$this->account('DOKTER');
        $message='Identitas atau kata sandi tidak sesuai.';
        $this->post('/login',['email'=>$u->email,'password'=>'WrongSyntheticPassword','nik'=>'0000000000000001','extra'=>'synthetic'])->assertRedirect('/login')->assertSessionHasErrors(['email'=>$message])->assertSessionHas('_old_input.email',$u->email)->assertSessionMissing('_old_input.password')->assertSessionMissing('_old_input.nik')->assertSessionMissing('_old_input.extra');
        $this->assertGuest(); $this->retain();
        $this->postJson('/login',['email'=>'absent@example.test','password'=>self::PASSWORD])->assertUnprocessable()->assertJsonPath('errors.email.0',$message);
        $this->assertGuest();
    }
    public function test_validation_and_credential_failure_never_flash_warga_input(): void
    {
        $u=$this->account(); $nik=PortalLoginFixture::nik($u);
        foreach ([' '.$nik,$nik.' ',1234567890123456,[$nik]] as $bad) {
            $r=$this->from('/warga/home')->post('/warga/login',['nik'=>$bad,'password'=>self::PASSWORD,'email'=>$nik,'extra'=>$nik]);
            $r->assertRedirect('/warga/login')->assertSessionHasErrors('nik')->assertSessionMissing('_old_input');
            $this->assertGuest(); $this->retain();
        }
        $this->post('/warga/login',['nik'=>$nik,'password'=>'WrongSyntheticPassword','extra'=>$nik])->assertRedirect('/warga/login')->assertSessionHasErrors('nik')->assertSessionMissing('_old_input');
        $this->assertGuest();
    }
    public function test_shared_rate_limit_across_portals(): void
    {
        for ($i=0;$i<5;$i++) {
            $r=$i%2===0 ? $this->post('/warga/login',['nik'=>'0000000000000099','password'=>self::PASSWORD]) : $this->post('/login',['email'=>'absent@example.test','password'=>self::PASSWORD]);
            $r->assertRedirect($i%2===0?'/warga/login':'/login'); $this->retain();
        }
        $this->post('/login',['email'=>'absent@example.test','password'=>self::PASSWORD])->assertStatus(429);
        $this->post('/warga/login',['nik'=>'0000000000000099','password'=>self::PASSWORD])->assertStatus(429);
        $this->assertGuest();
    }
    public function test_csrf_required_on_both_portal_posts(): void
    {
        $this->app->bind(PreventRequestForgery::class,fn($app)=>new class($app,$app['encrypter']) extends PreventRequestForgery {
            protected function runningUnitTests() { return false; }
        });
        $u=$this->account(); $nik=PortalLoginFixture::nik($u);
        $s=$this->account('DOKTER');
        $this->get('/warga/login')->assertOk(); $this->retain();
        $this->post('/warga/login',['nik'=>$nik,'password'=>self::PASSWORD])->assertStatus(419);
        $this->post('/login',['email'=>$s->email,'password'=>self::PASSWORD])->assertStatus(419);
        $this->assertGuest();
        $this->post('/warga/login',['nik'=>$nik,'password'=>self::PASSWORD,'_token'=>session()->token()])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
    }
    public function test_password_spaces_survive_http_and_logout_is_portal_aware(): void
    {
        $password='  Synthetic Space Password  ';
        $u=$this->account('WARGA',$password); $nik=PortalLoginFixture::nik($u);
        $this->post('/warga/login',['nik'=>$nik,'password'=>trim($password)])->assertRedirect('/warga/login')->assertSessionHasErrors('nik');
        $this->assertGuest(); $this->retain();
        $this->post('/warga/login',['nik'=>$nik,'password'=>$password])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u); $this->retain();
        $this->post('/logout')->assertRedirect('/warga/login'); $this->assertGuest();
    }
    /**
     * Install an older bcrypt cost only on an isolated synthetic test account.
     * Bypass the model cast so the legacy hash is preserved for the test.
     */
    private function installLegacyHash(User $user): string
    {
        $hash = password_hash(
            self::PASSWORD,
            PASSWORD_BCRYPT,
            ['cost' => 10]
        );

        $this->assertIsString($hash);

        $this->assertSame(
            10,
            password_get_info($hash)['options']['cost']
        );

        $this->assertSame(
            1,
            DB::table('users')
                ->where('id', $user->id)
                ->update(['password' => $hash])
        );

        $this->assertTrue(
            hash_equals(
                $hash,
                $user->fresh()->getRawOriginal('password')
            )
        );

        $this->assertTrue(Hash::needsRehash($hash));
        $this->assertTrue(Hash::check(self::PASSWORD, $hash));

        return $hash;
    }

    private function assertUpgradedHash(
        User $user,
        string $previous
    ): void {
        $current = $user->fresh()->getRawOriginal('password');

        $this->assertFalse(
            hash_equals($previous, $current),
            'Successful login must upgrade the legacy hash.'
        );

        $this->assertSame(
            (int) config('hashing.bcrypt.rounds'),
            password_get_info($current)['options']['cost']
        );

        $this->assertFalse(Hash::needsRehash($current));
        $this->assertTrue(Hash::check(self::PASSWORD, $current));
        $this->assertNull($user->fresh()->remember_token);
    }

    public function test_warga_successful_login_upgrades_legacy_password_hash(): void
    {
        config(['hashing.rehash_on_login' => true]);

        $user = $this->account();
        $nik = PortalLoginFixture::nik($user);
        $before = $this->installLegacyHash($user);

        $this->get('/warga/login')->assertOk();
        $this->retain();

        $sessionId = session()->getId();
        $csrf = session()->token();

        $this->post('/warga/login', [
            'nik' => $nik,
            'password' => self::PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertUpgradedHash($user, $before);

        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrf, session()->token());

        $this->assertSame(
            'WARGA',
            session()->get(SessionSecurity::ACTIVE)['role']
        );

        $this->retain();

        $this->get('/dashboard')
            ->assertRedirect('/warga/home');
    }

    public function test_staff_successful_login_upgrades_legacy_password_hash(): void
    {
        config(['hashing.rehash_on_login' => true]);

        $user = $this->account('DOKTER');
        $before = $this->installLegacyHash($user);

        $this->get('/login')->assertOk();
        $this->retain();

        $sessionId = session()->getId();
        $csrf = session()->token();

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
        $this->assertUpgradedHash($user, $before);

        $this->assertNotSame($sessionId, session()->getId());
        $this->assertNotSame($csrf, session()->token());

        $this->assertSame(
            'DOKTER',
            session()->get(SessionSecurity::ACTIVE)['role']
        );

        $this->retain();

        $this->get('/dashboard')
            ->assertRedirect('/dokter/dashboard');
    }

    public function test_failed_login_does_not_rehash_either_portal(): void
    {
        config(['hashing.rehash_on_login' => true]);

        $warga = $this->account();
        $staff = $this->account('KADER');

        $nik = PortalLoginFixture::nik($warga);

        $wargaBefore = $this->installLegacyHash($warga);
        $staffBefore = $this->installLegacyHash($staff);

        $this->postJson('/warga/login', [
            'nik' => $nik,
            'password' => 'WrongSyntheticPassword',
        ])->assertUnprocessable();

        $this->assertGuest();
        $this->retain();

        $this->postJson('/login', [
            'email' => $staff->email,
            'password' => 'WrongSyntheticPassword',
        ])->assertUnprocessable();

        $this->assertGuest();

        foreach ([
            [$warga, $wargaBefore],
            [$staff, $staffBefore],
        ] as [$user, $before]) {
            $current = $user->fresh()->getRawOriginal('password');

            $this->assertTrue(
                hash_equals($before, $current),
                'Failed login must not modify the stored hash.'
            );

            $this->assertTrue(Hash::needsRehash($current));
        }
    }

    public function test_disabled_rehash_configuration_preserves_legacy_hash(): void
    {
        config(['hashing.rehash_on_login' => false]);

        foreach (['KADER', 'WARGA'] as $role) {
            $user = $this->account($role);
            $before = $this->installLegacyHash($user);

            $this->post(
                PortalLoginFixture::path($user),
                PortalLoginFixture::payload(
                    $user,
                    self::PASSWORD
                )
            )->assertRedirect('/dashboard');

            $this->assertAuthenticatedAs($user);

            $current = $user->fresh()->getRawOriginal('password');

            $this->assertTrue(
                hash_equals($before, $current)
            );

            $this->assertTrue(Hash::needsRehash($current));
            $this->assertTrue(Hash::check(self::PASSWORD, $current));

            $this->retain();

            $this->post('/logout')
                ->assertRedirect(
                    PortalLoginFixture::path($user)
                );

            $this->assertGuest();
            $this->retain();
        }
    }

    public function test_staff_web_query_credentials_cannot_replace_body(): void
    {
        $user = $this->account('KADER');

        $cases = [
            [
                ['email' => $user->email],
                ['password' => self::PASSWORD],
                ['email'],
            ],
            [
                ['password' => self::PASSWORD],
                ['email' => $user->email],
                ['password'],
            ],
            [
                [
                    'email' => $user->email,
                    'password' => self::PASSWORD,
                ],
                [],
                ['email', 'password'],
            ],
        ];

        foreach ($cases as [$query, $body, $errors]) {
            $this->post(
                '/login?'.http_build_query($query),
                $body
            )->assertRedirect('/login')
              ->assertSessionHasErrors($errors)
              ->assertSessionMissing('_old_input');

            $this->assertGuest();
            $this->retain();
        }
    }

    private function assertJsonQueryCredentialsRejected(
        string $url,
        string $field,
        string $identity
    ): void {
        $cases = [
            [
                [$field => $identity],
                ['password' => self::PASSWORD],
                [$field],
            ],
            [
                ['password' => self::PASSWORD],
                [$field => $identity],
                ['password'],
            ],
            [
                [
                    $field => $identity,
                    'password' => self::PASSWORD,
                ],
                [],
                [$field, 'password'],
            ],
        ];

        foreach ($cases as [$query, $body, $errors]) {
            $this->postJson(
                $url.'?'.http_build_query($query),
                $body
            )->assertUnprocessable()
              ->assertJsonValidationErrors($errors)
              ->assertSessionMissing('_old_input');

            $this->assertGuest();
            $this->retain();
        }
    }

    public function test_warga_json_query_credentials_cannot_replace_body(): void
    {
        $user = $this->account();

        $this->assertJsonQueryCredentialsRejected(
            '/warga/login',
            'nik',
            PortalLoginFixture::nik($user)
        );
    }

    public function test_staff_json_query_credentials_cannot_replace_body(): void
    {
        $user = $this->account('DOKTER');

        $this->assertJsonQueryCredentialsRejected(
            '/login',
            'email',
            $user->email
        );
    }

    private function assertConflictingCredentialsUseBody(
        User $user,
        string $url,
        string $field,
        string $identity,
        string $unknownIdentity
    ): void {
        $validQuery = http_build_query([
            $field => $identity,
            'password' => self::PASSWORD,
        ]);

        // A correct query password must not replace a wrong body password.
        $this->postJson($url.'?'.$validQuery, [
            $field => $identity,
            'password' => 'WrongSyntheticPassword',
        ])->assertUnprocessable();

        $this->assertGuest();
        $this->retain();

        // A correct query identity must not replace a wrong body identity.
        $this->postJson($url.'?'.$validQuery, [
            $field => $unknownIdentity,
            'password' => self::PASSWORD,
        ])->assertUnprocessable();

        $this->assertGuest();
        $this->retain();

        $invalidQuery = http_build_query([
            $field => $unknownIdentity,
            'password' => 'WrongSyntheticPassword',
        ]);

        // Correct body credentials remain authoritative.
        $this->postJson($url.'?'.$invalidQuery, [
            $field => $identity,
            'password' => self::PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);
    }

    public function test_warga_conflicting_query_and_json_credentials_use_body(): void
    {
        $user = $this->account();

        $this->assertConflictingCredentialsUseBody(
            $user,
            '/warga/login',
            'nik',
            PortalLoginFixture::nik($user),
            '0000000000000099'
        );
    }

    public function test_staff_conflicting_query_and_json_credentials_use_body(): void
    {
        $user = $this->account('KADER');

        $this->assertConflictingCredentialsUseBody(
            $user,
            '/login',
            'email',
            $user->email,
            'absent@example.test'
        );
    }

    public function test_query_credentials_do_not_replace_post_body(): void
    {
        $u=$this->account(); $nik=PortalLoginFixture::nik($u);
        // Only synthetic identifier is included in this test URL; never a password.
        $this->post('/warga/login?nik='.$nik,['password'=>self::PASSWORD])->assertRedirect('/warga/login')->assertSessionHasErrors('nik')->assertSessionMissing('_old_input');
        $this->assertGuest();
    }
}
