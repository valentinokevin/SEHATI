<?php

declare(strict_types=1);

namespace App\Services\EWS;

use InvalidArgumentException;

final class RuleCondition
{
    public const UNITS = [
        'SBP' => 'mmHg', 'DBP' => 'mmHg', 'PULSE' => 'bpm', 'SPO2' => '%',
        'TEMPERATURE' => '°C', 'WEIGHT' => 'kg', 'HEIGHT' => 'cm', 'BMI' => 'kg/m²',
    ];

    public const AGGREGATE_FACTS = ['complete_valid_evidence','staff_concern','relevant_rules_resolved',
        'eligible_alert','staff_confirmation_required','staff_confirmed'];

    private const FACTS = [
        'global_red','danger_signs','age_or_complaint_red','urgent_trigger','resting','suitable_pulse_profile',
        'suitable_oxygen_profile','suitable_probe','suitable_temperature_profile','suitable_temperature_method',
        'suitable_scale','height_provenance_complete','unresponsive','severe_breathing_difficulty','central_cyanosis',
        'active_seizure','heavy_bleeding','acute_chest_pain','acute_abdominal_pain','persistent_severe_headache',
        'vision_changes','unexplained_complaint','worsening','unaddressed_control',
    ];

    public static function validate(mixed $expression, bool $aggregate = false, int $depth = 0): void
    {
        if (is_bool($expression)) {
            return;
        }
        self::require($depth < 12 && is_array($expression) && array_is_list($expression) && is_string($expression[0] ?? null));
        [$op] = $expression;
        $arity = count($expression);
        if (in_array($op, ['and','or','not'], true)) {
            self::require($op === 'not' ? $arity === 2 : $arity >= 3);
            foreach (array_slice($expression, 1) as $child) {
                self::validate($child, $aggregate, $depth + 1);
            }

            return;
        }

        $field = $expression[1] ?? null;
        self::require(is_string($field));
        if ($op === 'fact') {
            self::require($arity === 2 && in_array($field, $aggregate ? self::AGGREGATE_FACTS : self::FACTS, true));

            return;
        }
        self::require(!$aggregate);
        if (in_array($op, ['profile','reference','present'], true)) {
            $fields = match ($op) {
                'profile' => ProfileContext::SELECTORS,
                'reference' => array_keys(ReferenceAvailability::CONTRACTS),
                'present' => array_keys(array_diff_key(self::UNITS, ['BMI' => true])),
            };
            self::require($arity === 2 && in_array($field, $fields, true));

            return;
        }
        self::require(isset(self::UNITS[$field]) && self::canonicalDecimal($expression[2] ?? null));
        if ($op === 'range') {
            self::require($arity === 6 && self::canonicalDecimal($expression[3] ?? null)
                && is_bool($expression[4] ?? null) && is_bool($expression[5] ?? null)
                && self::scaled($expression[2]) < self::scaled($expression[3]));

            return;
        }
        self::require($arity === 3 && in_array($op, ['lt','lte','gt','gte'], true));
    }

    private static function require(bool $condition): void
    {
        if (!$condition) {
            throw new InvalidArgumentException('Invalid EWS predicate.');
        }
    }

    public static function decimal(mixed $value): bool
    {
        return is_string($value) && preg_match('/^-?(?:0|[1-9][0-9]{0,7})(?:\.[0-9]{1,4})?$/D', $value) === 1;
    }

    private static function canonicalDecimal(mixed $value): bool
    {
        return self::decimal($value) && $value !== '-0' && (!str_contains($value, '.') || !str_ends_with($value, '0'));
    }

    public static function scaled(string $value): int
    {
        self::require(self::decimal($value));
        [$whole,$fraction] = array_pad(explode('.', ltrim($value, '-')), 2, '');
        return ((int) $whole * 10000 + (int) str_pad($fraction, 4, '0')) * (str_starts_with($value, '-') ? -1 : 1);
    }

    public static function any(array $values): ?bool
    {
        return in_array(true, $values, true) ? true : (in_array(null, $values, true) ? null : false);
    }

