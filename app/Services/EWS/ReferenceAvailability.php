<?php

declare(strict_types=1);

namespace App\Services\EWS;

use InvalidArgumentException;

/** No approved runtime reference versions exist in this release. */
final readonly class ReferenceAvailability
{
    public const CONTRACTS = [
        'pediatric_bp_p95' => ['bp_p95', 'mmHg', true],
        'pediatric_bp_screening' => ['screening_result', 'mmHg', true],
        'bmi_for_age' => ['z_score', 'SD', false],
        'who_growth' => ['growth_result', null, true],
    ];

    private function __construct(private array $outputs) {}

    public static function unavailable(): self
    {
        return new self([]);
    }

    /** Test-only adapter outputs. No reference table, runtime provider or caller-supplied clinical reference. */
    public static function synthetic(array $outputs): self
    {
        if (!app()->environment('testing')) {
            throw new InvalidArgumentException('Synthetic references are restricted to tests.');
        }
        foreach ($outputs as $id => $row) {
            $spec = self::CONTRACTS[$id] ?? null;
            if (!$spec || ($row['version'] ?? null) !== 'synthetic-test-v1'
                || ($row['provenance'] ?? null) !== 'isolated-unit-test'
                || ($row['unit'] ?? null) !== $spec[1]
                || !(($row['profile'] ?? null) instanceof ProfileContext)
                || !is_bool($row['confirmed'] ?? null) || !array_key_exists('result', $row)) {
                throw new InvalidArgumentException('Invalid reference evidence.');
            }
            $value = $row['result'];
            $valid = match ($spec[0]) {
                'bp_p95' => is_array($value) && array_keys($value) === ['SBP','DBP']
                    && RuleCondition::decimal($value['SBP']) && RuleCondition::decimal($value['DBP']),
                'z_score' => RuleCondition::decimal($value),
                default => is_bool($value),
            };
            if (!$valid) {
                throw new InvalidArgumentException('Invalid reference output.');
            }
        }

        return new self($outputs);
    }

    public function match(string $id, ProfileContext $profile, array $measurements, array &$reasons): ?bool
    {
        $row = $this->outputs[$id] ?? null;
        if (!$row) {
            $reasons[] = 'reference_unavailable:'.$id;

            return null;
        }
        if (!$row['profile']->sameFacts($profile) || $profile->sex === null) {
            $reasons[] = 'reference_profile_mismatch:'.$id;

            return null;
        }
        if (self::CONTRACTS[$id][2] && !$row['confirmed']) {
            $reasons[] = 'reference_confirmation_required:'.$id;

            return null;
        }

        $required = match ($id) {
            'pediatric_bp_p95', 'pediatric_bp_screening' => ['SBP','DBP','HEIGHT'],
            default => ['WEIGHT','HEIGHT'],
        };
        foreach ($required as $parameter) {
            if (!RuleCondition::decimal($measurements[$parameter] ?? null)
                || (in_array($parameter, ['WEIGHT','HEIGHT'], true) && RuleCondition::scaled($measurements[$parameter]) <= 0)) {
                $reasons[] = 'measurement_unavailable:'.$parameter;
            }
        }
        if ($reasons) {
            return null;
        }

        $result = $row['result'];
        return match ($id) {
            'pediatric_bp_p95' => RuleCondition::scaled($measurements['SBP']) > RuleCondition::scaled($result['SBP']) + 300000
                || RuleCondition::scaled($measurements['DBP']) > RuleCondition::scaled($result['DBP']) + 300000,
            'bmi_for_age' => RuleCondition::scaled($result) < -20000 || RuleCondition::scaled($result) > 10000,
            default => $result,
        };
    }

    public function versions(): array
    {
        return array_map(static fn (array $row): string => $row['version'], $this->outputs);
    }
}
