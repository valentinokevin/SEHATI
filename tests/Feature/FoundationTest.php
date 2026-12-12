<?php

declare(strict_types=1);

namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
use App\Services\Auth\SessionSecurity;
class FoundationTest extends TestCase {
    // Existing scaffold tests intentionally use unsaved principals; provide a synthetic
    // ID and a valid session marker to preserve the original role/response assertions.
    private function sessionActor(string $role): User {
        $user=User::factory()->make(['role'=>$role]);
        $user->forceFill(['id'=>1001]);
        $this->actingAs($user)->withSession([SessionSecurity::ACTIVE=>SessionSecurity::marker($user)]);
        return $user;
    }
    public function test_health(): void { $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('scope','bootstrap-only'); }
    public function test_guest_cannot_access_doctor(): void { $this->get('/dokter/dashboard')->assertRedirect('/login'); }
    public function test_wrong_role_is_forbidden(): void { $this->sessionActor('WARGA'); $this->get('/dokter/dashboard')->assertForbidden(); }
    public function test_warga_shell(): void { $this->withoutVite(); $this->sessionActor('WARGA'); $this->get('/warga/home')->assertOk()->assertSee('Demonstrasi akademik'); }
    public function test_pending_api_is_not_success(): void { $this->sessionActor('DOKTER'); $this->getJson('/api/v1/doctor/queue')->assertStatus(501); }
}
