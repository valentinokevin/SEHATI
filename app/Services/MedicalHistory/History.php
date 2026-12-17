<?php

declare(strict_types=1);

namespace App\Services\MedicalHistory;

use App\Enums\Role;
use App\Models\{User, Visit};
use App\Services\Auth\ResourceScope;
use App\Services\Measurement\{Attempts, Catalog};
use App\Services\Synchronization\Events;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class History
{
    public function scope(User $actor)
    {
        return app(ResourceScope::class)->history($actor)->withScreeningConsent()
            ->when($actor->role === Role::WARGA, fn ($query) => $query->where('visits.status', 'COMPLETED'));
    }

    public function detail(User $actor, Visit $visit): array
    {
        $id = $visit->id;
        $area = fn (string $table) => DB::table($table)->where('visit_id', $id);
        $effective = [];
        foreach (array_keys(Catalog::PARAMETERS) as $parameter) {
            $row = Attempts::effective($id, $parameter);
            if ($row) {
                $effective[$row->id] = true;
            }
        }
        $assessments = $area('ews_assessments')->orderByDesc('revision')->simplePaginate(15, [
            'id','revision','rule_version','assessed_at','completeness','evaluation_status','level','missing_data',
        ], 'ews_page');
        $prescriptions = $area('prescriptions')->whereIn('status', ['ISSUED','CANCELLED'])
            ->orderByDesc('version')->orderBy('id')->simplePaginate(15, [
                'id','status','version','doctor_review_id','prior_prescription_id','issued_at','cancelled_at',
                'instructions','cancellation_reason',
            ], 'prescription_page');
        $appointments = app(ResourceScope::class)->appointments($actor)->where('visit_id', $id)
            ->orderByDesc('start_at')->orderBy('id')->simplePaginate(15, ['id','start_at','status'], 'consultation_page');
        return [
            'effective' => $effective,
            'measurements' => $area('measurements')->orderByDesc('measured_at')->orderBy('id')->simplePaginate(25, [
                'id','parameter','value','unit','quality','source','method','measured_at','prior_event_id',
            ], 'measurement_page'),
            'assessments' => $assessments,
            'findings' => DB::table('ews_findings')->whereIn('ews_assessment_id', $assessments->pluck('id'))
                ->orderBy('rule_code')->get(['ews_assessment_id','rule_code','level','message'])->groupBy('ews_assessment_id'),
            'reviews' => $area('doctor_reviews')->where('status', 'COMPLETED')->orderByDesc('revision')
                ->simplePaginate(15, ['id','revision','completed_at','instructions','follow_up','revision_reason'], 'review_page'),
            'prescriptions' => $prescriptions,
            'items' => DB::table('prescription_items')->whereIn('prescription_id', $prescriptions->where('status','ISSUED')->pluck('id'))
                ->orderBy('line_number')->get(['prescription_id','medication_name','dosage_text','frequency_text','duration_text','quantity_text','instructions'])->groupBy('prescription_id'),
            'consultations' => $appointments,
            'records' => DB::table('consultation_records')->whereIn('appointment_id', $appointments->pluck('id'))
                ->when($actor->role === Role::DOKTER, fn ($query) => $query->where('doctor_user_id', $actor->id))
                ->orderByDesc('revision')->get(['appointment_id','revision','notes','follow_up','recorded_at'])->groupBy('appointment_id'),
            'assistance' => $area('assistance_requests')->orderByDesc('requested_at')->orderBy('id')
                ->simplePaginate(15, ['reason','status','requested_at','acknowledged_at','resolved_at'], 'assistance_page'),
            'referrals' => $area('referrals')->orderByDesc('referred_at')->orderBy('id')
                ->simplePaginate(15, ['facility_name','reason','instructions','status','resolution_note','referred_at','resolved_at'], 'referral_page'),
            'sync' => Events::status($id)->simplePaginate(25, ['*'], 'sync_page'),
        ];
    }

    public static function audit(User $actor, string $action, ?string $visit = null): void
    {
        if (!$actor->exists) {
            return;
        }
        DB::table('audit_logs')->insert([
            'actor_type' => 'HUMAN', 'actor_user_id' => $actor->id, 'action' => $action,
            'resource_type' => $visit ? 'visit' : 'history', 'resource_id' => $visit ?? (string) $actor->id,
            'correlation_id' => $visit ?? (string) Str::uuid(), 'occurred_at' => now()->toIso8601String(),
        ]);
    }
}
