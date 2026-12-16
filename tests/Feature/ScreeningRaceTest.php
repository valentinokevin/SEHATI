<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\IdentitySerializedStartSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\ScreeningScenario;

final class ScreeningRaceTest extends ScreeningScenario
{
    private int $second;

    protected function fixtures(): void
    {
        $this->second = $this->makeKiosk();
    }

    /** Wait for a real blocked backend. No session data is written to argv or files. */
    private function contend(string $table, string $column, mixed $id, array $requests, ?\Closure $during = null): array
    {
        self::assertSame(0, DB::transactionLevel());
        $peer = $this->peer();
        $workers = [];
        $peer->beginTransaction();
        try {
            self::assertNotNull($peer->table($table)->where($column, $id)->lockForUpdate()->first());
            foreach ($requests as $request) {
                [$b,$uri,$body] = $request;
                $worker = new Process([PHP_BINARY, base_path('tests/Support/screening_worker.php')], base_path());
                $workers[] = $worker;
                $worker->setInput(json_encode(['cookie' => $b['cookie'], 'csrf' => $b['csrf'], 'uri' => self::BASE.$uri, 'body' => $body,
                    'at' => now()->timestamp, 'advance' => $request[3] ?? 0], JSON_THROW_ON_ERROR));
                $worker->setTimeout(15)->start();
                $deadline = hrtime(true) + 6_000_000_000;
                $blocked = false;
                while ($worker->isRunning() && hrtime(true) < $deadline) {
                    $pid = (int) $worker->getOutput();
                    if ($pid > 0 && DB::selectOne('select cardinality(pg_blocking_pids(?))>0 as waiting', [$pid])->waiting) {
                        $blocked = true;
                        break;
                    }
                    usleep(10000);
                }
                self::assertTrue($blocked);
            }
            if ($during) {
                $during($peer);
            }
            $peer->commit();

            return array_map(function ($worker) {
                self::assertSame(0, $worker->wait());

                return (int) explode("\n", $worker->getOutput())[1];
            }, $workers);
        } finally {
            if ($peer->transactionLevel()) {
                $peer->rollBack();
            }
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->wait();
                }
            }
        }
    }

    public function test_occupancy(): void
    {
        $path = 'identity/contexts';
        $args = $this->reserve($this->kiosk);
        $results = $this->contend('kiosks', 'id', $this->kiosk, [[$this->login($this->kader), $path, $args], [$this->login($this->kader), $path, $args]]);
        sort($results);
        self::assertSame([201, 409], $results);
        self::assertSame(1, DB::table('kiosk_sessions')->whereNull('closed_at')->count());
    }

    public function test_cross_kiosk(): void
    {
        $this->begin();
        $w2 = $this->login($this->guardian);
        $x = $this->verifySelf($this->k, $this->w, $this->kiosk);
        $y = $this->verifySelf($this->login($this->kader), $w2, $this->second);
        self::assertSame(2, DB::table('kiosk_sessions')->whereNull('patient_profile_id')->count());
        $path = 'identity/patients/confirm';
        $input = ['patient_id' => $this->profiles[0], 'confirmed' => true];
        $results = $this->contend('patient_profiles', 'id', $this->profiles[0], [[$this->w, $path, $x + $input], [$w2, $path, $y + $input]]);
        sort($results);
        self::assertSame([200, 409], $results);
        self::assertSame(1, DB::table('kiosk_sessions')->whereNotNull('patient_profile_id')->count());
        self::assertSame(1, DB::table('identity_verifications')->whereNotNull('consumed_at')->count());
    }

    public function test_duplicate(): void
    {
        $this->context();
        $result = $this->contend('kiosks', 'id', $this->kiosk, [[$this->w, 'visits', $this->decision]], function () {
            $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        });
        self::assertSame([201], $result);
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        self::assertSame(1, DB::table('visits')->count());
        self::assertSame(1, DB::table('consents')->where('purpose', 'SCREENING')->count());
    }

    public function test_decision_withdrawal(): void
    {
        $this->context();
        $fresh = $this->login($this->guardian);
        $results = $this->contend('kiosks', 'id', $this->kiosk, [[$this->w, 'visits', $this->decision],
            [$fresh, "screening/contexts/$this->id/withdraw", ['reason' => 'WITHDRAWN']]]);
        self::assertSame([201, 200], $results);
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
        self::assertNotNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
        self::assertFalse(DB::table('kiosk_sessions')->whereNull('closed_at')->exists());
    }

    public function test_loss(): void
    {
        $this->context();
        $result = $this->contend('kader_assignments', 'kiosk_id', $this->kiosk, [[$this->w, 'visits', $this->decision]], function ($peer) {
            $peer->table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false]);
        });
        self::assertSame([403], $result);
        self::assertSame(0, DB::table('visits')->count());
    }

    public function test_deadline(): void
    {
        $this->source();
        $code = $this->code($this->identity['context_id']);
        $input = $this->bindBody($this->identity['context_id']) + ['binding_code' => $code];
        $result = $this->contend('kiosks', 'id', $this->kiosk, [[$this->w, 'screening/contexts', $input, 300]]);
        self::assertSame([403], $result);
        self::assertNull(DB::table('kiosk_sessions')->sole()->closed_at);
        $this->travelTo(Carbon::parse('2026-12-14T11:59:59+07:00'));
        self::assertSame([409], $this->contend('kiosks', 'id', $this->second, [[$this->login($this->kader), 'identity/contexts', $this->reserve($this->second), 1]]));
    }

    public function test_timeout(): void
    {
        $this->context();
        $peer = $this->peer();
        $peer->beginTransaction();
        try {
            $peer->table('kiosks')->where('id', $this->kiosk)->lockForUpdate()->first();
            $t = hrtime(true);
            $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
            $seconds = (hrtime(true) - $t) / 1e9;
            self::assertGreaterThanOrEqual(2.9, $seconds);
            self::assertLessThan(7, $seconds);
            self::assertSame(0, DB::table('visits')->count());
        } finally {
            $peer->rollBack();
        }
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(201);
    }

    public function test_transfer_rollback(): void
    {
        $this->source();
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'insert into "kiosk_sessions"')) {
                $armed = false;
                throw new \RuntimeException('Injected after destination insert');
            }
        });
        $input = $this->bindBody($this->identity['context_id']);
        $this->send($this->w, self::BASE.'screening/contexts', $input)->assertStatus(503);
        self::assertFalse($armed);
        self::assertNull(DB::table('kiosk_sessions')->sole()->closed_at);
        self::assertNotNull(DB::table('identity_verifications')->sole()->consumed_at);
        self::assertSame(0, DB::table('audit_logs')->where('action', 'SCREENING_HANDOVER')->count());
        $this->send($this->w, self::BASE.'screening/contexts', $input)->assertOk();
    }

    public function test_atomic_failure(): void
    {
        $this->context();
        $stage = null;
        DB::listen(function ($q) use (&$stage) {
            if ($stage && str_starts_with($q->sql, 'insert into "'.$stage.'"')) {
                $stage = null;
                throw new \RuntimeException('Injected rollback');
            }
        });
        foreach (['visits', 'audit_logs', 'visit_symptoms'] as $point) {
            $stage = $point;
            $r = $this->send($this->w, self::BASE.'visits', $this->decision + ['answers' => ['severity' => 'MILD']])->assertStatus(503);
            self::assertSame(['message'], array_keys($r->json()));
            self::assertNull($stage);
            self::assertSame(0, DB::table('visits')->count());
            self::assertSame(0, DB::table('consents')->where('purpose', 'SCREENING')->count());
            self::assertSame(0, DB::table('visit_symptoms')->count());
            self::assertNull(DB::table('kiosk_sessions')->whereNull('closed_at')->sole()->visit_id);
        }
        $this->visit = $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(201)->json('data.visit_id');
        $stage = 'audit_logs';
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(503);
        self::assertSame(0, DB::table('patient_health_profiles')->count());
        $stage = 'audit_logs';
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertStatus(503);
        self::assertNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
        self::assertSame('PENDING', DB::table('visits')->sole()->status);
    }

    public function test_session_lock(): void
    {
        $this->context();
        $before = DB::table('sessions')->where('id', $this->w['sid'])->value('payload');
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'insert into "visits"')) {
                $armed = false;
                DB::connection(IdentitySerializedStartSession::CONNECTION)->rollBack();
            }
        });
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(503);
        self::assertFalse($armed);
        self::assertTrue($before === DB::table('sessions')->where('id', $this->w['sid'])->value('payload'));
        self::assertSame(0, DB::table('visits')->count());
    }

    public function test_after_commit(): void
    {
        $this->context();
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'insert into "visits"')) {
                $armed = false;
                DB::afterCommit(fn () => throw new \RuntimeException('Injected post-commit failure'));
            }
        });
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(503);
        self::assertFalse($armed);
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        self::assertSame(1, DB::table('visits')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'VISIT_PENDING')->count());
    }

    public function test_concurrent_activation(): void
    {
        DB::table('kiosks')->where('id', $this->kiosk)->update(['status' => 'INACTIVE']);
        $path = "kiosks/$this->kiosk/activate";
        $first = $this->login($this->kader);
        $second = $this->login($this->kader);
        self::assertTrue($first['sid'] !== $second['sid']);
        $results = $this->contend('kiosks', 'id', $this->kiosk, [
            [$first, $path, ['confirmed' => true]], [$second, $path, ['confirmed' => true]],
        ]);
        sort($results);
        self::assertSame([200, 409], $results);
        self::assertSame('ACTIVE', DB::table('kiosks')->where('id', $this->kiosk)->sole()->status);
        $event = DB::table('audit_logs')->where('action', 'KIOSK_ACTIVATED')->sole();
        self::assertSame([(string) $this->kiosk, $this->kader->id], [$event->resource_id, $event->actor_user_id]);
        self::assertSame(0, DB::table('kiosk_sessions')->count());
    }

    public function test_reverse_withdrawal(): void
    {
        $this->context();
        $fresh = $this->login($this->guardian);
        $results = $this->contend('kiosks', 'id', $this->kiosk, [
            [$fresh, "screening/contexts/$this->id/withdraw", ['reason' => 'WITHDRAWN']], [$this->w, 'visits', $this->decision],
        ]);
        self::assertSame([409, 201], $results);
        self::assertSame('PENDING', DB::table('visits')->sole()->status);
        self::assertNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
        $this->send($fresh, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
    }

    public function test_reservation_deadline(): void
    {
        $this->source();
        $this->travel(800)->seconds();
        $fresh = $this->login($this->guardian);
        $id = $this->identity['context_id'];
        $input = $this->bindBody($id) + ['binding_code' => $this->code($id)];
        // Fresh browser and code remain live. Only the source verification expires during this observed wait.
        $results = $this->contend('kiosks', 'id', $this->kiosk, [[$fresh, 'screening/contexts', $input, 100]]);
        self::assertSame([409], $results);
        self::assertSame($id, DB::table('kiosk_sessions')->sole()->id);
        self::assertNull(DB::table('kiosk_sessions')->sole()->closed_at);
        self::assertFalse(DB::table('audit_logs')->where('action', 'SCREENING_TRANSFERRED')->exists());
    }

    public function test_profile_change_during_wait(): void
    {
        $this->accept();
        $result = $this->contend('patient_profiles', 'id', $this->profiles[0], [[$this->w, "visits/$this->visit/start", $this->initial()]], function ($peer) {
            $peer->table('patient_health_profiles')->insert(['patient_profile_id' => $this->profiles[0], 'version' => 1,
                'recorded_by_user_id' => $this->guardian->id, 'recorded_at' => now(), 'is_pregnant' => false, 'is_postpartum' => false, 'special_conditions' => '[]']);
        });
        self::assertSame([409], $result);
        self::assertSame('PENDING', DB::table('visits')->sole()->status);
        $id = DB::table('patient_health_profiles')->sole()->id;
        $this->send($this->w, self::BASE.'screening/context')->assertOk()->assertJsonPath('data.allowed_actions.4', 'START_VISIT');
        $this->send($this->w, $this->endpoint('start'), ['context_id' => $this->id, 'expected_version' => 1])->assertOk()->assertJsonPath('data.plan.snapshot_id', $id);
    }

    public function test_audit_insert_rejection(): void
    {
        $this->context();
        $row = DB::table('audit_logs')->where('correlation_id', $this->id)->where('action', 'SCREENING_TRANSFERRED')->sole();
        $before = DB::table('audit_logs')->count();
        $armed = true;
        $sqlState = null;
        DB::connection()->beforeExecuting(function ($sql, $bindings) use (&$armed, &$sqlState, $row) {
            if ($armed && str_starts_with($sql, 'insert into "audit_logs"') && in_array('VISIT_PENDING', $bindings, true)) {
                $armed = false;
                // Deliberately reject an audit insert against an existing fixture-owned PK.
                try {
                    DB::table('audit_logs')->insert((array) $row);
                } catch (\PDOException $e) {
                    $sqlState = $e->errorInfo[0];
                    throw $e;
                }
            }
        });
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        self::assertSame('23505', $sqlState);
        self::assertSame($before, DB::table('audit_logs')->count());
        self::assertSame(0, DB::table('visits')->count());
        self::assertSame(0, DB::table('consents')->where('purpose', 'SCREENING')->count());
        self::assertNull(DB::table('kiosk_sessions')->whereNull('closed_at')->sole()->visit_id);
        $this->send($this->w,self::BASE.'visits',$this->decision)->assertStatus(201);
    }
}
