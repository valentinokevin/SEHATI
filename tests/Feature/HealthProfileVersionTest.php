<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\IdentitySerializedStartSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\PatientScenario;

final class HealthProfileVersionTest extends PatientScenario
{
    private const FIRST = '{"expected_version":0,"changes":{"allergies":[],"is_pregnant":false}}';

    protected function fixtures(): void
    {
        $this->screening(0, $this->kiosk);
    }

    private function command(string $payload = self::FIRST): array
    {
        return [...$this->graphs[0], $payload];
    }

    private function counts(int $versions, int $audits): void
    {
        self::assertSame($versions, DB::table('patient_health_profiles')->count());
        self::assertSame($audits, DB::table('audit_logs')->where('resource_type', 'patient_health_profile')->count());
    }

    public function test_versions_stale_before_noop_and_atomic_minimal_audit(): void
    {
        $b = $this->login($this->guardian);
        $this->send($b, self::COMMAND, $this->command())->assertForbidden();
        $b = $this->confirm($b);
        $this->send($b, self::COMMAND, $this->command())->assertExactJson(['changed' => true, 'version' => 1]);
        $first = DB::table('patient_health_profiles')->sole();
        self::assertNull($first->routine_medications);
        self::assertNull($first->is_postpartum);
        self::assertFalse($first->is_pregnant);
        self::assertSame('[]', $first->allergies);
        self::assertSame($this->guardian->id, $first->recorded_by_user_id);
        $this->send($b, self::COMMAND, $this->command())->assertStatus(409);
        $this->send($b, self::COMMAND, $this->command('{"expected_version":1,"changes":{"allergies":[]}}'))
            ->assertExactJson(['changed' => false, 'version' => 1]);
        $this->counts(1, 1);
        $this->send($b, self::COMMAND, $this->command('{"expected_version":1,"changes":{"allergies":null,"conditions":["hypertension"],"is_postpartum":true}}'))
            ->assertExactJson(['changed' => true, 'version' => 2]);
        $this->counts(2, 2);
        self::assertEquals($first, DB::table('patient_health_profiles')->where('version', 1)->sole());
        $latest = DB::table('patient_health_profiles')->where('version', 2)->sole();
        self::assertFalse($latest->is_pregnant);
        self::assertNull($latest->allergies);
        self::assertTrue($latest->is_postpartum);
        [$history, $logs] = DB::table('audit_logs')->orderBy('id')->get()
            ->partition(fn ($audit) => $audit->resource_type === 'history');
        $reauth = $history->sole();
        self::assertSame('HISTORY_REAUTH_CONFIRMED', $reauth->action);
        self::assertSame($this->guardian->id, $reauth->actor_user_id);
        $logs = $logs->values();
        foreach ([$first, $latest] as $i => $row) {
            $a = $logs[$i];
            self::assertSame($i ? 'HEALTH_PROFILE_REVISED' : 'HEALTH_PROFILE_CREATED', $a->action);
            self::assertSame('HUMAN', $a->actor_type);
            self::assertSame($this->guardian->id, $a->actor_user_id);
            self::assertSame((string) $row->id, $a->resource_id);
            self::assertEquals(['version' => $i + 1, 'capacity' => 'SELF'], json_decode($a->metadata, true));
        }
        $this->send($b, '/api/v1/patients', [])->assertStatus(501);
        $this->send($b, '/api/v1/visits', ['patient_id' => $this->profiles[0], 'kiosk_id' => $this->kiosk])->assertStatus(422);
        $id = DB::table('visits')->sole()->id;
        $this->send($b, "/api/v1/visits/$id/symptoms", [])->assertStatus(422);
        $this->send($b, "/api/v1/visits/$id/assistance", [])->assertUnprocessable();
        $this->send($b, $this->path().'/versions', [])->assertNotFound();
    }

    public function test_restricted_values_preserved_and_never_projected(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        // Storage-boundary sentinels only. No medical target is selected by the service.
        DB::table('patient_health_profiles')->insert(['patient_profile_id' => $this->profiles[0],
            'recorded_by_user_id' => $this->doctor->id, 'recorded_at' => now()->toIso8601String(),
            'version' => 1, 'oxygen_target_min' => '0.00', 'oxygen_target_max' => '100.00', 'context_notes' => 'PRIVATE_MARKER']);
        $this->send($b, self::COMMAND, $this->command('{"expected_version":1,"changes":{"special_conditions":[]}}'))->assertOk();
        $row = DB::table('patient_health_profiles')->where('version', 2)->sole();
        self::assertSame('PRIVATE_MARKER', $row->context_notes);
        self::assertSame('0.00', $row->oxygen_target_min);
        self::assertSame('100.00', $row->oxygen_target_max);
        $this->send($b, $this->path())->assertJsonMissingPath('data.health_profile.context_notes')
            ->assertJsonMissingPath('data.health_profile.oxygen_target_min')->assertJsonMissingPath('data.health_profile.oxygen_target_max');
    }

