<?php

declare(strict_types=1);

namespace App\Services\MedicalHistory;

use App\Services\Auth\SyntheticNik;
use App\Services\Screening\Binding;
use Carbon\CarbonImmutable;
use Database\Seeders\SeedSafety;
use Illuminate\Support\Str;
use RuntimeException;

final class Retention
{
    public function purge(string $id, string $finalDemo, bool $execute): bool
    {
        $db = SeedSafety::accounts();
        if (!Str::isUuid($id) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $finalDemo)) {
            throw new RuntimeException('An exact Visit UUID and final demo date are required.');
        }
        $demo = CarbonImmutable::createFromFormat('!Y-m-d', $finalDemo, 'Asia/Jakarta');
        if (!$demo || $demo->format('Y-m-d') !== $finalDemo || now()->lt($demo->addDays(91))) {
            throw new RuntimeException('The 90-day post-demo retention period has not elapsed.');
        }

        return $db->transaction(function () use ($db, $id, $demo, $execute, $finalDemo) {
            $db->statement("SET LOCAL lock_timeout = '3s'");
            $visit = $db->table('visits')->where('id', $id)->lockForUpdate()->first();
            if (!$visit || !in_array($visit->status, ['COMPLETED','CANCELLED'], true)
                || !($ended = $visit->completed_at ?? $visit->cancelled_at)
                || CarbonImmutable::parse($ended)->gte($demo->addDay())) {
                throw new RuntimeException('Visit is outside the eligible terminal demo cohort.');
            }
            $patient = $db->table('patient_profiles')->where('id', $visit->patient_profile_id)->value('synthetic_identity');
            if (!SyntheticNik::isClinicalFixture($patient)) {
                throw new RuntimeException('Visit is outside the approved synthetic identity cohort.');
            }
            $sessions = $db->table('kiosk_sessions')->where('visit_id', $id);
            $appointments = $db->table('appointments')->where('visit_id', $id);
            if ((clone $sessions)->whereNull('closed_at')->exists()
                || (clone $appointments)->whereIn('status', ['BOOKED','IN_PROGRESS'])->exists()) {
                throw new RuntimeException('Visit still has open resources.');
            }
            if (!$execute) {
                return false;
            }

            $area = fn (string $table) => $db->table($table)->where('visit_id', $id);
            $sessionIds = (clone $sessions)->select('id');
            $consents = $db->table('consents')->where(fn ($query) => $query->where('visit_id', $id)
                ->orWhereIn('kiosk_session_id', $sessionIds));
            $db->table('consultation_records')->whereIn('appointment_id', (clone $appointments)->select('id'))->delete();
            $db->table('prescription_items')->whereIn('prescription_id', $area('prescriptions')->select('id'))->delete();
            $db->table('ews_findings')->whereIn('ews_assessment_id', $area('ews_assessments')->select('id'))->delete();
            $db->table('identity_verifications')->whereIn('kiosk_session_id', $sessionIds)->delete();
            foreach (['referrals','prescriptions','doctor_reviews','ews_assessments','assistance_requests','measurements',
                'measurement_retry_attempts','visit_symptoms','synchronization_records'] as $table) {
                $area($table)->delete();
            }
            // Shared guardian proofs or other cross-Visit references cause FK rollback.
            $consents->delete();
            foreach ((clone $sessions)->pluck('id') as $context) {
                Binding::forget($context);
            }
            $sessions->delete();
            $appointments->delete();
            $db->table('visits')->where('id', $id)->delete();
            $db->table('audit_logs')->insert([
                'actor_type' => 'SYSTEM', 'action' => 'SYNTHETIC_VISIT_PURGED', 'resource_type' => 'visit',
                'resource_id' => $id, 'correlation_id' => $id, 'occurred_at' => now()->toIso8601String(),
                'metadata' => json_encode(['final_demo' => $finalDemo, 'retention_days' => 90], JSON_THROW_ON_ERROR),
            ]);
            return true;
        });
    }
}
