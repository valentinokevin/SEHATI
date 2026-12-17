<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Patient\PatientServiceException as Guard;

final class SymptomInput
{
    // Keep overlapping answers verbatim for EWS conflict provenance. This parser does not resolve them.
    private const MAPS = [
        'symptoms' => ['cold_sweat', 'shortness_of_breath', 'acute_chest_pain',
            'acute_radiating_chest_pain', 'acute_abdominal_pain', 'unexplained_complaint',
            'unaddressed_control', 'no_individual_oxygen_target_reported'],
        'danger_signs' => ['reported_danger_signs', 'unresponsive', 'severe_breathing_difficulty',
            'central_cyanosis', 'active_seizure', 'heavy_bleeding', 'acute_chest_pain',
            'acute_radiating_chest_pain', 'acute_abdominal_pain', 'cold_sweat', 'shortness_of_breath',
            'persistent_severe_headache', 'vision_changes'],
    ];

    private const TEXT = ['chief_complaint' => 500, 'duration_text' => 120];

    private const CHOICES = [
        'severity' => ['MILD', 'MODERATE', 'SEVERE'],
        'condition_change' => ['IMPROVING', 'UNCHANGED', 'WORSENING'],
    ];

    public static function parse(#[\SensitiveParameter] string $raw, string $media, bool $query): array
    {
        $data = StrictHealthJson::parse($raw, $media, $query);
        foreach ($data as $field => $value) {
            Guard::require(isset(self::TEXT[$field]) || isset(self::CHOICES[$field])
                || isset(self::MAPS[$field]) || $field === 'onset_at');
            if ($value === null) {
                continue;
            }
            if (isset(self::TEXT[$field])) {
                StrictHealthJson::text($value, self::TEXT[$field]);
            } elseif (isset(self::CHOICES[$field])) {
                Guard::require(in_array($value, self::CHOICES[$field], true));
            } elseif (isset(self::MAPS[$field])) {
                Guard::require($value instanceof \stdClass);
                foreach ($value as $code => $answer) {
                    Guard::require(in_array($code, self::MAPS[$field], true)
                        && ($answer === null || is_bool($answer)));
                }
            } else {
                Guard::require(is_string($value) && preg_match(
                    '/^(\d{4})-(\d{2})-(\d{2})T(?:[01]\d|2[0-3]):[0-5]\d:[0-5]\d(?:\.\d{1,6})?(?:Z|[+-](?:(?:0\d|1[0-3]):[0-5]\d|14:00))$/D',
                    $value, $parts
                ) === 1 && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
                    && new \DateTimeImmutable($value) <= now());
            }
        }

        return $data;
    }
}
