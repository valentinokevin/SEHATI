<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Services\Measurement\Progress;
use App\Services\Patient\PatientServiceException;
use PHPUnit\Framework\TestCase;

final class MeasurementProgressTest extends TestCase
{
    public function test_optional_and_bmi(): void
    {
        $plan = ['required' => ['WEIGHT','HEIGHT'], 'optional' => ['TEMPERATURE']];
        $weight = (object) ['visit_id' => 'a', 'parameter' => 'weight', 'unit' => 'kg', 'value' => '70.0000',
            'quality' => 'VALID', 'measured_at' => '2026-01-01T00:00:00Z', 'source' => 'SIMULATED'];
        $height = (object) (['parameter' => 'height', 'unit' => 'cm', 'value' => '180.0000'] + (array) $weight);
        $read = fn () => Progress::summarize('a', $plan, [$weight, $height], true);
        self::assertTrue($read()['measurement_complete']);
        self::assertSame('21.60', $read()['bmi_kg_m2']);
        self::assertSame(['TEMPERATURE'], $read()['missing']);
        self::assertNull(Progress::summarize('a', $plan, [$weight], true)['bmi_kg_m2']);
        $height->value = '0.0000';
        self::assertNull($read()['bmi_kg_m2']);
        $height->value = null;
        $height->quality = 'UNAVAILABLE';
        self::assertSame(['HEIGHT'], $read()['unavailable']);
        self::assertFalse($read()['measurement_complete']);
        self::assertNull($read()['bmi_kg_m2']);
        $height->quality = 'RETRY_REQUIRED';
        self::assertNull($read()['bmi_kg_m2']);
        $height->quality = 'VALID';
        $height->value = '180.0000';
        $height->visit_id = 'b';
        $this->expectException(PatientServiceException::class);
        $read();
    }
}
