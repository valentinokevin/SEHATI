<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Identity\IdentityRateLimit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\Support\PatientScenario;

final class HealthProfileHttpTest extends PatientScenario
{
    public function test_history_rotation_projection_and_equivalent_denials(): void
    {
        $old = $this->login($this->guardian);
        foreach (['/warga/profile/edit', '/warga/history/index', '/warga/history/show'] as $url) {
            $this->send($old, $url)->assertRedirect('/warga/history/verify');
        }
        $this->send($old, $this->path())->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
        $b = $this->confirm($old);
        $this->send($old, $this->path())->assertUnauthorized();
        $this->send($b, '/warga/profile/edit')->assertOk();
        $data = ['patient_id' => $this->profiles[0], 'health_profile' => null, 'allowed_actions' => ['VIEW_HEALTH_PROFILE'], 'simulated' => true];
        $this->send($b, $this->path())->assertOk()->assertExactJson(['data' => $data]);
        self::assertSame(0, DB::table('patient_health_profiles')->count());
        $absent = $this->send($b, $this->path((string) Str::uuid()))->assertForbidden()->json();
        $this->send($b, $this->path($this->profiles[1]))->assertForbidden()->assertExactJson($absent);
        $this->send($b, $this->path('invalid'))->assertNotFound();
        $this->send($b, $this->path().'?q=x')->assertStatus(422);
        foreach ([1, 2] as $version) {
            DB::table('patient_health_profiles')->insert(['patient_profile_id' => $this->profiles[0],
                'recorded_by_user_id' => $this->guardian->id, 'recorded_at' => now()->toIso8601String(),
                'version' => $version, 'conditions' => $version === 1 ? '[]' : '["hypertension"]',
                'allergies' => '[]', 'is_pregnant' => false, 'context_notes' => 'PRIVATE_TEST_MARKER']);
        }
        $data['health_profile'] = ['version' => 2, 'conditions' => ['hypertension'], 'routine_medications' => null,
            'allergies' => [], 'special_conditions' => null, 'is_pregnant' => false, 'is_postpartum' => null,
            'recorded_at' => gmdate('Y-m-d\TH:i:s\Z', now()->timestamp)];
        $this->send($b, $this->path())->assertOk()->assertExactJson(['data' => $data]);
        $this->travel(299)->seconds();
        $this->send($b, $this->path())->assertOk();
        $this->travel(1)->seconds();
        $this->send($b, $this->path())->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
    }

