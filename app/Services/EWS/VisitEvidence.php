<?php

declare(strict_types=1);

namespace App\Services\EWS;

use App\Services\Measurement\{Attempts, Catalog, Progress};
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Usage, VisitCare};
use Illuminate\Support\Facades\DB;

final class VisitEvidence
{
    public const OBSERVATIONS = [
        'resting' => 'PULSE', 'suitable_pulse_profile' => 'PULSE',
        'suitable_probe' => 'SPO2', 'suitable_oxygen_profile' => 'SPO2',
        'suitable_temperature_profile' => 'TEMPERATURE', 'suitable_temperature_method' => 'TEMPERATURE',
        'suitable_scale' => 'WEIGHT', 'staff_concern' => null, 'urgent_observation' => null,
    ];

    private const SIGNS = ['unresponsive', 'severe_breathing_difficulty', 'central_cyanosis',
        'active_seizure', 'heavy_bleeding', 'acute_chest_pain', 'acute_abdominal_pain',
        'persistent_severe_headache', 'vision_changes', 'reported_danger_signs'];

    public static function read(Usage $graph, array $previous): array
    {
        $visit = $graph->visit;
        $active = $visit->status === 'IN_PROGRESS';
        $plan = $active ? VisitCare::operationalPlan($graph) : null;
        $profile = $visit->patient_health_profile_id
            ? DB::table('patient_health_profiles')->where('id', $visit->patient_health_profile_id)
                ->where('patient_profile_id', $visit->patient_profile_id)->first()
            : null;
        $symptom = DB::table('visit_symptoms')->where('visit_id', $visit->id)->orderByDesc('revision')->first();
        $answers = json_decode($symptom->symptoms ?? '{}', true, 8, JSON_THROW_ON_ERROR);
        $signs = json_decode($symptom->danger_signs ?? '{}', true, 8, JSON_THROW_ON_ERROR);
        $facts = $conflicts = [];
        foreach (self::SIGNS as $key) {
            $facts[$key] = self::answer($answers, $signs, $key, $conflicts);
        }
        // Overlapping form fields can disagree even when the catalog has no direct operand for them.
        foreach (['acute_radiating_chest_pain', 'cold_sweat', 'shortness_of_breath'] as $key) {
            self::answer($answers, $signs, $key, $conflicts);
        }
        foreach (['unexplained_complaint', 'unaddressed_control'] as $key) {
            $facts[$key] = $answers[$key] ?? null;
        }
        $facts['worsening'] = $symptom?->condition_change === null ? null : $symptom->condition_change === 'WORSENING';
        $reference = new \DateTimeImmutable($visit->started_at ?? $visit->created_at);
        $date = $reference->setTimezone(new \DateTimeZone('Asia/Jakarta'))->format('Y-m-d');
        $identity = $previous['identity'] ?? [
            'birth_date' => $graph->patient->birth_date,
            'sex' => $graph->patient->sex,
        ];
        $birth = $identity['birth_date'];
        $years = $birth && $birth <= $date ? (new \DateTimeImmutable($birth))->diff(new \DateTimeImmutable($date))->y : null;
        $oxygen = $profile?->oxygen_target_min !== null || $profile?->oxygen_target_max !== null
            ? 'individual' : match ($answers['no_individual_oxygen_target_reported'] ?? null) {
                true => 'none_confirmed', false => 'individual', default => 'unknown',
            };

        $attempts = $active ? DB::table('measurement_retry_attempts')->where('visit_id', $visit->id)
            ->orderBy('attempt_number')->get()->keyBy('measurement_group')->all() : [];
        $rows = $events = $values = $quality = [];
        foreach (Catalog::PARAMETERS as $parameter => [, $unit, $code]) {
            $row = $active ? Attempts::effective($visit->id, $parameter) : null;
            $rows[$parameter] = $row;
            if ($row) {
                $events[$code] = (array) $row;
            }
            $quality[$code] = strtolower($row->quality ?? 'missing');
            if ($row?->quality === 'VALID' && self::validEvent($row, $visit->id, $unit, $attempts[Attempts::group($parameter)] ?? null)) {
                $values[$code] = (string) $row->value;
            } elseif ($row?->quality === 'VALID') {
                $quality[$code] = 'invalid';
            }
        }
        foreach (Catalog::PAIRS as $group => [$a, $b]) {
            $codes = [Catalog::PARAMETERS[$a][2], Catalog::PARAMETERS[$b][2]];
            $sameRecorder = $rows[$a]?->source !== 'MANUAL'
                || $rows[$a]->recorded_by_user_id === $rows[$b]?->recorded_by_user_id;
            if (!$sameRecorder || !isset($values[$codes[0]], $values[$codes[1]])
                || !Progress::validPair($rows[$a], $rows[$b], $attempts[$group] ?? null)) {
                foreach ($codes as $code) {
                    unset($values[$code]);
                    if ($quality[$code] === 'valid') {
                        $quality[$code] = 'incomplete_acquisition';
                    }
                }
            }
        }

        $facts['height_provenance_complete'] = isset($values['HEIGHT']) ? true : null;
        $context = [
            'visit' => $visit->id, 'session' => $graph->session->id, 'consent' => $graph->decision->id,
            'identity' => $identity, 'reference_date' => $date,
            'reference_basis' => $active ? 'visit_started' : 'visit_created',
            'profile' => ['id' => $profile?->id, 'version' => $profile?->version,
                'pregnant' => $profile?->is_pregnant, 'postpartum' => $profile?->is_postpartum,
                'neonatal' => $years !== null && $years >= 18 ? false : null, 'oxygen_target' => $oxygen],
            'plan' => $plan, 'symptom_id' => $symptom?->id, 'symptom_revision' => $symptom?->revision,
            'reported_facts' => $facts, 'danger_conflicts' => $conflicts, 'events' => $events, 'quality' => $quality,
            'attempts' => array_map(static fn ($a) => ['id' => $a->id, 'status' => $a->status], $attempts),
        ];
        $confirmations = [];
        foreach ($previous['confirmations'] ?? [] as $key => $record) {
            $scope = self::scope($context, $values, $key);
            if ($scope !== null && $record['scope'] === $scope) {
                $confirmations[$key] = $record;
            }
        }
        $context['confirmations'] = $confirmations;

        return [$context, $values];
    }

