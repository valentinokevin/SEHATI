<?php

declare(strict_types=1);

namespace App\Services\Doctor;

use App\Enums\Role;
use App\Models\{User, Visit};
use App\Services\Auth\ResourceScope;
use App\Services\EWS\AssessmentProjection;
use App\Services\Measurement\{Attempts, Catalog};
use Illuminate\Support\Facades\DB;

final class ReadModel
{
    public const RX_LABEL = 'Simulasi Resep Digital Dokter — Tidak untuk Penebusan';

    public function __construct(private ResourceScope $scope) {}

    public function queue(User $doctor, array $input): array
    {
        abort_unless($doctor->doctorProfile?->is_active, 403);
        $levels = DB::table('ews_assessments as snapshot')->selectRaw(<<<'SQL'
            DISTINCT ON (snapshot.visit_id) snapshot.visit_id,
            CASE WHEN EXISTS (
                SELECT 1 FROM audit_logs AS marker
                WHERE marker.resource_type = 'visit'
                  AND marker.resource_id = snapshot.visit_id::text
                  AND marker.action = 'EWS_REEVALUATION_REQUIRED'
                  AND NOT EXISTS (
                      SELECT 1 FROM audit_logs AS recorded
                      WHERE recorded.resource_type = 'ews_assessment'
                        AND recorded.resource_id = snapshot.id::text
                        AND recorded.action = 'EWS_ASSESSMENT_RECORDED'
                        AND recorded.id > marker.id
                  )
            ) THEN NULL ELSE snapshot.level END AS level
            SQL
        )->orderBy('snapshot.visit_id')->orderByDesc('snapshot.revision');
        $reviews = DB::table('doctor_reviews')->where('doctor_user_id', $doctor->id)
            ->selectRaw('DISTINCT ON (visit_id) visit_id, status')->orderBy('visit_id')->orderByDesc('revision');
        $query = $this->scope->visits($doctor)->withScreeningConsent()->where('visits.status', '<>', 'CANCELLED')
            ->join('patient_profiles as patient', 'patient.id', '=', 'visits.patient_profile_id')
            ->leftJoinSub($levels, 'ews', 'ews.visit_id', '=', 'visits.id')
            ->leftJoinSub($reviews, 'review', 'review.visit_id', '=', 'visits.id');
        if (isset($input['status'])) $query->whereRaw("coalesce(review.status, 'PENDING') = ?", [$input['status']]);
        if (isset($input['level'])) $query->where('ews.level', $input['level']);
        $page = $query->orderByRaw("case ews.level when 'RED' then 0 when 'YELLOW' then 1 when 'GREEN' then 2 else 3 end")
            ->orderBy('visits.created_at')->orderBy('visits.id')->paginate($input['per_page'] ?? 15, [
                'visits.id','visits.status','visits.created_at','patient.name as patient_name','ews.level',
                DB::raw("coalesce(review.status, 'PENDING') as review_status"),
            ], 'page', $input['page'] ?? 1);

        $schedule = $this->scope->appointments($doctor)->whereIn('visit_id', $page->getCollection()->pluck('id'))
            ->whereIn('status',['BOOKED','IN_PROGRESS','COMPLETED'])->orderBy('start_at')
            ->get(['visit_id','status','start_at','end_at'])->groupBy('visit_id');
        return ['visits'=>$page->getCollection()->map(fn ($row) => [
            'visit_id'=>$row->id,'patient_name'=>$row->patient_name,'level'=>$row->level,
            'review_status'=>$row->review_status, 'visit_status'=>$row->status->value,
            'consultations'=>$schedule->get($row->id, []),
        ])->all(),'page'=>$page->currentPage(),'last_page'=>$page->lastPage(),'total'=>$page->total()];
    }