    public function test_guardian_graph_and_revocation(): void
    {
        [$g,$child,$revoke] = $this->grant();
        $url = $this->path($child);
        $this->send($g, $url)->assertOk()->assertJsonPath('data.patient_id', $child);
        DB::table('patient_health_profiles')->insert(['patient_profile_id' => $child, 'version' => 1,
            'recorded_by_user_id' => $this->kader->id, 'recorded_at' => now()->toIso8601String(), 'special_conditions' => '[]']);
        $this->send($g, $url)->assertOk()->assertJsonPath('data.health_profile.special_conditions', [])
            ->assertJsonMissingPath('data.health_profile.recorded_by_user_id');
        $proof = DB::table('identity_verifications')->where('patient_profile_id', $child);
        self::assertSame(1, $proof->update(['actor_user_id' => $this->other->id]));
        $this->send($g, $url)->assertForbidden();
        $proof->update(['actor_user_id' => $this->kader->id]);
        $c = DB::table('consents')->where('patient_profile_id', $child)->sole();
        $this->send($g, self::COMMAND, [$child, $c->kiosk_session_id, $c->id, '{"expected_version":1,"changes":{"allergies":[]}}'])->assertForbidden();
        self::assertSame(1, DB::table('patient_health_profiles')->count());
        $this->send($g, self::VALIDATE, ['duration_text' => null])->assertOk();
        $consent = DB::table('consents')->where('patient_profile_id', $child);
        $consent->update(['consenter_user_id' => $this->other->id]);
        $this->send($g, $url)->assertForbidden();
        $consent->update(['consenter_user_id' => $this->guardian->id, 'revoked_at' => now()->toIso8601String()]);
        $this->send($g, $url)->assertForbidden();
        $consent->update(['revoked_at' => null]);
        $this->send($g, $revoke, ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($g, $url)->assertForbidden();
    }

    public function test_read_body_and_expiry_during_projection_fail_closed(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $this->browser($b['sid']);
        $this->call('GET', $this->path(), [], $this->prepareCookiesForRequest(), [], ['REMOTE_ADDR' => '127.0.0.1'], '{}')
            ->assertStatus(422)->assertHeader('Pragma', 'no-cache');
        $armed = true;
        DB::listen(function ($query) use (&$armed) {
            if ($armed && str_contains($query->sql, 'from "patient_health_profiles"')) {
                $armed = false;
                $this->travel(300)->seconds();
            }
        });
        $this->send($b, $this->path())->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED')->assertJsonMissingPath('data');
        self::assertFalse($armed);
    }

    public function test_roles_bearer_guest_and_paired_guest(): void
    {
        $guest = $this->guest();
        foreach ([[], ['HTTP_ACCEPT' => 'application/json'], ['HTTP_AUTHORIZATION' => 'Bearer '.$this->bearer]] as $headers) {
            $this->send($guest, $this->path(), null, $headers)->assertUnauthorized();
            $this->send($guest, self::VALIDATE, ['severity' => null], $headers)->assertUnauthorized();
        }
        $staff = $this->login($this->kader);
        foreach ([$staff, $this->login($this->doctor)] as $b) {
            $this->send($b, $this->path())->assertForbidden();
            $this->send($b, self::VALIDATE, ['severity' => null])->assertForbidden();
        }
        $prefix = '/api/v1/enrollment/pairing/';
        $id = $this->send($guest, $prefix.'start', '{}')->assertStatus(201)->json('data.pairing_id');
        $this->pairs[] = $id;
        $code = $this->send($staff, $prefix.'authorize', ['pairing_id' => $id, 'kiosk_id' => $this->kiosk, 'subject_ref' => 'P03'])
            ->assertStatus(201)->json('data.pairing_code');
        $this->send($guest, $prefix.'redeem', ['pairing_id' => $id, 'pairing_code' => $code])->assertOk();
        $this->send($guest, $this->path())->assertUnauthorized();
        $this->send($guest, self::VALIDATE, ['symptoms' => null])->assertUnauthorized();
        DB::table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false]);
        $this->send($staff, $this->path())->assertForbidden();
        $this->send($staff, self::VALIDATE, ['severity' => null])->assertForbidden();
    }

    public function test_stateless_validation_real_csrf_and_privacy(): void
    {
        $b = $this->login($this->guardian);
        $marker = 'PRIVATE_'.bin2hex(random_bytes(8));
        $logged = false;
        Log::listen(function ($event) use (&$logged, $marker) {
            if (str_contains($event->message.json_encode($event->context), $marker)) {
                $logged = true;
            }
        });
        $body = ['chief_complaint' => $marker, 'onset_at' => '2026-12-14T08:30:00+07:00', 'duration_text' => null,
            'severity' => 'MILD', 'condition_change' => 'UNCHANGED', 'symptoms' => ['cold_sweat' => null],
            'danger_signs' => ['reported_danger_signs' => false]];
        $this->send($b, self::VALIDATE, $body, ['HTTP_X_CSRF_TOKEN' => ''])->assertStatus(419);
        foreach ([$body, ['chief_complaint' => null], '{"danger_signs":{}}'] as $input) {
            $this->send($b, self::VALIDATE, $input)->assertOk()->assertExactJson(['data' => ['valid' => true, 'persisted' => false, 'simulated' => true]]);
        }
        foreach ([$body + ['patient_id' => $marker], ['kader_observations' => $marker], ['severity' => ''], '{}',
            '{"symptoms":{"cold_sweat":true,"cold_\u0073weat":null}}'] as $input) {
            $r = $this->send($b, self::VALIDATE, $input)->assertStatus(422)->assertJsonStructure(['message', 'errors']);
            self::assertFalse(str_contains($r->getContent(), $marker));
        }
        $this->send($b, self::VALIDATE.'?q=x', $body)->assertStatus(422);
        $this->send($b, self::VALIDATE, $body, ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'])->assertStatus(415);
        $this->send($b, self::VALIDATE, str_repeat('a', 16385))->assertStatus(413);
        self::assertFalse($logged);
        self::assertFalse(str_contains(serialize(session()->all()), $marker));
        self::assertFalse(session()->has('_old_input'));
        foreach (DB::table('sessions')->pluck('payload') as $payload) {
            $contents = app('encrypter')->decrypt(base64_decode($payload, true));
            self::assertFalse(str_contains($contents, $marker));
        }
        foreach (DB::table('cache')->get() as $row) {
            self::assertFalse(str_contains(serialize($row), $marker));
        }
        foreach (['visit_symptoms', 'visits', 'consents', 'patient_health_profiles', 'audit_logs', 'assistance_requests', 'ews_assessments'] as $table) {
            self::assertSame(0, DB::table($table)->count());
        }
    }

    public function test_idle_logout_and_deleted_rows(): void
    {
        $b = $this->login($this->guardian);
        $this->travel(899)->seconds();
        $this->send($b, self::VALIDATE, ['severity' => null])->assertOk();
        $this->travel(900)->seconds();
        $this->send($b, $this->path())->assertUnauthorized();
        $b = $this->confirm($this->login($this->guardian));
        $this->peer()->table('sessions')->where('id', $b['sid'])->delete();
        $this->send($b, $this->path())->assertUnauthorized();
        self::assertFalse(DB::table('sessions')->where('id', $b['sid'])->exists());
        $b = $this->confirm($this->login($this->guardian));
        $this->send($b, '/logout', [])->assertRedirect();
        $this->send($b, $this->path())->assertUnauthorized();
    }

    public function test_shared_and_separate_actor_budgets_recover_and_fail_closed_on_contention(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        for ($i = 0; $i < 10; $i++) {
            $this->send($b, $this->path())->assertOk();
            $this->send($b, self::VALIDATE, ['severity' => null])->assertOk();
        }
        $this->send($b, $this->path())->assertStatus(429)->assertHeader('Retry-After');
        $this->send($b, self::VALIDATE, ['severity' => null])->assertStatus(429)->assertHeader('Retry-After');
        $guest = $this->guest();
        for ($i = 22; $i < 60; $i++) {
            $this->send($guest, $this->path(), null, ['HTTP_X_FORWARDED_FOR' => '192.0.2.'.$i])->assertUnauthorized();
        }
        $this->send($guest, self::VALIDATE, ['severity' => null])->assertStatus(429)->assertHeader('Retry-After');
        $this->send($b, '/api/v1/patients', [])->assertStatus(501);
        $this->travel(61)->seconds();
        $this->send($b, $this->path())->assertOk();
        $this->send($b, self::VALIDATE, ['severity' => null])->assertOk();
        foreach (['f23:ip:'.hash('sha256',inet_pton('127.0.0.1')), 'f23:read:'.$this->guardian->id] as $scope) {
            $peer = $this->peer();
            $peer->beginTransaction();
            try {
                $peer->selectOne('SELECT pg_advisory_xact_lock(hashtext(?),hashtext(?))',['sehati.identity.rate.v1', IdentityRateLimit::PREFIX.$scope]);
                $this->send($b,$this->path())->assertStatus(503);
            } finally {
                $peer->rollBack();
            }
        }
    }

    public function test_wrong_csrf_rejects_valid_complaint_without_retaining_it(): void
    {
        $b = $this->login($this->guardian);
        $this->assertAuthenticatedAs($this->guardian);
        self::assertSame($this->guardian->id, DB::table('sessions')->where('id', $b['sid'])->value('user_id'));
        $marker = 'PRIVATE_'.bin2hex(random_bytes(8));
        $logged = false;
        Log::listen(function ($event) use (&$logged, $marker) {
            if (str_contains($event->message.json_encode($event->context), $marker)) {
                $logged = true;
            }
        });

        // Change one character, retaining the real session cookie and token length.
        $wrong = ($b['csrf'][0] === 'a' ? 'b' : 'a').substr($b['csrf'], 1);
        $payload = ['chief_complaint' => $marker, 'symptoms' => ['cold_sweat' => null]];
        $response = $this->send($b, self::VALIDATE, $payload, ['HTTP_X_CSRF_TOKEN' => $wrong]);
        $response->assertStatus(419)->assertHeader('Content-Type', 'application/json')
            ->assertExactJson(['message' => 'CSRF token mismatch.']);
        self::assertFalse(str_contains($response->getContent(), $marker));
        self::assertFalse(str_contains(serialize(session()->all()), $marker));
        self::assertFalse(session()->has('_old_input'));
        foreach (DB::table('sessions')->pluck('payload') as $stored) {
            $contents = app('encrypter')->decrypt(base64_decode($stored, true));
            self::assertFalse(str_contains($contents, $marker));
        }
        foreach (DB::table('cache')->get() as $row) {
            self::assertFalse(str_contains(serialize($row), $marker));
        }
        foreach (['visits', 'visit_symptoms', 'patient_health_profiles', 'consents', 'audit_logs'] as $table) {
            self::assertSame(0, DB::table($table)->count());
        }
        self::assertFalse($logged);
    }
}
