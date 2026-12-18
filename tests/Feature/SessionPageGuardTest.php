<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Database\Seeders\SeedSafety;
use Tests\TestCase;

final class SessionPageGuardTest extends TestCase
{
    private const MARKER =
        'data-sehati-session-page="true"';

    protected function setUp(): void
    {
        parent::setUp();

        SeedSafety::testing();

        $this->withoutVite();
    }

    private function authenticateRole(
        Role $role,
        bool $historyConfirmed = false
    ): void {
        $user = new User();

        $user->forceFill([
            'id' => 999001,
            'name' => 'Synthetic Page Guard User',
            'email' => 'page-guard@example.test',
            'role' => $role,
        ]);

        $marker = SessionSecurity::marker($user);

        $session = [
            SessionSecurity::ACTIVE => $marker,
        ];

        $this->actingAs($user, 'web')->withSession($session);
        if ($historyConfirmed) {
            $id = session()->getId();
            $this->withCookie(config('session.cookie'), $id)
                ->withSession([SessionSecurity::HISTORY => $marker + ['session' => hash('sha256', $id)]]);
        }
    }

    public function test_guest_pages_have_no_guard_marker(): void
    {
        foreach ([
            '/warga/home',
            '/warga/login',
            '/login',
            '/dokter/login',
        ] as $uri) {
            $this->get($uri)
                ->assertOk()
                ->assertDontSee(self::MARKER, false);
        }
    }

    public function test_warga_page_has_guard_marker(): void
    {
        $this->authenticateRole(Role::WARGA);

        $this->get('/warga/identity/choose')
            ->assertOk()
            ->assertSee(self::MARKER, false);
    }

    public function test_kader_page_has_guard_marker(): void
    {
        $this->authenticateRole(Role::KADER);

        $this->get('/kader/kiosk/activate')
            ->assertOk()
            ->assertSee(self::MARKER, false);
    }

    public function test_dokter_page_has_guard_marker(): void
    {
        $this->authenticateRole(Role::DOKTER);

        $this->get('/dokter/dashboard')
            ->assertOk()
            ->assertSee(self::MARKER, false);
    }

    public function test_confirmed_history_has_guard_marker(): void
    {
        $this->authenticateRole(Role::WARGA, true);

        $this->get('/warga/history/index')
            ->assertOk()
            ->assertSee(self::MARKER, false);
    }
}
