<?php

declare(strict_types=1);

namespace Tests\Feature;
use Tests\TestCase;
use App\Models\User;
class FoundationTest extends TestCase {
    public function test_health(): void { $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('scope','bootstrap-only'); }
    public function test_guest_cannot_access_doctor(): void { $this->get('/dokter/dashboard')->assertRedirect('/login'); }
    public function test_wrong_role_is_forbidden(): void { $user=User::factory()->make(['role'=>'WARGA']); $this->actingAs($user)->get('/dokter/dashboard')->assertForbidden(); }
    public function test_warga_shell(): void { $this->withoutVite(); $user=User::factory()->make(['role'=>'WARGA']); $this->actingAs($user)->get('/warga/home')->assertOk()->assertSee('Demonstrasi akademik'); }
    public function test_pending_api_is_not_success(): void { $user=User::factory()->make(['role'=>'DOKTER']); $this->actingAs($user)->getJson('/api/v1/doctor/queue')->assertStatus(501); }
}
