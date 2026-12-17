<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\{Artisan, DB};
use Illuminate\Support\Str;
use Tests\Support\{MeasurementScenario, ScreeningContention};

final class MeasurementWorkflowTest extends MeasurementScenario
{
    use ScreeningContention;

    private function open(string $group, ?string $id = null): array
    {
        return $this->send($this->w, $this->endpoint('measurement-attempts'), [
            'request_id' => $id ?? (string) Str::uuid(), 'group' => $group, 'device_id' => $this->gateway,
        ])->assertOk()->json('data');
    }

    public function test_immutable_lineage_duplicate_delivery_and_pair_consistency(): void
    {
        $this->ready(true);
        $this->submit($this->sample())->assertStatus(409);
        $first = $this->open('BLOOD_PRESSURE');
        self::assertSame($first, $this->open('BLOOD_PRESSURE', $first['attempt_id']));
        $failure = $this->sample('systolic', ['acquisition_id' => $first['attempt_id'],
            'retry_attempt_id' => $first['attempt_id'], 'value' => null, 'quality' => 'RETRY_REQUIRED', 'error_code' => 'DEVICE_ERROR']);
        $this->submit($failure)->assertCreated();
        $this->submit($failure)->assertOk()->assertJsonPath('data.status', 'duplicate');
        $second = $this->open('BLOOD_PRESSURE');
        self::assertSame(1, $second['number']);
        $fields = ['acquisition_id' => $second['attempt_id'], 'retry_attempt_id' => $second['attempt_id']];
        $this->submit($this->sample('diastolic', ['acquisition_id' => $first['attempt_id']] + $fields))->assertStatus(409);
        $this->submit($this->sample('diastolic', $fields))->assertCreated();
        $this->submit($this->sample('systolic', ['value' => 190] + $fields))->assertCreated();
        $this->send($this->w, $this->endpoint('validation'))->assertOk()
            ->assertJsonPath('data.attempts.0.state', 'SUCCEEDED')->assertJsonPath('data.valid', ['SBP','DBP']);
        self::assertSame($failure['event_id'], DB::table('measurements')->where('parameter', 'systolic')->where('quality', 'VALID')->value('prior_event_id'));
        $this->send($this->w, $this->endpoint('measurement-attempts'), ['request_id' => (string) Str::uuid(),
            'group' => 'BLOOD_PRESSURE', 'device_id' => $this->gateway])->assertStatus(409);
        $this->counts(3);
    }

