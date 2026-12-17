<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\MeasurementScenario;

final class MeasurementTest extends MeasurementScenario
{
    private array $devices = [];

    protected function fixtures(): void
    {
        parent::fixtures();
        $this->devices['PULSE_OXIMETER'] = [$this->sensor, $this->sensorKey];
        foreach (['BLOOD_PRESSURE', 'THERMOMETER', 'SCALE'] as $family) {
            $id = \Database\Factories\DeviceFactory::new()->create(['kiosk_id' => $this->kiosk, 'device_type' => $family,
                'status' => 'READY', 'is_authorized' => true])->id;
            $tokens = app(\App\Services\Auth\DeviceTokenService::class);
            $this->devices[$family] = [$id, $tokens->issue($id, [$tokens::MEASURE])->plainTextToken];
        }
    }

    public function test_complete(): void
    {
        $this->ready();
        $pairs = [];
        foreach (['diastolic' => 76, 'systolic' => 210, 'pulse' => 99, 'spo2' => 87, 'temperature' => 36.5, 'weight' => 63, 'height' => 170] as $p => $value) {
            $ox = in_array($p, ['pulse', 'spo2'], true);
            $body = $this->sample($p, ['value' => $value, 'device_id' => $ox ? $this->sensor : $this->gateway]);
            if (isset($body['acquisition_id'])) {
                $body['acquisition_id'] = $pairs[(int) $ox] ??= $body['acquisition_id'];
            }
            if ($p === 'height') {
                $this->send($this->w, $this->endpoint('validation'))->assertOk()->assertJsonPath('data.missing', ['HEIGHT'])
                    ->assertJsonPath('data.measurement_complete', false);
            }
            $this->submit($body, $ox ? $this->sensorKey : null)->assertCreated()->assertJsonPath('data.status', 'accepted')
                ->assertJsonMissingPath('data.value');
        }
        $this->counts(7);
        $this->send($this->w, $this->endpoint('measurements'))->assertOk()->assertJsonPath('data.bmi_kg_m2', '21.80')
            ->assertJsonCount(7, 'data.measurements')->assertJsonPath('data.measurement_complete', true)
            ->assertJsonPath('data.incomplete_acquisitions', [])->assertJsonMissingPath('data.snapshot_id');
        self::assertSame('210.0000', DB::table('measurements')->where('parameter', 'systolic')->value('value'));
        self::assertSame('IN_PROGRESS', DB::table('visits')->value('status'));
        self::assertNull(DB::table('kiosk_sessions')->where('id', $this->id)->value('closed_at'));
        self::assertSame('RED', DB::table('ews_assessments')->where('visit_id', $this->visit)
            ->orderByDesc('revision')->value('level'));
        foreach (['assistance_requests','appointments','synchronization_records'] as $table) {
            self::assertSame(0, DB::table($table)->count());
        }
    }

