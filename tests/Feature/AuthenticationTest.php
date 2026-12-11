<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    private bool $transactionStarted = false;

    private const PASSWORD = 'SyntheticTestPassword123';

    protected function setUp(): void
    {
        parent::setUp();

        // Safety guard: prevent writes to development databases.
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame(
            'sehati_test',
            config('database.connections.pgsql.database')
        );
        $this->assertSame(
            '127.0.0.1',
            config('database.connections.pgsql.host')
        );
        $this->assertEmpty(
            config('database.connections.pgsql.url')
        );

        $identity = DB::selectOne(
            'SELECT current_database() AS db_name,
                    host(inet_server_addr()) AS server_address'
        );

        $this->assertSame('sehati_test', $identity->db_name);
        // Local PostgreSQL listens on loopback. In GitHub Actions, the
        // runner connects through a port mapped to the PostgreSQL service.
        $expectedAddress = '127.0.0.1';
        if (getenv('GITHUB_ACTIONS') === 'true') {
            $expectedAddress = getenv('SEHATI_CI_DB_SERVER_ADDR');
            if (filter_var($expectedAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
                throw new \RuntimeException('Missing or invalid CI PostgreSQL service address.');
            }
        }
        $this->assertSame($expectedAddress, $identity->server_address);

        DB::beginTransaction();
        $this->transactionStarted = true;

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function createTestUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'password' => self::PASSWORD,
        ]);
    }

    private function verifyLogin(
        string $role,
        string $destination
    ): void {
        $user = $this->createTestUser($role);

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->get('/dashboard')
            ->assertRedirect($destination);

        $this->get($destination)
            ->assertOk();
    }

    public function test_warga_can_login(): void
    {
        $this->verifyLogin(
            'WARGA',
            '/warga/home'
        );
    }

    public function test_kader_can_login(): void
    {
        $this->verifyLogin(
            'KADER',
            '/kader/kiosk/activate'
        );
    }

    public function test_dokter_can_login(): void
    {
        $this->verifyLogin(
            'DOKTER',
            '/dokter/dashboard'
        );
    }

    public function test_invalid_password_is_rejected(): void
    {
        $user = $this->createTestUser('WARGA');

        // Regression: invalid credentials must redirect to
        // login regardless of the previous page.
        $this->from('/warga/home')
            ->post('/login', [
                'email' => $user->email,
                'password' => 'IncorrectPassword123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ])
            ->assertSessionHas('_old_input.email', $user->email)
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();

        $this->get('/warga/identity/choose')
            ->assertRedirect('/login');
    }

    public function test_user_can_logout(): void
    {
        $user = $this->createTestUser('DOKTER');

        $this->post('/login', [
            'email' => $user->email,
            'password' => self::PASSWORD,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($user);

        $this->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest();

        $this->get('/dokter/dashboard')
            ->assertRedirect('/login');
    }
}
