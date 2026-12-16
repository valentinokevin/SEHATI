<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Auth\DeviceTokenService as Tokens;
use App\Services\Measurement\Catalog;
use Database\Factories\DeviceFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

abstract class MeasurementScenario extends ScreeningScenario
{
    protected int $gateway;
    protected int $sensor;
    protected string $sensorKey;
    protected string $secondKey;

    protected function fixtures(): void
    {
        \Database\Factories\DoctorProfileFactory::new()->create(['user_id' => $this->doctor->id]);
        $this->gateway = DB::table('devices')->where('kiosk_id', $this->kiosk)->value('id');
        DB::table('devices')->where('id', $this->gateway)->update(['device_type' => 'GATEWAY']);
        $this->sensor = DeviceFactory::new()->create(['kiosk_id' => $this->kiosk, 'status' => 'READY', 'is_authorized' => true])->id;
        $this->sensorKey = app(Tokens::class)->issue($this->sensor, [Tokens::MEASURE])->plainTextToken;
        $this->secondKey = app(Tokens::class)->issue($this->gateway, [Tokens::MEASURE], 720)->plainTextToken;
    }

    protected function ready(bool $managed = false): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        if (!$managed) {
            // Exercise the F3.2 compatibility path for Visits predating the migration.
            DB::table('visits')->where('id', $this->visit)->update(['managed_measurements' => false]);
        }
    }

    protected function sample(string $parameter = 'temperature', array $changes = []): array
    {
        return $changes + ['event_id' => (string) Str::uuid(), 'visit_id' => $this->visit, 'device_id' => $this->gateway,
            'parameter' => $parameter, 'unit' => Catalog::PARAMETERS[$parameter][1], 'quality' => 'VALID',
            'value' => 36.5, 'measured_at' => now()->toIso8601String()]
            + (Catalog::pair($parameter) ? ['acquisition_id' => (string) Str::uuid()] : []);
    }

    protected function submit(array|string $body, ?string $key = null): TestResponse
    {
        $res = $this->call('POST', self::BASE.'iot/measurements', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.($key ?? $this->bearer),
            'REMOTE_ADDR' => '127.0.0.1'], is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body);
        self::assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        self::assertStringNotContainsString('CANARY', $res->getContent());

        return $res;
    }

    protected function counts(int $n): void
    {
        self::assertSame($n, DB::table('measurements')->count());
        self::assertSame($n, DB::table('audit_logs')->where('action', 'MEASUREMENT_RECORDED')->where('actor_type', 'DEVICE')->count());
    }
}