    public function test_projections(): void
    {
        $this->ready();
        $this->submit($this->sample())->assertCreated();
        $url = $this->endpoint('measurements');
        foreach (['measurements', 'validation'] as $route) {
            $this->send($this->k, $this->endpoint($route))->assertOk()->assertJsonPath('data.valid', ['TEMPERATURE'])
                ->assertJsonMissingPath('data.measurements')->assertJsonMissingPath('data.bmi_kg_m2');
        }
        $this->send($this->login($this->other), $url)->assertForbidden();
        $this->send($this->login($this->guardian), $url)->assertForbidden();
        $this->send($this->guest(), $url, null, ['HTTP_AUTHORIZATION' => 'Bearer '.$this->bearer])->assertUnauthorized();
        try {
            $d = $this->login($this->doctor);
            $this->send($d, $url)->assertForbidden();
            DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
            $this->send($d, $url)->assertOk()->assertJsonPath('data.measurements.0.value', '36.5000');
            $this->send($d, $this->endpoint('validation'))->assertForbidden();
            DB::table('doctor_profiles')->where('user_id', $this->doctor->id)->update(['is_active' => false]);
            $this->send($d, $url)->assertForbidden();
        } finally {
            DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => null]);
            DB::table('doctor_profiles')->where('user_id', $this->doctor->id)->delete();
        }
    }

    public function test_replay(): void
    {
        $this->ready();
        $b = $this->sample();
        $this->submit($b)->assertCreated();
        $raw = json_encode(['measured_at' => now()->utc()->format('Y-m-d\TH:i:s.000\Z')] + $b);
        $this->submit(str_replace('36.5', '36.5000', $raw))->assertOk()->assertJsonPath('data.status', 'duplicate');
        $this->submit(['value' => 37] + $b)->assertStatus(409);
        $this->submit($this->sample())->assertStatus(409);
        $this->submit(['prior_event_id' => $b['event_id']] + $b)->assertUnprocessable();
        $this->assertSame('36.5000', DB::table('measurements')->value('value'));
        $audit = DB::table('audit_logs')->where('resource_id', $b['event_id'])->first();
        self::assertSame(['simulated' => true], json_decode($audit->metadata, true));
        self::assertSame($this->gateway, $audit->actor_device_id);
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        $this->submit($b)->assertForbidden();
        $this->submit($this->sample('height'))->assertForbidden();
        $this->send($this->w, $this->endpoint('measurements'))->assertForbidden();
        $this->counts(1);
    }

    public function test_strict(): void
    {
        $this->ready();
        $b = $this->sample();
        $this->submit(str_repeat(' ', 65537))->assertStatus(413);
        $this->call('POST', self::BASE.'iot/measurements', [], [], [], [
            'CONTENT_TYPE' => 'text/plain', 'HTTP_AUTHORIZATION' => 'Bearer '.$this->bearer,
            'REMOTE_ADDR' => '127.0.0.1'], json_encode($b))->assertStatus(415);
        foreach (['source','actor','patient_id','diagnostics','id','metadata','decision','received_at'] as $key) {
            $this->submit([$key => 'CANARY'] + $b)->assertUnprocessable();
        }
        foreach (['36.5000000000000001','1e2','"36.50"','100000000','null','[]','true'] as $bad) {
            $this->submit(str_replace('36.5', $bad, json_encode($b)))->assertUnprocessable();
        }
        foreach (['{','[]','{"value":0,', '{"v\u0061lue":0,'] as $bad) {
            $this->submit($bad.substr(json_encode($b), 1).($bad === '{' ? '}' : ''))->assertUnprocessable();
        }
        foreach (['2026-02-30T00:00:00Z','2026-12-14T01:30:00.001Z','2026-12-14T01:30:00','2026-12-14T01:29:59Z',
            '2026-12-14T01:30:01Z','2026-12-14T01:30:00+24:00'] as $at) {
            $this->submit(['measured_at' => $at] + $b)->assertUnprocessable();
        }
        foreach ([['parameter' => 'glucose'], ['unit' => 'C'], ['device_id' => '1'], ['quality' => 'UNAVAILABLE','value' => null],
            ['acquisition_id' => (string) Str::uuid()], ['quality' => 'RETRY_REQUIRED','value' => null,'error_code' => 'CANARY'],
            ['quality' => 'RETRY_REQUIRED','error_code' => 'DEVICE_ERROR']] as $change) {
            $this->submit($change + $b)->assertUnprocessable();
        }
        $this->submit($this->sample('spo2', ['value' => 100.0001]))->assertUnprocessable();
        $this->counts(0);
        $this->submit(['value' => 99999999.9999] + $b)->assertCreated();
        self::assertSame('99999999.9999', DB::table('measurements')->value('value'));
    }

    public function test_pair_failure(): void
    {
        $this->ready();
        $a = $this->sample('spo2');
        $this->submit(array_diff_key($a, ['acquisition_id' => true]))->assertUnprocessable();
        $this->submit($a)->assertCreated();
        $this->send($this->w, $this->endpoint('validation'))->assertJsonPath('data.incomplete_acquisitions', ['PULSE_OXIMETER']);
        $id = ['acquisition_id' => $a['acquisition_id']];
        $this->submit($this->sample('pulse'))->assertStatus(409);
        $this->submit($this->sample('systolic', $id))->assertStatus(409);
        $this->submit($this->sample('pulse', $id + ['device_id' => $this->sensor]), $this->sensorKey)->assertForbidden();
        $this->travel(1)->seconds();
        $this->submit($this->sample('pulse', $id))->assertStatus(409);
        $fail = $this->sample('pulse', $id + ['measured_at' => $a['measured_at'], 'quality' => 'RETRY_REQUIRED',
            'value' => null, 'error_code' => 'POOR_SIGNAL']);
        $this->submit($fail)->assertCreated();
        $this->submit($this->sample('pulse', $id))->assertStatus(409);
        self::assertNull(DB::table('measurements')->where('parameter', 'pulse')->value('value'));
        $this->send($this->w, $this->endpoint('validation'))->assertJsonPath('data.incomplete_acquisitions', ['PULSE_OXIMETER'])
            ->assertJsonPath('data.retry_required', ['PULSE'])->assertJsonPath('data.measurement_complete', false);
        $this->counts(2);
    }

    public function test_scope(): void
    {
        $this->accept();
        $this->submit($this->sample())->assertForbidden();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $this->submit($this->sample('pulse', ['device_id' => $this->sensor]))->assertForbidden();
        $this->submit($this->sample('height', ['device_id' => $this->sensor]), $this->sensorKey)->assertForbidden();
        $this->submit($this->sample('temperature', ['kiosk_id' => $this->kiosk + 1]))->assertForbidden();
        $this->submit($this->sample('temperature', ['visit_id' => (string) Str::uuid()]))->assertForbidden();
        $visit = DB::table('visits')->where('id', $this->visit);
        $plan = $visit->value('screening_plan');
        $visit->update(['screening_plan' => json_encode(['version' => 'CANARY'] + json_decode($plan, true))]);
        $this->submit($this->sample())->assertStatus(409);
        $this->send($this->w, $this->endpoint('validation'))->assertStatus(409)->assertJsonMissingPath('data');
        $visit->update(['screening_plan' => $plan]);
        $consent = DB::table('consents')->where('kiosk_session_id', $this->id);
        $consent->update(['policy_version' => 'different']);
        $this->submit($this->sample())->assertStatus(409);
        $consent->update(['policy_version' => 'screening-demo-v1']);
        DB::table('consents')->where('id', $this->identity['consent_id'])->update(['revoked_at' => now()->toIso8601String()]);
        $this->submit($this->sample())->assertStatus(409);
        $this->counts(0);
    }

    public function test_noon(): void
    {
        $this->ready();
        $old = $this->sample('weight');
        $receipt = DB::table('cache')->where('key', \App\Services\Screening\Binding::PREFIX.$this->id);
        $original = $receipt->value('value');
        self::assertNotNull($original);
        $this->travel(4)->hours();
        $this->submit($this->sample('height'), $this->secondKey)->assertCreated();
        $this->submit($old, $this->secondKey)->assertCreated();
        self::assertSame($original, $receipt->value('value'));
        $this->send($this->w, $this->endpoint('measurements'))->assertUnauthorized();
        $this->counts(2);
    }

    public function test_database_zones(): void
    {
        $this->ready();
        $event = $this->sample();
        $original = DB::selectOne("select current_setting('TimeZone') as zone")->zone;
        try {
            foreach (['UTC', 'Asia/Jakarta', 'Pacific/Honolulu'] as $i => $zone) {
                DB::selectOne("select set_config('TimeZone', ?, false)", [$zone]);
                $this->submit($event)->assertStatus($i ? 200 : 201);
                $this->submit(['measured_at' => now()->subSecond()->toIso8601String()] + $event)->assertUnprocessable();
            }
        } finally {
            DB::selectOne("select set_config('TimeZone', ?, false)", [$original]);
        }
        $this->counts(1);
    }

    public function test_four_devices(): void
    {
        $this->ready();
        foreach ($this->devices as $family => [$id, $key]) {
            $acquisition = (string) Str::uuid();
            foreach (\App\Services\Measurement\Catalog::PARAMETERS as $p => [$type]) {
                if ($type !== $family) {
                    continue;
                }
                $body = $this->sample($p, ['device_id' => $id]);
                if (isset($body['acquisition_id'])) {
                    $body['acquisition_id'] = $acquisition;
                }
                $this->submit($body, $key)->assertCreated();
                if ($family === 'SCALE') {
                    $this->submit($this->sample('height', ['device_id' => $id]), $key)->assertForbidden();
                }
            }
        }
        $this->counts(6);
        $this->send($this->w, $this->endpoint('measurements'))->assertOk()->assertJsonPath('data.missing', ['HEIGHT'])
            ->assertJsonPath('data.measurement_complete', false)->assertJsonPath('data.bmi_kg_m2', null);
        $this->submit($this->sample('weight'))->assertStatus(409);
        $this->submit($this->sample('height'))->assertCreated();
        $this->send($this->w, $this->endpoint('validation'))->assertJsonPath('data.measurement_complete', true);
        $this->counts(7);
    }
}
