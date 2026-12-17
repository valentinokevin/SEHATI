<?php

declare(strict_types=1);

namespace App\Services\Measurement;

use App\Models\Device;
use App\Services\Auth\DeviceTokenService as Tokens;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Usage, VisitCare};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

final class Ingestion
{
    public static function context(string $visit, ?int $kiosk = null): string
    {
        $ids = DB::table('kiosk_sessions')->where('visit_id', $visit)->where('kind', 'SCREENING')
            ->when($kiosk, fn ($q) => $q->where('kiosk_id', $kiosk))->whereNull('closed_at')->pluck('id');
        Guard::require($ids->count() === 1, 403);

        return $ids->first();
    }

    public static function eligible(string $visit, Device $device): Usage
    {
        $g = Usage::measurement(self::context($visit, $device->kiosk_id), $visit);
        Guard::require($g->visit->kiosk_id === $device->kiosk_id && $device->simulated && $device->is_authorized
            && $device->status->value === 'READY', 403);

        return $g;
    }

    private static function credential(Request $r, Device $device): PersonalAccessToken
    {
        $token = $device->tokens()->whereKey($r->attributes->get('sehati.technical_token_id'))->lockForUpdate()->first();
        Guard::require($token && hash_equals($token->token, hash('sha256', explode('|', $r->bearerToken(), 2)[1]))
            && $token->created_at && $token->expires_at && $token->expires_at->gt(now())
            && $token->expires_at->lte($token->created_at->copy()->addMinutes(Tokens::MAX_MINUTES)), 401);
        Guard::require($token->name === Tokens::tokenName($device) && Tokens::validAbilities($device, $token->abilities)
            && in_array(Tokens::MEASURE, $token->abilities, true)
            && (!$r->is('api/v1/sync/events') || in_array(Tokens::SYNC, $token->abilities, true)), 403);

        return $token;
    }

    public function record(Request $r): array
    {
        Guard::require(DB::transactionLevel() > 0, 503);
        $data = $r->attributes->get('sehati.technical_envelope');
        $received = $r->attributes->get('sehati.received');
        $principal = $r->attributes->get('sehati.technical_device');
        Guard::require($data['device_id'] === $principal->id, 403);
        foreach (['event_id', 'acquisition_id'] as $key) {
            if (isset($data[$key])) {
                DB::selectOne('select pg_advisory_xact_lock(hashtext(?),hashtext(?))', ['sehati.measurement.'.$key, $data[$key]]);
            }
        }
        $device = Device::query()->whereKey($principal->id)->lockForUpdate()->first();
        Guard::require($device && $principal->kiosk_id === $device->kiosk_id
            && ($data['kiosk_id'] ?? $device->kiosk_id) === $device->kiosk_id, 403);
        $token = self::credential($r, $device);
        $g = self::eligible($data['visit_id'], $device);
        $plan = VisitCare::operationalPlan($g);
        [$family, , $code] = Catalog::PARAMETERS[$data['parameter']];
        Guard::require(in_array($device->device_type->value, [$family, 'GATEWAY'], true)
            && in_array($code, [...$plan['required'], ...$plan['optional']], true), 403);
        $at = strtotime($data['measured_at']);
        Guard::require($at >= max(strtotime($g->session->opened_at), strtotime($g->visit->started_at)) && $at <= $received);

        $row = [
            'id' => $data['event_id'], 'visit_id' => $g->visit->id, 'device_id' => $device->id,
            'acquisition_id' => $data['acquisition_id'] ?? null, 'parameter' => $data['parameter'],
            'unit' => $data['unit'], 'value' => $data['value'], 'measured_at' => $data['measured_at'],
            'source' => 'SIMULATED', 'method' => 'SIMULATED_'.$device->device_type->value,
            'quality' => $data['quality'], 'error_reason' => $data['error_code'] ?? null,
        ];
        $identity = isset($data['retry_attempt_id']) ? $row + ['retry_attempt_id' => $data['retry_attempt_id']] : $row;
        $row['payload_hash'] = hash('sha256', json_encode(['v1', $device->kiosk_id, $identity], JSON_THROW_ON_ERROR));
        // Look up replay evidence only inside this authorized scope.
        // The global PK handles collisions elsewhere as generic conflicts.
        $existing = DB::table('measurements')->where('id', $row['id'])
            ->where('visit_id', $row['visit_id'])->where('device_id', $device->id)->first(['payload_hash']);
        if ($existing) {
            Guard::require(hash_equals($existing->payload_hash, $row['payload_hash']), 409);
        } else {
            Guard::require(isset($data['retry_attempt_id']) || !$g->visit->managed_measurements, 409);
            $attempt = Attempts::claim($row, $data['retry_attempt_id'] ?? null, $received);
            self::checkAttempt($row, $attempt?->id);
            DB::table('measurements')->insert($row + ['received_at' => gmdate('c', $received)]);
            DB::table('audit_logs')->insert([
                'actor_type' => 'DEVICE', 'actor_device_id' => $device->id,
                'action' => 'MEASUREMENT_RECORDED', 'resource_type' => 'measurement',
                'resource_id' => $row['id'], 'correlation_id' => $g->session->id,
                'occurred_at' => now()->toIso8601String(), 'metadata' => '{"simulated":true}',
            ]);
            if ($attempt && Attempts::result($g, $attempt)) {
                \App\Services\EWS\Assessments::afterExhaustion($g);
            } else {
                \App\Services\EWS\Assessments::refresh($g);
            }
        }
        Guard::require($token->expires_at->gt(now()), 401);

        return ['event_id' => $row['id'], 'status' => $existing ? 'duplicate' : 'accepted', 'quality' => $row['quality']];
    }

    // The Visit lock serializes different event IDs. A pair reserves both slots.
    private static function checkAttempt(array $row, ?string $attempt): void
    {
        $p = $row['parameter'];
        $visit = DB::table('measurements')->where('visit_id', $row['visit_id'])->where('retry_attempt_id', $attempt);
        Guard::require(!(clone $visit)->where('parameter', $p)->exists(), 409);
        $pair = Catalog::pair($p);
        if (!$pair) {
            return;
        }
        $members = DB::table('measurements')->where('acquisition_id', $row['acquisition_id'])->get();
        Guard::require($members->count() <= 1, 409);
        foreach ($members as $member) {
            Guard::require($member->visit_id === $row['visit_id'] && $member->device_id === $row['device_id'], 403);
            Guard::require(in_array($member->parameter, $pair, true) && $member->source === $row['source']
                && $member->retry_attempt_id === $attempt && $member->method === $row['method'] && strtotime($member->measured_at) === strtotime($row['measured_at']), 409);
        }
        Guard::require($visit->whereIn('parameter', $pair)->count() === $members->count(), 409);
    }
}
