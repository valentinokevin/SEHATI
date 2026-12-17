<?php

declare(strict_types=1);

namespace App\Services\Synchronization;

use App\Models\Visit;
use App\Services\Auth\SyntheticNik;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Support\Facades\DB;

final class MockRme
{
    public function mapping(Visit $visit, object $measurement): array
    {
        Guard::require($measurement->visit_id === $visit->id && $measurement->source === 'SIMULATED'
            && SyntheticNik::isClinicalFixture($visit->patientProfile()->value('synthetic_identity')), 403);
        return [
            'Patient' => ['id' => $visit->patient_profile_id],
            'Encounter' => ['id' => $visit->id, 'patient_id' => $visit->patient_profile_id],
            'Observation' => [
                'id' => $measurement->id, 'visit_id' => $visit->id, 'parameter' => $measurement->parameter,
                'unit' => $measurement->unit, 'quality' => $measurement->quality,
                'original_at' => $measurement->measured_at, 'device_id' => $measurement->device_id,
                'source' => $measurement->source, 'method' => $measurement->method,
            ] + ($measurement->quality === 'VALID' && $measurement->value !== null ? ['value' => $measurement->value] : []),
        ];
    }

    public function transfer(Visit $visit, int $doctor, string $event, int $expected): void
    {
        DB::transaction(function () use ($visit, $doctor, $event, $expected) {
            DB::statement("SET LOCAL lock_timeout = '3s'");
            $visit = Visit::query()->withScreeningConsent()->whereKey($visit->id)
                ->where('doctor_user_id', $doctor)->lockForUpdate()->first();
            Guard::require($visit && DB::table('doctor_profiles')->where('user_id', $doctor)->value('is_active'), 403);
            $query = DB::table('synchronization_records')->where('visit_id', $visit->id)
                ->where('id', $event)->where('sync_status', 'SYNCED')->where('target_type', 'measurement');
            $row = (clone $query)->lockForUpdate()->first();
            Guard::require($row !== null, 403);
            if ($row->rme_status === 'ACCEPTED' || $expected < $row->rme_attempt_count) {
                return;
            }
            Guard::require($expected === $row->rme_attempt_count && $expected <= 1
                && in_array($row->rme_status, ['NOT_SENT', 'FAILED'], true), 409);
            $measurement = DB::table('measurements')->where('visit_id', $visit->id)->where('id', $row->target_id)->first();
            Guard::require($measurement !== null, 409);
            $mapping = $this->mapping($visit, $measurement);
            $now = now()->toIso8601String();
            $query->update(['rme_status' => 'PENDING', 'rme_attempt_count' => $expected + 1,
                'rme_last_attempt_at' => $now, 'updated_at' => $now]);

            $reference = $this->respond($mapping, $row->payload_hash, $expected + 1);
            $query->update([
                'rme_status' => $reference ? 'ACCEPTED' : 'FAILED', 'rme_reference' => $reference,
                'rme_accepted_at' => $reference ? $now : null, 'rme_error_code' => $reference ? null : 'MOCK_UNAVAILABLE',
            ]);
            DB::table('audit_logs')->insert([
                'actor_type' => 'HUMAN', 'actor_user_id' => $doctor, 'correlation_id' => $visit->id,
                'action' => $reference ? 'MOCK_RME_ACCEPTED' : 'MOCK_RME_FAILED',
                'resource_type' => 'synchronization', 'resource_id' => $event, 'occurred_at' => $now,
            ]);
        });
    }

    private function respond(array $mapping, string $hash, int $attempt): ?string
    {
        return $attempt === 1 ? null : 'mock-v1-'.hash('sha256', $hash.'|'.$mapping['Observation']['id']);
    }
}
