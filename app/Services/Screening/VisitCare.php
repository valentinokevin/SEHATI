<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Http\Requests\HealthProfileInput;
use App\Models\PatientHealthProfile;
use App\Services\Identity\IdentityRules as Time;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Support\Facades\DB;

final class VisitCare
{
    public static function latest(Usage $g): ?PatientHealthProfile
    {
        $p = PatientHealthProfile::query()->where('patient_profile_id', $g->patient->id)->orderByDesc('version')->sharedLock()->first();
        Guard::require(! $p || $p->recorded_at->timestamp <= now()->timestamp, 409);

        return $p;
    }

    public static function plan(?string $birth, ?PatientHealthProfile $p): array
    {
        $issues = [];
        $date = new \DateTimeImmutable(Time::serviceDate(now()->timestamp), new \DateTimeZone('Asia/Jakarta'));
        if (! $birth || $birth > $date->format('Y-m-d')) {
            $issues[] = 'AGE_UNKNOWN';
        } elseif ((new \DateTimeImmutable($birth, $date->getTimezone()))->diff($date)->y < 18) {
            $issues[] = 'UNDER_18';
        }
        foreach (['is_pregnant' => 'PREGNANCY', 'is_postpartum' => 'POSTPARTUM'] as $key => $label) {
            if ($p?->$key !== false) {
                $issues[] = $label.($p?->$key === null ? '_UNKNOWN' : '_REPORTED');
            }
        }
        if ($p?->special_conditions !== []) {
            $issues[] = $p?->special_conditions === null ? 'SPECIAL_UNKNOWN' : 'SPECIAL_REPORTED';
        }

        return self::contract($p?->id, $p?->version, $issues);
    }

    private static function contract(?int $id, ?int $version, array $issues): array
    {
        return ['version' => 'screening-plan-demo-v1', 'profile' => $issues ? null : 'ADULT_NONPREGNANT',
            'required' => $issues ? [] : ['SBP', 'DBP', 'SPO2', 'PULSE', 'TEMPERATURE', 'WEIGHT', 'HEIGHT'], 'optional' => [],
            'snapshot_id' => $id, 'snapshot_version' => $version, 'rationale' => $issues ? [] : ['ADULT', 'NONPREGNANT', 'NO_POSTPARTUM', 'NO_SPECIAL'],
            'unresolved' => $issues, 'staff_required' => (bool) $issues, 'simulated' => true];
    }

    /** Validate the frozen contract, never recalculate from today's latest profile.
     * Return only the operational measurement checklist, even with history proof. */
    public static function operationalPlan(Usage $g): array
    {
        $visit = $g->visit;
        Guard::require($visit?->status === 'IN_PROGRESS' && $visit->started_at && $visit->screening_plan
            && $visit->patient_health_profile_id, 409);
        $snapshot = DB::table('patient_health_profiles')->where('id', $visit->patient_health_profile_id)
            ->where('patient_profile_id', $g->patient->id)->sharedLock()->first(['id', 'version']);
        Guard::require((bool) $snapshot, 409);
        $expected = self::contract($snapshot->id, $snapshot->version, []);
        $plan = json_decode($visit->screening_plan, false, 8, JSON_THROW_ON_ERROR);
        Guard::require($plan instanceof \stdClass && count((array) $plan) === count($expected), 409);
        foreach ($expected as $key => $value) {
            Guard::require(property_exists($plan, $key) && $plan->$key === $value, 409);
        }

        return array_intersect_key($expected, array_flip(['version', 'required', 'optional', 'simulated']));
    }

    public static function start(Usage $g, int $actor, array $input): array
    {
        $v = $g->visit;
        Guard::require($v?->status === 'PENDING' && ! $v->started_at && ! $v->screening_plan && $g->decision !== null, 409);
        $p = self::latest($g);
        Guard::require(($p?->version ?? 0) === $input['expected_version'], 409);
        $stamp = Time::stamp(now()->timestamp);
        if (! $p) {
            Guard::require(isset($input['changes']) && ! $v->patient_health_profile_id, 409);
            [, $changes] = HealthProfileInput::parse(json_encode(array_diff_key($input, ['context_id' => true]), JSON_THROW_ON_ERROR));
            Guard::require((bool) array_filter($changes, fn ($x) => $x !== null));
            foreach (HealthProfileInput::LISTS as $key) {
                if (isset($changes[$key])) {
                    $changes[$key] = json_encode($changes[$key], JSON_THROW_ON_ERROR);
                }
            }
            $id = DB::table('patient_health_profiles')->insertGetId($changes + ['patient_profile_id' => $g->patient->id, 'version' => 1,
                'recorded_by_user_id' => $actor, 'recorded_at' => $stamp, 'created_at' => $stamp]);
            ScreeningAudit::record($actor, $g->session->id, 'INITIAL_PROFILE_CREATED', (string) $id);
            $p = self::latest($g);
        } else {
            Guard::require(! array_key_exists('changes', $input), 409);
        }
        $plan = self::plan($g->patient->birth_date, $p);
        if ($plan['staff_required']) {
            // Explicit initial answers survive as an immutable version. Never start an unsupported plan.
            DB::table('visits')->where('id', $v->id)->update(['patient_health_profile_id' => $p->id, 'updated_at' => $stamp]);
            ScreeningAudit::record($actor, $g->session->id, 'PLAN_BLOCKED', $v->id);

            return ['status' => 'PENDING', 'plan' => $plan];
        }
        Guard::require(DB::table('visits')->where('id', $v->id)->where('status', 'PENDING')->update(['patient_health_profile_id' => $p->id,
            'screening_plan' => json_encode($plan, JSON_THROW_ON_ERROR), 'status' => 'IN_PROGRESS', 'started_at' => $stamp, 'updated_at' => $stamp]) === 1, 409);
        ScreeningAudit::record($actor, $g->session->id, 'VISIT_STARTED', $v->id);

        return ['status' => 'IN_PROGRESS', 'plan' => $plan];
    }

    public static function symptoms(string $visit, string $context, int $actor, array $answers, int $expected): array
    {
        $last = DB::table('visit_symptoms')->where('visit_id', $visit)->orderByDesc('revision')->lockForUpdate()->first(['revision']);
        Guard::require(($last?->revision ?? 0) === $expected && $expected < 2147483647, 409);
        foreach (['danger_signs', 'symptoms'] as $key) {
            if (isset($answers[$key])) {
                $answers[$key] = json_encode($answers[$key], JSON_THROW_ON_ERROR);
            }
        }
        $stamp = Time::stamp(now()->timestamp);
        $id = DB::table('visit_symptoms')->insertGetId($answers + ['revision' => $expected + 1, 'visit_id' => $visit,
            'recorded_by_user_id' => $actor, 'observed_at' => $stamp, 'created_at' => $stamp]);
        ScreeningAudit::record($actor, $context, 'SYMPTOMS_RECORDED', (string) $id);

        return ['revision' => $expected + 1];
    }

    /** Downstream evidence contract unavailable. No public route. */
    public static function complete(): never
    {
        throw new Guard(409);
    }
}