    public static function all(array $values): ?bool
    {
        return in_array(false, $values, true) ? false : (in_array(null, $values, true) ? null : true);
    }

    /** Evaluate only a catalog-validated expression against canonical evidence. */
    public static function evaluate(bool|array $expression, ?ProfileContext $profile, array $measurements, array $facts,
        ReferenceAvailability $references, array &$reasons): ?bool
    {
        if (is_bool($expression)) {
            return $expression;
        }
        [$op,$field] = $expression;
        if (in_array($op, ['and','or','not'], true)) {
            $values = $unknown = [];
            foreach (array_slice($expression, 1) as $child) {
                $why = [];
                $values[] = self::evaluate($child, $profile, $measurements, $facts, $references, $why);
                $unknown = [...$unknown, ...$why];
            }
            $result = match ($op) {
                'and' => self::all($values),
                'or' => self::any($values),
                'not' => $values[0] === null ? null : !$values[0],
            };
            if ($result === null) {
                $reasons = [...$reasons, ...$unknown];
            }
            return $result;
        }
        if ($op === 'fact') {
            $value = $facts[$field] ?? null;
            if (!is_bool($value)) {
                $reasons[] = 'fact_unknown:'.$field;

                return null;
            }
            return $value;
        }
        if ($op === 'profile') {
            self::require($profile !== null);
            [$result,$reason] = $profile->select($field);
            if ($reason !== null) {
                $reasons[] = $reason;
            }
            return $result;
        }
        if ($op === 'reference') {
            self::require($profile !== null);
            return $references->match($field, $profile, $measurements, $reasons);
        }
        if ($op === 'present') {
            if (!self::decimal($measurements[$field] ?? null) || self::scaled($measurements[$field]) <= 0) {
                $reasons[] = 'measurement_unavailable:'.$field;

                return null;
            }
            return true;
        }
        $lo = self::compare($field, $expression[2], $measurements);
        if ($lo === null) {
            $reasons[] = 'measurement_unavailable:'.$field;

            return null;
        }

        return match ($op) {
            'lt' => $lo < 0, 'lte' => $lo <= 0, 'gt' => $lo > 0, 'gte' => $lo >= 0,
            'range' => ($expression[4] ? $lo >= 0 : $lo > 0)
                && ($expression[5] ? self::compare($field, $expression[3], $measurements) <= 0
                    : self::compare($field, $expression[3], $measurements) < 0),
        };
    }

    private static function compare(string $field, string $boundary, array $measurements): ?int
    {
        $threshold = self::scaled($boundary);
        if ($field !== 'BMI') {
            $raw = $measurements[$field] ?? null;
            if (!self::decimal($raw) || ($field === 'SPO2' && self::scaled($raw) > 1000000)) {
                return null;
            }
            return self::scaled($raw) <=> $threshold;
        }
        $weight = $measurements['WEIGHT'] ?? null;
        $height = $measurements['HEIGHT'] ?? null;
        if (!self::decimal($weight) || !self::decimal($height) || self::scaled($weight) <= 0 || self::scaled($height) <= 0) {
            return null;
        }
        if ($threshold <= 0) {
            return 1;
        }
        // With inputs scaled by 10^4 and height in cm, compare W*10^12 with H^2*T.
        $left = (string) self::scaled($weight).str_repeat('0', 12);
        $height = (string) self::scaled($height);
        $right = self::product(self::product($height, $height), (string) $threshold);

        return (strlen($left) <=> strlen($right)) ?: (strcmp($left, $right) <=> 0);
    }

    private static function product(string $a, string $b): string
    {
        $digits = array_fill(0, strlen($a) + strlen($b), 0);
        for ($i = strlen($a) - 1; $i >= 0; $i--) {
            for ($j = strlen($b) - 1; $j >= 0; $j--) {
                $digits[$i + $j + 1] += (int) $a[$i] * (int) $b[$j];
            }
        }
        for ($i = count($digits) - 1; $i > 0; $i--) {
            $digits[$i - 1] += intdiv($digits[$i], 10);
            $digits[$i] %= 10;
        }
        return ltrim(implode('', $digits), '0') ?: '0';
    }
}
