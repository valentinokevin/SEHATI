<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\Usage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Assistance
{
    public static function escalate(Usage $graph, string $attempt): void
    {
        $pending = DB::table('assistance_requests')->where('visit_id', $graph->visit->id)
            ->where('reason', 'MEASUREMENT_EXHAUSTED')->whereIn('status', ['REQUESTED','ACKNOWLEDGED'])->exists();
        if (!$pending) {
            self::create((string) Str::uuid(), $graph->visit, $graph->session->id, null, 'MEASUREMENT_EXHAUSTED', $attempt);
        }
    }

    public static function create(string $id, object $visit, string $context, ?int $actor, string $reason, ?string $attempt = null): array
    {
        $row = ['id' => $id, 'kiosk_id' => $visit->kiosk_id, 'kiosk_session_id' => $context,
            'visit_id' => $visit->id, 'requested_by_user_id' => $actor, 'reason' => $reason];
        $hash = hash('sha256', json_encode($row + ['attempt' => $attempt], JSON_THROW_ON_ERROR));
        $old = DB::table('assistance_requests')->where('id', $id)->where('visit_id', $visit->id)->first();
        if ($old) {
            Guard::require(hash_equals($old->payload_hash, $hash), 409);
            return self::view($old);
        }
        $stamp = now()->toIso8601String();
        DB::table('assistance_requests')->insert($row + ['payload_hash' => $hash, 'requested_at' => $stamp,
            'received_at' => $stamp, 'created_at' => $stamp, 'updated_at' => $stamp]);
        self::audit($id, $context, 'REQUESTED', $actor);
        return self::view((object) ($row + ['status' => 'REQUESTED', 'requested_at' => $stamp]));
    }

    public static function view(object $row): array
    {
        return ['id' => $row->id, 'visit_id' => $row->visit_id, 'reason' => $row->reason,
            'status' => $row->status, 'requested_at' => gmdate('c', strtotime($row->requested_at))];
    }

    public static function transition(int $kiosk, string $id, int $actor, string $action): array
    {
        $row = DB::table('assistance_requests')->where('kiosk_id', $kiosk)->where('id', $id)->lockForUpdate()->first();
        Guard::require($row !== null, 403);
        $stamp = now()->toIso8601String();
        $next = $action === 'ACKNOWLEDGE' ? 'ACKNOWLEDGED' : 'RESOLVED';
        $prefix = $action === 'ACKNOWLEDGE' ? 'acknowledged' : 'resolved';
        if ($row->status === $next) {
            Guard::require($row->{$prefix.'_by_user_id'} === $actor, 409);
            return self::view($row);
        }
        Guard::require($row->status === ($next === 'ACKNOWLEDGED' ? 'REQUESTED' : 'ACKNOWLEDGED'), 409);
        $fields = ['status' => $next, 'updated_at' => $stamp, $prefix.'_at' => $stamp, $prefix.'_by_user_id' => $actor];
        if ($next === 'RESOLVED') {
            $fields['resolution_note'] = 'HANDLED_BY_KADER';
        }
        DB::table('assistance_requests')->where('id', $id)->update($fields);
        self::audit($id, $row->kiosk_session_id, $next, $actor);
        $row->status = $next;
        return self::view($row);
    }

    private static function audit(string $id, ?string $context, string $status, ?int $actor): void
    {
        DB::table('audit_logs')->insert(['actor_type' => $actor ? 'HUMAN' : 'SYSTEM', 'actor_user_id' => $actor,
            'action' => 'ASSISTANCE_'.$status, 'resource_type' => 'assistance_request', 'resource_id' => $id,
            'correlation_id' => $context, 'occurred_at' => now()->toIso8601String(), 'metadata' => '{"simulated":true}']);
    }
}