    private static function answer(array $answers, array $signs, string $key, array &$conflicts): ?bool
    {
        $symptom = $answers[$key] ?? null;
        $danger = $signs[$key] ?? null;
        if (is_bool($symptom) && is_bool($danger) && $symptom !== $danger) {
            $conflicts[$key] = ['symptoms' => $symptom, 'danger_signs' => $danger];
        }
        if (array_key_exists($key, $answers) && array_key_exists($key, $signs)) {
            return RuleCondition::any([$symptom, $danger]);
        }

        return $symptom ?? $danger;
    }

    private static function validEvent(object $row, string $visit, string $unit, ?object $attempt): bool
    {
        if ($row->visit_id !== $visit || $row->unit !== $unit || !RuleCondition::decimal((string) $row->value)
            || ($unit === '%' && RuleCondition::scaled((string) $row->value) > 1000000)
            || !$row->measured_at || !$row->received_at
            || strtotime($row->measured_at) > strtotime($row->received_at)) {
            return false;
        }
        if ($row->source === 'MANUAL') {
            return $row->method === 'KADER_MANUAL' && $row->recorded_by_user_id && $row->prior_event_id
                && !$row->retry_attempt_id;
        }

        return $row->source === 'SIMULATED' && $row->device_id && str_starts_with($row->method, 'SIMULATED_')
            && ($attempt ? $attempt->status === 'SUCCEEDED' && $attempt->id === $row->retry_attempt_id
                && $attempt->device_id === $row->device_id : !$row->retry_attempt_id);
    }

    public static function scope(array $context, array $values, string $key): ?string
    {
        Guard::require(array_key_exists($key, self::OBSERVATIONS));
        $code = self::OBSERVATIONS[$key];
        $identity = ['f42-evidence-v2', $key, $context['visit'], $context['session'], $context['consent']];
        $profile = [
            $context['identity'],
            $context['reference_date'],
            $context['reference_basis'],
            array_intersect_key($context['profile'], array_flip(['id','version','pregnant','postpartum','neonatal'])),
            $context['plan'],
        ];
        if ($code === null) {
            $identity[] = [$profile, $context['profile']['oxygen_target'], $context['symptom_id'],
                $context['symptom_revision'], $context['reported_facts'], $context['danger_conflicts'] ?? [],
                $context['events'], $context['quality'], $context['attempts']];
        } else {
            if (!isset($values[$code])) {
                return null;
            }
            $members = match ($code) {
                'PULSE', 'SPO2' => ['SPO2','PULSE'],
                default => [$code],
            };
            foreach ($members as $member) {
                $identity[] = $context['events'][$member];
            }
            if (in_array($key, ['suitable_pulse_profile','suitable_temperature_profile','suitable_oxygen_profile'], true)) {
                $identity[] = [$profile, $context['symptom_id'], $context['symptom_revision']];
            }
            if ($key === 'suitable_oxygen_profile') {
                $identity[] = $context['profile']['oxygen_target'];
            }
        }

        return hash('sha256', json_encode(self::canonicalScope($identity), JSON_THROW_ON_ERROR));
    }

    private static function canonicalScope(array $evidence): array
    {
        if (!array_is_list($evidence)) {
            ksort($evidence, SORT_STRING);
        }

        return array_map(static fn ($value) => is_array($value) ? self::canonicalScope($value) : $value, $evidence);
    }
}