    public function test_self_only_and_exact_screening_authority(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $this->send($this->confirm($this->login($this->other)), self::COMMAND, $this->command())->assertForbidden();
        $this->send($this->login($this->kader), self::COMMAND, $this->command())->assertForbidden();
        $cmd = $this->command();
        $cmd[2] = (string) Str::uuid();
        $this->send($b, self::COMMAND, $cmd)->assertForbidden();
        $cmd = $this->command();
        $cmd[1] = (string) Str::uuid();
        $this->send($b, self::COMMAND, $cmd)->assertForbidden();
        $visit = DB::table('visits')->where('patient_profile_id', $this->profiles[0]);
        $visit->update(['status' => 'PENDING']);
        $this->send($b, self::COMMAND, $this->command())->assertForbidden();
        $visit->update(['status' => 'IN_PROGRESS']);
        $day = DB::table('kiosk_service_days')->where('kiosk_id', $this->kiosk);
        $day->update(['screening_enabled' => false]);
        $this->send($b, self::COMMAND, $this->command())->assertForbidden();
        $day->update(['screening_enabled' => true]);
        $c = DB::table('consents')->where('id', $this->graphs[0][2]);
        $original = (array) $c->sole();
        foreach ([['purpose' => 'IDENTITY'], ['purpose' => 'GUARDIAN', 'consenter_capacity' => 'GUARDIAN'],
            ['policy_version' => 'unknown'], ['consenter_user_id' => $this->other->id],
            ['actor_user_id' => $this->other->id], ['patient_profile_id' => $this->profiles[1]],
            ['visit_id' => null, 'accepted' => false], ['revoked_at' => now()->toIso8601String()],
            ['decided_at' => now()->addSecond()->toIso8601String()]] as $invalid) {
            $c->update($invalid);
            $this->send($b, self::COMMAND, $this->command())->assertForbidden();
            $c->update(array_intersect_key($original, $invalid));
        }
        DB::table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false]);
        $this->send($b, self::COMMAND, $this->command())->assertForbidden();
        $this->counts(0, 0);
    }

    public function test_failure_injection_at_parent_version_audit_and_final_session(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $phase = null;
        $hits = 0;
        DB::listen(function ($q) use (&$phase, &$hits, $b) {
            $match = match ($phase) {
                'parent' => str_contains($q->sql, 'from "patient_profiles"') && str_contains($q->sql, 'for no key update'),
                'version' => str_starts_with($q->sql, 'insert into "patient_health_profiles"'),
                'after-audit','session' => str_starts_with($q->sql, 'insert into "audit_logs"'),
                default => false,
            };
            if (! $match) {
                return;
            }
            $hits++;
            if ($phase === 'session') {
                DB::table('sessions')->where('id', $b['sid'])->delete();

                return;
            }
            throw new \RuntimeException('Injected rollback');
        });
        DB::connection()->beforeExecuting(function ($sql) use (&$phase, &$hits) {
            if ($phase === 'during-audit' && str_starts_with($sql, 'insert into "audit_logs"')) {
                $hits++;
                throw new \RuntimeException('Audit sink unavailable');
            }
        });
        foreach (['parent', 'version', 'during-audit', 'after-audit', 'session'] as $i => $point) {
            $phase = $point;
            try {
                $this->send($b, self::COMMAND, $this->command())->assertStatus($point === 'session' ? 401 : 500);
            } finally {
                $phase = null;
            }
            self::assertSame($i + 1, $hits);
            $this->counts(0, 0);
            self::assertTrue(DB::table('sessions')->where('id', $b['sid'])->exists());
        }
    }

    public function test_lost_advisory_lock_rolls_back_and_blocks_session_writeback(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $before = DB::table('sessions')->where('id', $b['sid'])->value('payload');
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'insert into "audit_logs"')) {
                $armed = false;
                DB::connection(IdentitySerializedStartSession::CONNECTION)->rollBack();
            }
        });
        $this->send($b, self::COMMAND, $this->command())->assertStatus(503);
        self::assertFalse($armed);
        $this->counts(0, 0);
        self::assertTrue($before === DB::table('sessions')->where('id', $b['sid'])->value('payload'));
    }

    public function test_response_failure_after_commit_has_one_winner_and_no_retry(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $this->send($b, self::COMMAND, $this->command(), ['HTTP_X_TEST_FAIL_RESPONSE' => 'yes'])->assertStatus(500);
        $this->counts(1, 1);
        $this->send($b, self::COMMAND, $this->command())->assertStatus(409);
        $this->counts(1, 1);
    }

    public function test_independent_unique_collision_and_bounded_lock_wait(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        $peer = $this->peer();
        $peer->beginTransaction();
        try {
            $peer->table('patient_profiles')->where('id', $this->profiles[0])->lockForUpdate()->first();
            $start = hrtime(true);
            $this->send($b, self::COMMAND, $this->command())->assertStatus(409);
            self::assertLessThan(8_000_000_000, hrtime(true) - $start);
        } finally {
            $peer->rollBack();
        }
        $this->counts(0, 0);
        $peer->statement("SET lock_timeout='500ms'");
        $winner = null;
        DB::listen(function ($q) use (&$winner, $peer) {
            if ($winner === null && str_contains($q->sql, 'from "patient_health_profiles"') && str_contains($q->sql, 'order by')) {
                $winner = $peer->table('patient_health_profiles')->insertGetId(['patient_profile_id' => $this->profiles[0],
                    'recorded_by_user_id' => $this->guardian->id, 'recorded_at' => now()->toIso8601String(), 'version' => 1]);
            }
        });
        $this->send($b,self::COMMAND,$this->command())->assertStatus(409);
        $this->counts(1,0);
        self::assertSame($winner,DB::table('patient_health_profiles')->sole()->id);
    }
}
