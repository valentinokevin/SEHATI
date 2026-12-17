<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Http\Requests\MeasurementInput;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Usage, VisitCare};
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

final class Manual
{
    public static function record(Usage $graph, int $actor, array $input): array
    {
        $group = $input['group'];
        $members = Attempts::members($group);
        Guard::require(count($members) === count($input['values']) && (bool) $members);
        $plan = VisitCare::operationalPlan($graph);
        $rows = [];
        $stamp = now()->toIso8601String();
        $visit = $graph->visit->id;
        foreach ($members as $parameter) {
            [, $unit, $code] = Catalog::PARAMETERS[$parameter];
            $raw = $input['values'][$parameter] ?? null;
            Guard::require(is_string($raw) && in_array($code, [...$plan['required'], ...$plan['optional']], true));
            $value = MeasurementInput::decimal($raw);
            Guard::require($parameter !== 'spo2' || (int) str_replace('.', '', $value) <= 1000000);
            $id = Uuid::uuid5($input['request_id'], $parameter)->toString();
            $row = ['id' => $id, 'visit_id' => $visit, 'recorded_by_user_id' => $actor,
                'acquisition_id' => count($members) === 2 ? $input['request_id'] : null,
                'parameter' => $parameter, 'value' => $value, 'unit' => $unit, 'quality' => 'VALID',
                'source' => 'MANUAL', 'method' => 'KADER_MANUAL'];
            $row['payload_hash'] = hash('sha256', json_encode($row + ['reason' => 'SENSOR_EXHAUSTED'], JSON_THROW_ON_ERROR));
            $old = DB::table('measurements')->where('id', $id)->where('visit_id', $visit)->first();
            if ($old) {
                Guard::require(hash_equals($old->payload_hash, $row['payload_hash']), 409);
            } else {
                $prior = Attempts::effective($visit, $parameter);
                Guard::require($prior?->quality === 'UNAVAILABLE' && $prior->method === 'ATTEMPTS_EXHAUSTED', 409);
                $rows[] = $row + ['prior_event_id' => $prior->id, 'received_at' => $stamp, 'measured_at' => $stamp];
            }
        }
        if (!$rows) {
            return ['status' => 'duplicate'];
        }
        Guard::require(count($rows) === count($members), 409);
        if (count($members) === 2) {
            $lock = DB::selectOne('select pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) as acquired',
                ['sehati.measurement.acquisition_id', $input['request_id']]);
            Guard::require($lock->acquired === true, 409);
            Guard::require(!DB::table('measurements')->where('acquisition_id', $input['request_id'])->exists(), 409);
        }
        DB::table('measurements')->insert($rows);
        DB::table('audit_logs')->insert(['actor_type' => 'HUMAN', 'actor_user_id' => $actor, 'action' => 'MEASUREMENT_MANUAL_RECORDED',
            'resource_type' => 'measurement_group', 'resource_id' => $input['request_id'], 'correlation_id' => $graph->session->id,
            'occurred_at' => $stamp, 'metadata' => '{"reason":"SENSOR_EXHAUSTED","simulated":true}']);
        \App\Services\EWS\Assessments::refresh($graph);

        return ['status' => 'accepted'];
    }
}
