<?php

declare(strict_types=1);

namespace App\Services\Synchronization;

use App\Http\Requests\{MeasurementInput, StrictHealthJson};
use App\Services\Measurement\Ingestion;
use App\Services\Auth\SyntheticNik;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class Events
{
    public static function status(string $visit): \Illuminate\Database\Query\Builder
    {
        return DB::table('synchronization_records')->where('visit_id', $visit)->orderByDesc('received_at')->orderByDesc('id')
            ->select(['id', 'original_at', 'received_at', 'sync_status', 'rme_status', 'rme_attempt_count',
                'rme_reference', 'rme_last_attempt_at', 'rme_accepted_at', 'rme_error_code']);
    }

    public static function acknowledgement(string $visit, string $event): ?array
    {
        $row = DB::table('synchronization_records')->where('visit_id', $visit)->where('id', $event)
            ->where('sync_status', 'SYNCED')->first(['id', 'original_at', 'received_at']);
        return $row ? self::receipt($row->id, $row->original_at, $row->received_at) : null;
    }

    private static function receipt(string $event, string $original, string $received): array
    {
        return ['event_id' => $event, 'status' => 'SYNCED',
            'original_at' => gmdate('Y-m-d\TH:i:s\Z', strtotime($original)),
            'received_at' => gmdate('c', strtotime($received))];
    }

    public function record(Request $request, Ingestion $ingestion): array
    {
        $raw = $request->getContent();
        $envelope = StrictHealthJson::parse($raw, $request->header('Content-Type', ''), $request->getQueryString() !== null);
        Guard::require(!array_diff(array_keys($envelope), ['event_id', 'visit_id', 'device_id', 'kiosk_id', 'version', 'original_at', 'payload'])
            && $envelope['version'] === 'v1');
        // Keep the original decimal lexeme for the canonical measurement parser.
        $pattern = <<<'REGEX'
~"payload"\s*:\s*(\{(?:[^{}"\\]++|"(?:[^"\\]++|\\.)*")*\})|"(?:[^"\\]++|\\.)*"(*SKIP)(*F)~s
REGEX;
        Guard::require(preg_match($pattern, $raw, $match) === 1);
        $received = now()->timestamp;
        $event = MeasurementInput::parse($match[1], $received);
        $device = $request->attributes->get('sehati.technical_device');
        $visit = $request->attributes->get('sehati.technical_visit');
        Guard::require($event['visit_id'] === $visit->id && $event['device_id'] === $device->id
            && SyntheticNik::isClinicalFixture($visit->patientProfile()->value('synthetic_identity')), 403);
        $original = new \DateTimeImmutable($envelope['original_at']);
        Guard::require($event['event_id'] === strtolower($envelope['event_id'])
            && $original->format('U.u') === (new \DateTimeImmutable($event['measured_at']))->format('U.u'));
        ksort($event);
        $hash = hash('sha256', json_encode(['v1', $device->kiosk_id, $event], JSON_THROW_ON_ERROR));
        DB::selectOne('select pg_advisory_xact_lock(hashtext(?),hashtext(?))', ['sehati.sync.event', $event['event_id']]);
        $existing = DB::table('synchronization_records')->where('id', $event['event_id'])->first();
        if ($existing) {
            Guard::require($existing->visit_id === $visit->id && (int) $existing->device_id === $device->id
                && $existing->sync_status === 'SYNCED' && hash_equals($existing->payload_hash, $hash), 409);
        }

        $request->attributes->set('sehati.technical_envelope', $event);
        $request->attributes->set('sehati.received', $received);
        $receipt = $ingestion->record($request);
        if (!$existing) {
            DB::table('synchronization_records')->insert([
                'id' => $event['event_id'], 'visit_id' => $visit->id, 'device_id' => $device->id,
                'event_type' => 'MEASUREMENT', 'payload_version' => 'v1', 'target_type' => 'measurement',
                'target_id' => $receipt['event_id'], 'payload_hash' => $hash, 'original_at' => $event['measured_at'],
                'received_at' => gmdate('c', $received), 'synced_at' => gmdate('c', $received),
                'last_attempt_at' => gmdate('c', $received), 'attempt_count' => 1, 'sync_status' => 'SYNCED',
            ]);
            DB::table('audit_logs')->insert([
                'actor_type' => 'DEVICE', 'actor_device_id' => $device->id, 'action' => 'SYNC_ACKNOWLEDGED',
                'correlation_id' => $visit->id, 'resource_type' => 'synchronization', 'resource_id' => $event['event_id'],
                'occurred_at' => now()->toIso8601String(), 'metadata' => '{"simulated":true}',
            ]);
        }

        return self::receipt($event['event_id'], $event['measured_at'], $existing?->received_at ?? gmdate('c', $received));
    }
}
