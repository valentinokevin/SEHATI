<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\{MeasurementScenario, ScreeningContention};

final class MeasurementRaceTest extends MeasurementScenario
{
    use ScreeningContention;

    private function technical(array $event, bool $second = false): array
    {
        return [['bearer' => $second ? $this->secondKey : $this->bearer], 'iot/measurements', $event];
    }

    public static function races(): iterable
    {
        foreach (['same' => 200, 'conflict' => 409, 'replacement' => 409, 'different' => 201,
            'pair' => 201, 'competing' => 409] as $race => $status) {
            yield $race => [$race, $status];
        }
    }

    #[DataProvider('races')]
    public function test_serialize(string $race, int $status): void
    {
        $this->ready();
        $a = $this->sample('systolic');
        $b = match ($race) {
            'same' => $a,
            'conflict' => ['value' => 99] + $a,
            'replacement' => $this->sample('systolic'),
            'different' => $this->sample('temperature'),
            'pair' => $this->sample('diastolic', ['acquisition_id' => $a['acquisition_id']]),
            'competing' => $this->sample('diastolic'),
        };
        self::assertSame([201, $status], $this->contend('kiosks', 'id', $this->kiosk,
            [$this->technical($a), $this->technical($b, true)]));
        $this->counts($status === 201 ? 2 : 1);
        self::assertSame('36.5000', DB::table('measurements')->where('id', $a['event_id'])->value('value'));
    }

    public static function stops(): iterable
    {
        foreach (['withdraw', 'cancel', 'handover'] as $action) {
            yield $action.' first' => [$action, true];
            yield $action.' last' => [$action, false];
        }
    }

    #[DataProvider('stops')]
    public function test_release(string $action, bool $first): void
    {
        $this->ready();
        $stop = match ($action) {
            'withdraw' => [$this->w, "screening/contexts/$this->id/withdraw", ['reason' => 'WITHDRAWN']],
            'cancel' => [$this->w, "visits/$this->visit/cancel", ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED']],
            'handover' => [$this->k, "kiosk-sessions/$this->id/handover", ['reason' => 'SESSION_LOST']],
        };
        $body = $this->sample();
        $request = $this->technical($body);
        self::assertSame($first ? [200, 409] : [201, 200], $this->contend('kiosks', 'id', $this->kiosk,
            $first ? [$stop, $request] : [$request, $stop]));
        $this->submit($body)->assertForbidden();
        self::assertSame('CANCELLED', DB::table('visits')->value('status'));
        $this->counts($first ? 0 : 1);
    }

    public function test_authority(): void
    {
        $this->ready();
        $request = $this->technical($this->sample());
        $id = (int) explode('|', $this->bearer)[0];
        self::assertSame([401], $this->contend('devices', 'id', $this->gateway, [$request],
            fn ($db) => $db->table('personal_access_tokens')->where('id', $id)->where('tokenable_id', $this->gateway)->delete()));
        $second = $this->technical($this->sample(), true);
        self::assertSame([403], $this->contend('devices', 'id', $this->gateway, [$second],
            fn ($db) => $db->table('devices')->where('id', $this->gateway)->update(['is_authorized' => false])));
        DB::table('devices')->where('id', $this->gateway)->update(['is_authorized' => true]);
        self::assertSame([403], $this->contend('kiosks', 'id', $this->kiosk, [$second],
            fn ($db) => $db->table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false])));
        $this->counts(0);
    }

    public function test_counter_and_lock_timeout(): void
    {
        $this->ready();
        $body = $this->sample();
        $peer = $this->peer();
        $peer->beginTransaction();
        try {
            $peer->selectOne('select pg_advisory_xact_lock(hashtext(?),hashtext(?))',
                ['sehati.identity.rate.v1', 'sehati:technical:device:'.$this->gateway]);
            $this->submit($body)->assertStatus(503);
        } finally {
            $peer->rollBack();
        }
        $peer->beginTransaction();
        try {
            $peer->table('visits')->where('id', $this->visit)->lockForUpdate()->first();
            $this->submit($body)->assertStatus(409);
            $this->counts(0);
        } finally {
            $peer->rollBack();
        }
        $this->submit($body)->assertCreated();
        $this->counts(1);
    }

    public function test_atomicity(): void
    {
        $this->ready();
        $body = $this->sample();
        $before = DB::table('audit_logs')->where('correlation_id', $this->id)->where('action', 'VISIT_STARTED')->sole();
        $state = null;
        DB::connection()->beforeExecuting(function ($sql, $bindings) use (&$state, $before) {
            if ($state === null && str_starts_with($sql, 'insert into "audit_logs"') && in_array('MEASUREMENT_RECORDED', $bindings, true)) {
                try {
                    DB::table('audit_logs')->insert((array) $before);
                } catch (\PDOException $e) {
                    $state = $e->errorInfo[0];
                    throw $e;
                }
            }
        });
        $this->submit($body)->assertStatus(409);
        self::assertSame('23505', $state);
        $this->counts(0);
        $stage = 0;
        DB::listen(function ($q) use (&$stage) {
            if (str_starts_with($q->sql, 'insert into "audit_logs"') && in_array('MEASUREMENT_RECORDED', $q->bindings, true)) {
                if (++$stage === 1) {
                    throw new \RuntimeException('CANARY');
                }
                DB::afterCommit(fn () => throw new \RuntimeException('CANARY'));
            }
        });
        $this->submit($body)->assertStatus(503);
        $this->counts(0);
        $this->submit($body)->assertStatus(503);
        $this->counts(1);
        $this->submit($body)->assertOk()->assertJsonPath('data.status', 'duplicate');
        $this->counts(1);
    }

    public function test_cross_visit(): void
    {
        $this->ready();
        $old = $this->sample('systolic');
        $this->submit($old)->assertCreated();
        $this->send($this->w, $this->endpoint('cancel'), ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED'])->assertOk();
        $this->travel(61)->seconds();
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), ['context_id' => $this->id, 'expected_version' => 1])->assertOk();
        DB::table('visits')->where('id', $this->visit)->update(['managed_measurements' => false]);
        $new = $this->sample('diastolic', ['acquisition_id' => $old['acquisition_id']]);
        self::assertSame([403, 403], $this->contend('kiosks', 'id', $this->kiosk,
            [$this->technical($new), $this->technical($old, true)]));
        $this->counts(1);
        self::assertSame($old['visit_id'], DB::table('measurements')->value('visit_id'));
        $this->submit($this->sample('diastolic'))->assertCreated();
        $this->counts(2);
    }

    public function test_read_revocation(): void
    {
        $this->ready();
        $this->submit($this->sample())->assertCreated();
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
        $read = [$this->login($this->doctor), "visits/$this->visit/measurements", null];
        self::assertSame([403], $this->contend('kiosks', 'id', $this->kiosk, [$read],
            fn ($db) => $db->table('doctor_profiles')->where('user_id', $this->doctor->id)->update(['is_active' => false])));
        $this->counts(1);
    }
}