    public function visit(User $actor, Visit $visit): array
    {
        abort_unless(Visit::query()->withScreeningConsent()->whereKey($visit->id)->exists(), 403);
        $doctor = $actor->role === Role::DOKTER;
        $id = $visit->id;
        $query = DB::table('doctor_reviews')->where('visit_id', $id);
        $published = (clone $query)->where('status','COMPLETED')->orderByDesc('revision')->first();
        $latest = (clone $query)->orderByDesc('revision')->first();
        $rx = DB::table('prescriptions')->where('visit_id', $id);
        $issued = (clone $rx)->where('status','ISSUED')->orderByDesc('issued_at')->first();
        $result = [
            'visit_status'=>$visit->status->value,
            'review'=>$this->review($doctor ? $latest : $published, $doctor),
            'prescription'=>$this->prescription($issued),
            'prescription_label'=>self::RX_LABEL,
        ];
        if (!$doctor) return $result;

        $result['review_revision'] = $latest?->revision ?? 0;
        $result['can_start_review'] = !$latest || $latest->status === 'PENDING' || $latest->doctor_user_id !== $actor->id;
        $result['current_doctor_id'] = $actor->id;
        $result['has_unresolved_prescription'] = (clone $rx)->where('status','DRAFT')->exists();
        $result['draft_prescription'] = $this->prescription((clone $rx)->where('doctor_user_id',$actor->id)->where('status','DRAFT')->first());
        $result['patient'] = DB::table('patient_profiles')->where('id',$visit->patient_profile_id)->first(['name','birth_date','sex']);
        $result['ews'] = AssessmentProjection::view($id, null, Role::DOKTER);
        $result['measurements'] = [];
        foreach (array_keys(Catalog::PARAMETERS) as $parameter) {
            $row = Attempts::effective($id, $parameter);
            if ($row) $result['measurements'][] = array_intersect_key((array)$row, array_flip([
                'parameter','value','unit','quality','source','method','measured_at','prior_event_id',
            ]));
        }
        $symptom = DB::table('visit_symptoms')->where('visit_id',$id)->orderByDesc('revision')
            ->first(['chief_complaint','symptoms','danger_signs','condition_change']);
        $result['symptoms'] = $symptom ? [
            'chief_complaint'=>$symptom->chief_complaint,'condition_change'=>$symptom->condition_change,
            'symptoms'=>json_decode($symptom->symptoms ?? '{}',true),'danger_signs'=>json_decode($symptom->danger_signs ?? '{}',true),
        ] : null;
        $health = DB::table('patient_health_profiles')->where('patient_profile_id',$visit->patient_profile_id);
        if ($visit->patient_health_profile_id) $health->where('id',$visit->patient_health_profile_id);
        $profile = $health->orderByDesc('version')->first(['conditions','routine_medications','allergies','version']);
        $result['health_profile'] = $profile ? [
            'conditions'=>json_decode($profile->conditions ?? 'null',true),
            'routine_medications'=>json_decode($profile->routine_medications ?? 'null',true),
            'allergies'=>json_decode($profile->allergies ?? 'null',true),'version'=>$profile->version,
        ] : null;
        $result['visit_history'] = $this->scope->visits($actor)->withScreeningConsent()->where('patient_profile_id',$visit->patient_profile_id)
            ->whereKeyNot($id)->where('visits.status','COMPLETED')->orderByDesc('completed_at')->limit(10)->get(['id','completed_at']);
        $result['assistance'] = DB::table('assistance_requests')->where('visit_id',$id)->orderBy('requested_at')
            ->get(['reason','status','requested_at','acknowledged_at','resolved_at']);
        $result['sync'] = DB::table('synchronization_records')->where('visit_id',$id)->orderByDesc('received_at')->orderByDesc('id')
            ->first(['sync_status','rme_status','received_at','synced_at']);
        $result['consultations'] = $this->scope->appointments($actor)->where('visit_id',$id)->orderBy('start_at')
            ->get(['id','start_at','end_at','status'])->map(fn ($appointment) => [
                'start_at'=>$appointment->start_at->toIso8601String(),'end_at'=>$appointment->end_at->toIso8601String(),
                'status'=>$appointment->status->value,'records'=>DB::table('consultation_records')
                    ->where('appointment_id',$appointment->id)->where('doctor_user_id',$actor->id)->orderBy('revision')->get(['notes','follow_up','recorded_at']),
            ]);
        $result['referrals'] = DB::table('referrals')->where('visit_id',$id)->orderByDesc('referred_at')->orderByDesc('id')
            ->get(['id','doctor_user_id','facility_name','reason','instructions','status','referred_at','resolution_note']);
        return $result;
    }

    private function review(?object $row, bool $doctor): ?array
    {
        if (!$row) return null;
        $data = array_intersect_key((array)$row, array_flip(['id','revision','status','doctor_user_id','instructions','follow_up','started_at','completed_at']));
        $meta = DB::table('audit_logs')->where('resource_type','review')->where('resource_id',$row->id)->value('metadata');
        $data += array_intersect_key(json_decode($meta ?? '{}',true), array_flip(
            $doctor ? ['assessment','disposition','revision_reason'] : ['disposition']));

        return $data;
    }

    private function prescription(?object $row): ?array
    {
        if (!$row) return null;
        return array_intersect_key((array)$row,array_flip(['id','doctor_review_id','doctor_user_id','version','status','instructions','issued_at']))
            + ['items'=>DB::table('prescription_items')->where('prescription_id',$row->id)->orderBy('line_number')->get([
                'medication_name','dosage_text','frequency_text','duration_text','quantity_text','instructions',
            ])];
    }
}
