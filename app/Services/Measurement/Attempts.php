<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Models\Device;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Usage, VisitCare};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Attempts
{
    public static function group(string $parameter): string
    {
        return Catalog::pair($parameter) ? Catalog::PARAMETERS[$parameter][0] : $parameter;
    }

    public static function members(string $group): array
    {
        return Catalog::PAIRS[$group] ?? (isset(Catalog::PARAMETERS[$group]) && !Catalog::pair($group) ? [$group] : []);
    }

    private static function query(string $visit, string $group)
    {
        return DB::table('measurement_retry_attempts')->where('visit_id', $visit)->where('measurement_group', $group);
    }

    public static function open(Usage $graph, Device $device, string $group, string $id, int $actor): array
    {
        $members = self::members($group);
        Guard::require((bool) $members);
        $plan = VisitCare::operationalPlan($graph);
        foreach ($members as $parameter) {
            [$type, , $code] = Catalog::PARAMETERS[$parameter];
            Guard::require(in_array($device->device_type->value, [$type,'GATEWAY'], true)
                && in_array($code, [...$plan['required'], ...$plan['optional']], true), 403);
        }
        $visit = $graph->visit->id;
        $query = self::query($visit, $group);
        $latest = (clone $query)->orderByDesc('attempt_number')->first();
        $replay = (clone $query)->where('id', $id)->first();
        if ($replay) {
            Guard::require($replay->device_id === $device->id && $replay->requested_by_user_id === $actor, 409);

            return self::view($replay);
        }
        $number = $latest ? $latest->attempt_number + 1 : config('measurement_retry.initial_attempt');
        Guard::require(!$latest || ($latest->device_id === $device->id && in_array($latest->status, ['FAILED','TIMED_OUT'], true)), 409);
        Guard::require($number < config('measurement_retry.max_attempts'), 409);
        Guard::require($latest || !DB::table('measurements')->where('visit_id', $visit)->whereIn('parameter', $members)->exists(), 409);
        $clock = now()->timestamp;
        $row = ['id' => $id, 'visit_id' => $visit, 'device_id' => $device->id, 'requested_by_user_id' => $actor,
            'measurement_group' => $group, 'attempt_number' => $number, 'status' => 'OPEN',
            'started_at' => gmdate('c', $clock), 'deadline_at' => gmdate('c', $clock + config('measurement_retry.timeout_seconds'))];
        DB::table('measurement_retry_attempts')->insert($row);
        self::audit($graph, $id, 'MEASUREMENT_ATTEMPT_OPENED', $actor);

        return self::view((object) $row);
    }

    public static function view(object $attempt): array
    {
        return ['attempt_id' => $attempt->id, 'group' => $attempt->measurement_group, 'number' => $attempt->attempt_number,
            'state' => $attempt->status, 'deadline_at' => gmdate('c', strtotime($attempt->deadline_at))];
    }

    public static function claim(array &$row, ?string $id, int $received): ?object
    {
        $query = self::query($row['visit_id'], self::group($row['parameter']));
        if ($id === null) {
            Guard::require(!$query->exists(), 409);

            return null;
        }
        $attempt = $query->where('id', $id)->where('device_id', $row['device_id'])->first();
        Guard::require($attempt !== null, 403);
        Guard::require($attempt->status === 'OPEN' && $received < strtotime($attempt->deadline_at)
            && now()->timestamp < strtotime($attempt->deadline_at), 409);
        Guard::require(strtotime($row['measured_at']) >= strtotime($attempt->started_at), 422);
        if (Catalog::pair($row['parameter'])) {
            Guard::require($row['acquisition_id'] === $attempt->id, 409);
        }
        $prior = self::effective($row['visit_id'], $row['parameter'], $attempt->id);
        $row['retry_attempt_id'] = $attempt->id;
        $row['prior_event_id'] = $prior?->id;

        return $attempt;
    }

    public static function effective(string $visit, string $parameter, ?string $exclude = null): ?object
    {
        $rows = DB::table('measurements')->where('visit_id', $visit)->where('parameter', $parameter)->get();
        $rows = $exclude ? $rows->reject(fn ($r) => $r->retry_attempt_id === $exclude) : $rows;
        if ($rows->isEmpty()) {
            return null;
        }
        $parents = array_filter($rows->pluck('prior_event_id')->all());
        $heads = $rows->reject(fn ($row) => in_array($row->id, $parents, true));
        Guard::require($heads->count() === 1, 409);
        $best = $heads->first();
        $byId = $rows->keyBy('id');
        $seen = [];
        for ($row = $best; $row; $row = $row->prior_event_id ? $byId->get($row->prior_event_id) : null) {
            Guard::require(!isset($seen[$row->id]) && (!$row->prior_event_id || $byId->has($row->prior_event_id)), 409);
            $seen[$row->id] = true;
        }
        Guard::require(count($seen) === $rows->count(), 409);

        return $best;
    }

    public static function result(Usage $graph, object $attempt): bool
    {
        $events = DB::table('measurements')->where('retry_attempt_id', $attempt->id)->get();
        if ($events->contains(fn ($event) => $event->quality === 'RETRY_REQUIRED')) {
            return self::finish($graph, $attempt, 'FAILED');
        } elseif ($events->count() === count(self::members($attempt->measurement_group))) {
            self::finish($graph, $attempt, 'SUCCEEDED');
        }

        return false;
    }

    public static function reconcile(Usage $graph, string $id): void
    {
        $attempts = DB::table('measurement_retry_attempts')->where('visit_id', $graph->visit->id)->where('status', 'OPEN')
            ->where('id', $id)->where('deadline_at', '<=', now()->toIso8601String())->get();
        foreach ($attempts as $attempt) {
            if (self::finish($graph, $attempt, 'TIMED_OUT')) {
                \App\Services\EWS\Assessments::afterExhaustion($graph);
            } else {
                \App\Services\EWS\Assessments::refresh($graph);
            }
        }
    }

    /** The screening caller already holds the kiosk and Visit locks. No device lock or clinical write is needed. */
    public static function cancelOpen(Usage $graph, int $actor): void
    {
        if (!$graph->visit) {
            return;
        }
        $stamp = now()->toIso8601String();
        $rows = DB::select(
            "UPDATE measurement_retry_attempts SET status = 'CANCELLED', finished_at = GREATEST(started_at, ?::timestamptz)
             WHERE visit_id = ? AND status = 'OPEN' RETURNING id",
            [$stamp, $graph->visit->id],
        );
        foreach ($rows as $row) {
            self::audit($graph, $row->id, 'MEASUREMENT_ATTEMPT_CANCELLED', $actor);
        }
    }

    private static function finish(Usage $graph, object $attempt, string $state): bool
    {
        $stamp = now()->toIso8601String();
        Guard::require(DB::table('measurement_retry_attempts')->where('id', $attempt->id)->where('status', 'OPEN')
            ->update(['status' => $state, 'finished_at' => $stamp]) === 1, 409);
        self::audit($graph, $attempt->id, 'MEASUREMENT_ATTEMPT_'.$state);
        if ($state === 'SUCCEEDED' || $attempt->attempt_number + 1 < config('measurement_retry.max_attempts')) {
            return false;
        }

        foreach (self::members($attempt->measurement_group) as $parameter) {
            $prior = self::effective($attempt->visit_id, $parameter);
            $row = ['id' => (string) Str::uuid(), 'visit_id' => $attempt->visit_id, 'device_id' => $attempt->device_id,
                'prior_event_id' => $prior?->id, 'parameter' => $parameter, 'unit' => Catalog::PARAMETERS[$parameter][1],
                'source' => 'SIMULATED', 'method' => 'ATTEMPTS_EXHAUSTED', 'value' => null, 'quality' => 'UNAVAILABLE',
                'error_reason' => 'ATTEMPTS_EXHAUSTED', 'measured_at' => $stamp, 'received_at' => $stamp];
            DB::table('measurements')->insert($row + ['payload_hash' => hash('sha256', json_encode($row, JSON_THROW_ON_ERROR))]);
        }
        Assistance::escalate($graph, $attempt->id);

        return true;
    }

    private static function audit(Usage $graph, string $id, string $action, ?int $actor = null): void
    {
        DB::table('audit_logs')->insert(['actor_type' => $actor ? 'HUMAN' : 'SYSTEM', 'actor_user_id' => $actor,
            'action' => $action, 'resource_type' => 'measurement_attempt', 'resource_id' => $id,
            'correlation_id' => $graph->session->id, 'occurred_at' => now()->toIso8601String(), 'metadata' => '{"simulated":true}']);
    }
}