    public function test_silent_timeout_exhaustion_manual_and_assistance(): void
    {
        $this->ready(true);
        foreach (range(0, 2) as $number) {
            $attempt = $this->open('temperature');
            self::assertSame($number, $attempt['number']);
            $late = $this->sample('temperature', ['retry_attempt_id' => $attempt['attempt_id']]);
            $this->travel(30)->seconds();
            $this->submit($late)->assertStatus(409);
            self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));
            self::assertSame('TIMED_OUT', DB::table('measurement_retry_attempts')->where('id', $attempt['attempt_id'])->value('status'));
        }
        $this->send($this->w, $this->endpoint('validation'))->assertOk()->assertJsonPath('data.unavailable', ['TEMPERATURE']);
        $list = self::BASE."kiosks/$this->kiosk/assistance";
        $id = $this->send($this->k, $list)->assertOk()->assertJsonPath('data.requests.0.reason', 'MEASUREMENT_EXHAUSTED')
            ->json('data.requests.0.id');
        $this->send($this->k, $list, ['request_id' => $id, 'action' => 'RESOLVE'])->assertStatus(409);
        $this->send($this->k, $list, ['request_id' => $id, 'action' => 'ACKNOWLEDGE'])->assertOk()->assertJsonPath('data.status', 'ACKNOWLEDGED');
        $manual = ['request_id' => (string) Str::uuid(), 'group' => 'temperature', 'reason' => 'SENSOR_EXHAUSTED', 'values' => ['temperature' => '36.70']];
        $this->send($this->w, $this->endpoint('manual-measurements'), $manual)->assertForbidden();
        $this->send($this->k, $this->endpoint('manual-measurements'), $manual)->assertCreated();
        $this->send($this->k, $this->endpoint('manual-measurements'), $manual)->assertOk()->assertJsonPath('data.status', 'duplicate');
        self::assertSame(DB::table('measurements')->where('quality','UNAVAILABLE')->value('id'),
            DB::table('measurements')->where('source','MANUAL')->value('prior_event_id'));
        $this->send($this->w, $this->endpoint('measurements'))->assertOk()->assertJsonPath('data.valid', ['TEMPERATURE']);
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($this->k, $list, ['request_id' => $id, 'action' => 'RESOLVE'])->assertOk()->assertJsonPath('data.status', 'RESOLVED');
        self::assertSame(2, DB::table('measurements')->count());
    }

    public function test_assistance_at_pending_visit_without_sensor(): void
    {
        $this->accept();
        $body = ['request_id' => (string) Str::uuid(), 'reason' => 'REQUEST_KADER'];
        $this->send($this->login($this->other), $this->endpoint('assistance'), $body)->assertForbidden();
        $this->send($this->w, $this->endpoint('assistance'), $body)->assertOk()->assertJsonPath('data.status', 'REQUESTED');
        $this->send($this->w, $this->endpoint('assistance'), $body)->assertOk();
        self::assertSame(1, DB::table('assistance_requests')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'ASSISTANCE_REQUESTED')->count());
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
    }

    public function test_assistance_status_and_shared_concurrent_request_boundary(): void
    {
        $this->accept();
        $uri = $this->endpoint('assistance');
        $first = ['reason' => 'REQUEST_KADER', 'request_id' => (string) Str::uuid()];
        $second = ['reason' => 'REQUEST_KADER', 'request_id' => (string) Str::uuid()];
        $this->send($this->w, $uri, ['action' => 'STATUS', 'reason' => 'REQUEST_KADER'])->assertUnprocessable();
        $this->send($this->w, $uri, ['action' => 'STATUS', 'request_id' => null])->assertUnprocessable();
        $this->send($this->w, $uri, ['action' => 'STATUS'])->assertOk()->assertJsonPath('data.active', null);
        $result = $this->contend('kiosks', 'id', $this->kiosk, [[$this->w, substr($uri, strlen(self::BASE)), $first],
            [$this->k, substr($uri, strlen(self::BASE)), $second]]);
        sort($result);
        self::assertSame([200, 409], $result);
        $id = DB::table('assistance_requests')->sole()->id;
        $lookup = ['action' => 'STATUS', 'request_id' => $id];
        $this->send($this->login($this->other), $uri, $lookup)->assertForbidden();
        $this->send($this->login($this->guardian), $uri, $lookup)->assertForbidden();
        $this->send($this->w, $uri, $lookup, ['HTTP_X_CSRF_TOKEN' => 'invalid'])->assertStatus(419);
        $this->send($this->w, $uri, $lookup)->assertOk()->assertJsonPath('data.exact.id', $id)
            ->assertJsonPath('data.active', null)->assertHeader('Cache-Control', 'no-store, private');
        $this->send($this->w, $uri, ['action' => 'STATUS', 'request_id' => (string) Str::uuid()])
            ->assertOk()->assertJsonPath('data.exact', null)->assertJsonPath('data.active.id', $id);
        $inbox = "kiosks/$this->kiosk/assistance";
        $otherStaffSession = $this->login($this->kader);
        self::assertSame([200, 200], $this->contend('kiosks', 'id', $this->kiosk, [
            [$this->k, $inbox, ['request_id' => $id, 'action' => 'ACKNOWLEDGE']],
            [$otherStaffSession, $inbox, ['request_id' => $id, 'action' => 'RESOLVE']],
        ]));
        $this->send($this->w, $uri, $lookup)->assertOk()->assertJsonPath('data.exact.status', 'RESOLVED');
        $this->send($this->w, $uri, ['action' => 'STATUS'])->assertOk()->assertJsonPath('data.active', null);
        self::assertSame(1, DB::table('assistance_requests')->count());
        self::assertSame(3, DB::table('audit_logs')->where('resource_id', $id)->count());
        $this->send($this->w, $uri, ['reason' => 'REQUEST_KADER', 'request_id' => (string) Str::uuid()])->assertOk();
    }

    public function test_assistance_without_routine_consent_and_atomic_audit_rollback(): void
    {
        $this->accept();
        DB::table('consents')->where('visit_id', $this->visit)->where('purpose', 'SCREENING')->delete();
        DB::table('kiosk_service_days')->where('kiosk_id', $this->kiosk)->update(['screening_enabled' => false]);
        $fail = true;
        DB::listen(static function ($query) use (&$fail): void {
            if ($fail && str_starts_with($query->sql, 'insert into "audit_logs"')
                && in_array('ASSISTANCE_REQUESTED', $query->bindings, true)) {
                throw new \RuntimeException('Synthetic assistance audit failure');
            }
        });
        $uri = $this->endpoint('assistance');
        $id = (string) Str::uuid();
        $body = ['reason' => 'REQUEST_KADER', 'request_id' => $id];
        $this->send($this->w, $uri, $body)->assertStatus(503);
        self::assertSame(0, DB::table('assistance_requests')->count());
        self::assertSame(0, DB::table('audit_logs')->where('resource_id', $id)->count());
        $fail = false;
        $this->send($this->w, $uri, $body)->assertOk();
        $this->send($this->k, $uri, $body)->assertStatus(409);
        $this->send($this->w, $uri, $body)->assertOk();
        self::assertSame('PENDING', DB::table('visits')->where('id', $this->visit)->value('status'));
        self::assertSame(0, DB::table('ews_assessments')->count());
        self::assertSame(1, DB::table('audit_logs')->where('resource_id', $id)->count());
    }

    public function test_assistance_lifecycle_lock_queue_in_both_orders(): void
    {
        $this->accept();
        $uri = "kiosks/$this->kiosk/assistance";
        $second = $this->login($this->kader);
        foreach ([true, false] as $acknowledgeFirst) {
            $id = (string) Str::uuid();
            $this->send($this->w, $this->endpoint('assistance'), ['request_id' => $id, 'reason' => 'REQUEST_KADER'])->assertOk();
            $acknowledge = ['request_id' => $id, 'action' => 'ACKNOWLEDGE'];
            $resolve = ['request_id' => $id, 'action' => 'RESOLVE'];
            $ordered = $acknowledgeFirst ? [$acknowledge, $resolve] : [$resolve, $acknowledge];
            self::assertSame($acknowledgeFirst ? [200, 200] : [409, 200], $this->contend('kiosks', 'id', $this->kiosk, [
                [$this->k, $uri, $ordered[0]], [$second, $uri, $ordered[1]],
            ], verifyQueue: true));

            $audits = fn (string $action) => DB::table('audit_logs')->where('resource_id', $id)->where('action', $action)->count();
            self::assertSame(1, $audits('ASSISTANCE_ACKNOWLEDGED'));
            self::assertSame((int) $acknowledgeFirst, $audits('ASSISTANCE_RESOLVED'));
            if (!$acknowledgeFirst) {
                $this->send($this->k, self::BASE.$uri, $resolve)->assertOk()->assertJsonPath('data.status', 'RESOLVED');
            }
            self::assertSame(1, $audits('ASSISTANCE_RESOLVED'));
        }
    }

    public function test_concurrent_initial_attempts_are_serialized(): void
    {
        $this->ready(true);
        $uri = "visits/$this->visit/measurement-attempts";
        $body = ['request_id' => (string) Str::uuid(), 'group' => 'temperature', 'device_id' => $this->gateway];
        $result = $this->contend('kiosks', 'id', $this->kiosk, [[$this->w, $uri, $body],
            [$this->k, $uri, ['request_id' => (string) Str::uuid()] + $body]]);
        self::assertSame([200,409], $result);
        self::assertSame(1, DB::table('measurement_retry_attempts')->count());
    }

    public function test_partial_pair_deadline_and_manual_pair_recovery(): void
    {
        $this->ready(true);
        $group = 'PULSE_OXIMETER';
        $attempt = $this->open($group);
        $fields = ['acquisition_id' => $attempt['attempt_id'], 'retry_attempt_id' => $attempt['attempt_id']];
        $this->travel(29)->seconds();
        self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));
        $this->submit($this->sample('spo2', ['value' => 97] + $fields))->assertCreated();
        $this->travel(1)->seconds();
        $this->submit($this->sample('pulse', $fields))->assertStatus(409);
        self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));

        foreach ([1, 2] as $number) {
            $retry = $this->open($group);
            self::assertSame($number, $retry['number']);
            $fields = ['acquisition_id' => $retry['attempt_id'], 'retry_attempt_id' => $retry['attempt_id']];
            $this->submit($this->sample('pulse', ['quality' => 'RETRY_REQUIRED', 'value' => null, 'error_code' => 'POOR_SIGNAL'] + $fields))->assertCreated();
        }
        $this->send($this->w, $this->endpoint('measurement-attempts'), ['request_id' => (string) Str::uuid(),
            'group' => $group, 'device_id' => $this->gateway])->assertStatus(409);
        $this->send($this->w, $this->endpoint('validation'))->assertOk()->assertJsonPath('data.unavailable', ['SPO2','PULSE']);
        $manual = ['request_id' => (string) Str::uuid(), 'group' => $group, 'reason' => 'SENSOR_EXHAUSTED'];
        $this->send($this->k, $this->endpoint('manual-measurements'), $manual + ['values' => ['pulse' => '70']])->assertUnprocessable();
        $this->send($this->k, $this->endpoint('manual-measurements'), $manual + ['values' => ['pulse' => '70','spo2' => '95']])->assertCreated();
        $this->send($this->w, $this->endpoint('validation'))->assertOk()->assertJsonPath('data.valid', ['SPO2','PULSE'])
            ->assertJsonPath('data.incomplete_acquisitions', []);
        self::assertSame(1, DB::table('assistance_requests')->count());
        self::assertSame(7, DB::table('measurements')->count());
    }

    public function test_managed_pair_suppresses_mixed_and_failed_lineage_heads(): void
    {
        $this->ready(true);
        $first = $this->open('PULSE_OXIMETER');
        $fields = ['acquisition_id' => $first['attempt_id'], 'retry_attempt_id' => $first['attempt_id']];
        $this->submit($this->sample('spo2', ['value' => 97] + $fields))->assertCreated();
        $read = fn () => $this->send($this->w, $this->endpoint('measurements'))->assertOk()
            ->assertJsonPath('data.valid', [])->assertJsonPath('data.incomplete_acquisitions', ['PULSE_OXIMETER']);
        $read()->assertJsonPath('data.measurements', []);
        $this->submit($this->sample('pulse', ['quality' => 'RETRY_REQUIRED', 'value' => null, 'error_code' => 'POOR_SIGNAL'] + $fields))->assertCreated();
        $read()->assertJsonCount(1, 'data.measurements')->assertJsonPath('data.measurements.0.value', null);
        $retry = $this->open('PULSE_OXIMETER');
        $fields = ['acquisition_id' => $retry['attempt_id'], 'retry_attempt_id' => $retry['attempt_id']];
        $pulse = $this->sample('pulse', ['value' => 68] + $fields);
        $this->submit($pulse)->assertCreated();
        $read()->assertJsonPath('data.measurements', []);
        $this->travel(30)->seconds();
        self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));
        $read()->assertJsonPath('data.measurements', []);
        $final = $this->open('PULSE_OXIMETER');
        $fields = ['acquisition_id' => $final['attempt_id'], 'retry_attempt_id' => $final['attempt_id']];
        $this->submit($this->sample('pulse', $fields))->assertCreated();
        $this->submit($this->sample('spo2', ['value' => 96] + $fields))->assertCreated();
        $this->send($this->w, $this->endpoint('measurements'))->assertOk()->assertJsonPath('data.valid', ['SPO2','PULSE'])
            ->assertJsonCount(2, 'data.measurements')->assertJsonPath('data.measurements.0.value', '96.0000');
        self::assertSame(5, DB::table('measurements')->count());
    }

    public static function invalidations(): iterable
    {
        yield 'withdrawal' => [true];
        yield 'cancellation' => [false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidations')]
    public function test_screening_end_cancels_open_attempts(bool $withdraw): void
    {
        $this->ready(true);
        $attempt = $this->open('PULSE_OXIMETER');
        $fields = ['acquisition_id' => $attempt['attempt_id'], 'retry_attempt_id' => $attempt['attempt_id']];
        $prior = $this->sample('spo2', ['value' => 97] + $fields);
        $this->submit($prior)->assertCreated();
        $this->travel(30)->seconds();
        $this->send($this->w, $withdraw ? $this->withdraw() : $this->endpoint('cancel'),
            $withdraw ? ['reason' => 'WITHDRAWN'] : ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED'])->assertOk();
        self::assertSame('CANCELLED', DB::table('measurement_retry_attempts')->where('id', $attempt['attempt_id'])->value('status'));
        self::assertSame(1, DB::table('audit_logs')->where('resource_id', $attempt['attempt_id'])
            ->where('action', 'MEASUREMENT_ATTEMPT_CANCELLED')->where('actor_user_id', $this->guardian->id)->count());
        $this->submit($prior)->assertForbidden();
        $this->submit($this->sample('pulse', $fields))->assertForbidden();
        self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));
        $this->counts(1);
        self::assertSame(0, DB::table('assistance_requests')->count());
    }

    public static function deadlineOrders(): iterable
    {
        yield 'accepted before deadline' => [true];
        yield 'timeout wins at deadline' => [false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('deadlineOrders')]
    public function test_timeout_contends_with_ingestion_on_device_lock(bool $ingestionWins): void
    {
        $this->ready(true);
        for ($i = 0; $i < 2; $i++) {
            $attempt = $this->open('temperature');
            $this->submit($this->sample('temperature', ['retry_attempt_id' => $attempt['attempt_id'],
                'quality' => 'RETRY_REQUIRED', 'value' => null, 'error_code' => 'DEVICE_ERROR']))->assertCreated();
        }
        $last = $this->open('temperature');
        $body = $this->sample('temperature', ['retry_attempt_id' => $last['attempt_id']]);
        $this->travel(29)->seconds();
        $ingest = [['bearer' => $this->bearer], 'iot/measurements', $body, 0, $ingestionWins ? 0 : 1];
        $timeout = [[], '__test_measurement_timeouts', null, 0, 1];
        $result = $this->contend('devices', 'id', $this->gateway, $ingestionWins ? [$ingest, $timeout] : [$timeout, $ingest]);
        self::assertSame($ingestionWins ? [201, 0] : [0, 409], $result);
        $state = $ingestionWins ? 'SUCCEEDED' : 'TIMED_OUT';
        self::assertSame($state, DB::table('measurement_retry_attempts')->where('id', $last['attempt_id'])->value('status'));
        $this->travel(1)->seconds();
        self::assertSame(0, Artisan::call('sehati:measurement-timeouts'));
        $this->submit($body)->assertStatus($ingestionWins ? 200 : 409);
        self::assertSame(3, DB::table('measurements')->count());
        self::assertSame($ingestionWins ? 0 : 1, DB::table('measurements')->where('quality', 'UNAVAILABLE')->count());
        self::assertSame($ingestionWins ? 0 : 1, DB::table('assistance_requests')->count());
        self::assertSame($ingestionWins ? 0 : 1, DB::table('audit_logs')->where('action', 'ASSISTANCE_REQUESTED')->count());
        self::assertSame($ingestionWins ? 3 : 2, DB::table('audit_logs')->where('action', 'MEASUREMENT_RECORDED')->count());
        self::assertSame(['MEASUREMENT_ATTEMPT_OPENED', 'MEASUREMENT_ATTEMPT_'.$state],
            DB::table('audit_logs')->where('resource_id', $last['attempt_id'])->orderBy('id')->pluck('action')->sort()->values()->all());
    }
}
