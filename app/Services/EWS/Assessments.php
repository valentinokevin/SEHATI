<?php

declare(strict_types=1);

namespace App\Services\EWS;

use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\Usage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Assessments
{
    private const COMPLAINT_RED = ['EWS-37-01','EWS-37-02','EWS-37-03','EWS-37-04','EWS-37-05','EWS-37-06'];
    private const AGE_RED = ['EWS-36-19','EWS-36-20','EWS-36-21'];
    private const GREEN = 'EWS-37-11';

    /** Preserve F3.3 assistance if the assessment fails after authoritative exhaustion. */
    public static function afterExhaustion(Usage $graph): void
    {
        try {
            DB::transaction(static fn () => self::refresh($graph));
        } catch (\Throwable) {
            DB::table('audit_logs')->insert([
                'actor_type' => 'SYSTEM', 'action' => 'EWS_REEVALUATION_REQUIRED',
                'resource_type' => 'visit', 'resource_id' => $graph->visit->id,
                'correlation_id' => $graph->session->id, 'occurred_at' => now()->toIso8601String(),
                'metadata' => '{"simulated":true}',
            ]);
        }
    }

    /** The caller owns the authorized Visit graph and the transaction. */
    public static function refresh(Usage $graph, ?int $actor = null, ?array $command = null): ?object
    {
        Guard::require(DB::transactionLevel() > 0, 503);
        $visit = DB::table('visits')->where('id', $graph->visit->id)->first();
        Guard::require($graph->decision && !$graph->session->closed_at && !$graph->decision->revoked_at
            && in_array($visit->status, ['PENDING','IN_PROGRESS'], true), 409);
        // Start can transition the Visit in the transaction after Usage was constructed.
        foreach ((array) $visit as $key => $value) {
            $graph->visit->$key = $value;
        }
        $latest = self::latest($visit->id);
        $previous = $latest ? json_decode($latest->input_snapshot, true, 32, JSON_THROW_ON_ERROR) : [];
        [$snapshot, $values] = VisitEvidence::read($graph, $previous);
        if ($visit->status === 'PENDING' && $snapshot['symptom_id'] === null) {
            return null;
        }

        if ($command !== null) {
            Guard::require($actor !== null && $visit->status === 'IN_PROGRESS'
                && $latest?->revision === $command['expected_revision'], 409);
            foreach ($command['observations'] as $key => $input) {
                $scope = VisitEvidence::scope($snapshot, $values, $key);
                Guard::require($scope !== null && hash_equals($scope, $input['scope']), 409);
                $snapshot['confirmations'][$key] = ['scope' => $scope, 'value' => $input['value'], 'actor' => $actor];
            }
        }

        $catalog = RuleCatalog::load();
        $snapshot += ['catalog_digest' => $catalog->digest, 'source_version' => '1.0-demo',
            'reference_versions' => ReferenceAvailability::unavailable()->versions()];
        $fingerprint = hash('sha256', json_encode(self::canonical($snapshot), JSON_THROW_ON_ERROR));
        if ($latest && hash_equals($previous['fingerprint'], $fingerprint)) {
            return $latest;
        }
        [$results, $level, $complete, $status, $missing] = self::evaluate($catalog, $snapshot, $values);
        $id = (string) Str::uuid();
        $stamp = now()->toIso8601String();
        $row = [
            'id' => $id, 'visit_id' => $visit->id, 'revision' => ($latest?->revision ?? 0) + 1,
            'rule_version' => $catalog->release, 'completeness' => $complete ? 'COMPLETE' : 'INCOMPLETE',
            'evaluation_status' => $status, 'level' => $level, 'clinical_validation' => false,
            'assessed_at' => $stamp, 'created_at' => $stamp,
            'input_snapshot' => json_encode($snapshot + [
                'fingerprint' => $fingerprint, 'prior_assessment_id' => $latest?->id, 'rules' => $results,
            ], JSON_THROW_ON_ERROR),
            'missing_data' => json_encode($missing, JSON_THROW_ON_ERROR),
        ];
        DB::table('ews_assessments')->insert($row);
        $findings = [];
        foreach ($results as $ruleId => $result) {
            if ($result['level'] !== null && $result['local_match'] === true) {
                $findings[] = [
                    'ews_assessment_id' => $id, 'rule_code' => $ruleId, 'level' => $result['level'],
                    'message' => $catalog->rules()[$ruleId]['response'],
                    'evidence_snapshot' => json_encode($result + [
                        'parameters' => self::parameters($catalog->definition($ruleId)['predicate']),
                    ], JSON_THROW_ON_ERROR), 'created_at' => $stamp,
                ];
            }
        }
        if ($findings !== []) {
            DB::table('ews_findings')->insert($findings);
        }
        DB::table('audit_logs')->insert([
            'actor_type' => $actor === null ? 'SYSTEM' : 'HUMAN', 'actor_user_id' => $actor,
            'action' => 'EWS_ASSESSMENT_RECORDED', 'resource_type' => 'ews_assessment', 'resource_id' => $id,
            'correlation_id' => $graph->session->id, 'occurred_at' => $stamp, 'metadata' => '{"simulated":true}',
        ]);

        return (object) $row;
    }

    private static function evaluate(RuleCatalog $catalog, array $snapshot, array $values): array
    {
        $p = $snapshot['profile'];
        $identity = $snapshot['identity'];
        $profile = new ProfileContext($snapshot['reference_date'], $identity['birth_date'], $identity['sex'],
            $p['pregnant'], $p['postpartum'], neonatal: $p['neonatal'], oxygenTarget: $p['oxygen_target']);
        $facts = $snapshot['reported_facts'];
        foreach ($snapshot['confirmations'] as $key => $record) {
            $facts[$key] = $record['value'];
        }
        $results = [];
        $source = $catalog->rules();
        $references = ReferenceAvailability::unavailable();
        foreach ($source as $id => $row) {
            if ($row['level'] === 'Merah') {
                $results[$id] = $catalog->evaluate($id, $profile, $values, $facts, $references);
            }
        }
        $red = static fn (array $ids) => RuleCondition::any(array_map(fn ($id) => $results[$id]['eligible'], $ids));
        $facts['global_red'] = $red(array_keys($results));
        $facts['danger_signs'] = RuleCondition::any([$red(self::COMPLAINT_RED), $facts['reported_danger_signs']]);
        $facts['age_or_complaint_red'] = $red([...self::AGE_RED, ...self::COMPLAINT_RED]);
        $facts['urgent_trigger'] = RuleCondition::any([$facts['global_red'], $facts['urgent_observation'] ?? null]);
        foreach ($source as $id => $row) {
            if (!isset($results[$id]) && $id !== self::GREEN) {
                $results[$id] = $catalog->evaluate($id, $profile, $values, $facts, $references);
            }
        }

        $required = $snapshot['plan']['required'] ?? [];
        $missing = [];
        foreach ($required as $code) {
            if (!isset($values[$code])) {
                $missing[] = ['parameter' => $code, 'reason' => $snapshot['quality'][$code]];
            }
        }
        foreach ($snapshot['danger_conflicts'] as $fact => $_) {
            $missing[] = ['fact' => $fact, 'reason' => 'conflicting_danger_evidence'];
        }
        $complete = $snapshot['plan'] !== null && $missing === [];
        $results[self::GREEN] = $catalog->green($results, $complete, $facts['staff_concern'] ?? null,
            $snapshot['plan'] === null ? null : false, null);
        $results = array_replace(array_fill_keys(array_keys($source), null), $results);
        if ($snapshot['plan'] === null) {
            $missing[] = ['reason' => 'routine_plan_unavailable'];
        }
        $level = null;
        $levels = [];
        foreach ($results as $id => $result) {
            if ($result['eligible'] === true) {
                $levels[] = $result['level'];
            }
            if ($result['outcome'] === 'not_evaluable') {
                foreach ($result['reasons'] as $reason) {
                    $missing[] = ['rule_id' => $id, 'reason' => $reason];
                }
            }
        }
        foreach (['RED','YELLOW','GREEN'] as $candidate) {
            if (in_array($candidate, $levels, true)) {
                $level = $candidate;
                break;
            }
        }
        $complete = $complete && $missing === [] && $results['EWS-36-23']['outcome'] === 'match'
            && $results['EWS-36-24']['outcome'] === 'match';
        $status = $complete ? 'EVALUATED' : 'PARTIAL';

        return [$results, $level, $complete, $status, $missing];
    }

    private static function parameters(bool|array $expression): array
    {
        if (is_bool($expression)) {
            return [];
        }
        [$operator, $field] = $expression;
        if (in_array($operator, ['and','or','not'], true)) {
            return array_values(array_unique(array_merge(...array_map(self::parameters(...), array_slice($expression, 1)))));
        }

        return in_array($operator, ['present','fact','reference','lt','lte','gt','gte','range'], true) ? [$field] : [];
    }

    public static function latest(string $visit): ?object
    {
        return DB::table('ews_assessments')->where('visit_id', $visit)->orderByDesc('revision')->first();
    }

    private static function canonical(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(static fn ($item) => is_array($item) ? self::canonical($item) : $item, $value);
    }
}
