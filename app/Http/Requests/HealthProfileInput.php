<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Services\Patient\PatientServiceException as Guard;

final class HealthProfileInput
{
    public const LISTS = ['conditions', 'routine_medications', 'allergies', 'special_conditions'];

    public const FLAGS = ['is_pregnant', 'is_postpartum'];

    /** Internal command only. No caller can supply recorder, patient or clinical authority. */
    public static function parse(#[\SensitiveParameter] string $raw): array
    {
        $data = StrictHealthJson::parse($raw, 'application/json', false);
        Guard::require(count($data) === 2 && is_int($data['expected_version'] ?? null)
            && $data['expected_version'] >= 0 && ($data['changes'] ?? null) instanceof \stdClass);
        $changes = (array) $data['changes'];
        Guard::require($changes !== [] && ! array_diff(array_keys($changes), self::LISTS, self::FLAGS));
        foreach ($changes as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (in_array($key, self::FLAGS, true)) {
                Guard::require(is_bool($value));

                continue;
            }
            Guard::require(is_array($value) && count($value) <= 20);
            $seen = [];
            foreach ($value as $entry) {
                StrictHealthJson::text($entry, 120);
                Guard::require(! in_array($entry, $seen, true));
                $seen[] = $entry;
            }
        }

        return [$data['expected_version'], $changes];
    }
}
