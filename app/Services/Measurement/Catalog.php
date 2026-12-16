<?php

declare(strict_types=1);

namespace App\Services\Measurement;

final class Catalog
{
    public const PARAMETERS = [
        'systolic' => ['BLOOD_PRESSURE', 'mmHg', 'SBP'],
        'diastolic' => ['BLOOD_PRESSURE', 'mmHg', 'DBP'],
        'spo2' => ['PULSE_OXIMETER', '%', 'SPO2'],
        'pulse' => ['PULSE_OXIMETER', 'bpm', 'PULSE'],
        'temperature' => ['THERMOMETER', '°C', 'TEMPERATURE'],
        'weight' => ['SCALE', 'kg', 'WEIGHT'],
        'height' => ['HEIGHT', 'cm', 'HEIGHT'],
    ];

    public const PAIRS = [
        'BLOOD_PRESSURE' => ['systolic', 'diastolic'],
        'PULSE_OXIMETER' => ['spo2', 'pulse'],
    ];

    public static function pair(string $parameter): array
    {
        return self::PAIRS[self::PARAMETERS[$parameter][0]] ?? [];
    }
}
