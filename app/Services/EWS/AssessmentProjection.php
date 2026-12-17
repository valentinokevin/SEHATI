<?php

declare(strict_types=1);

namespace App\Services\EWS;

use App\Enums\Role;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Support\Facades\DB;

final class AssessmentProjection
{
    public static function view(string $visit, ?int $revision, Role $role, bool $confirmationAllowed = false): array
    {
        $latest = Assessments::latest($visit);
        $row = $latest;
        if ($revision !== null) {
            $row = DB::table('ews_assessments')->where('visit_id', $visit)->where('revision', $revision)->first();
            Guard::require($row !== null, 403);
        }
        $marker = DB::table('audit_logs')->where('resource_type','visit')->where('resource_id',$visit)
            ->where('action','EWS_REEVALUATION_REQUIRED')->max('id');
        $afterMarker = $latest && DB::table('audit_logs')->where('resource_type','ews_assessment')
            ->where('resource_id',$latest->id)->where('action','EWS_ASSESSMENT_RECORDED')->where('id','>', $marker ?? 0)->exists();
        $stale = $marker !== null && !$afterMarker;
        if ($stale && $revision === null) {
            $row = null;
        }
        $snapshot = $row ? json_decode($row->input_snapshot, true, 32, JSON_THROW_ON_ERROR) : [];
        $findings = [];
        if ($row) {
            $records = DB::table('ews_findings')->where('ews_assessment_id', $row->id)->orderBy('id')->get();
            foreach ($records as $finding) {
                $trace = json_decode($finding->evidence_snapshot, true, 16, JSON_THROW_ON_ERROR);
                $findings[] = ['rule_id' => $finding->rule_code, 'level' => $finding->level, 'reason' => $finding->message]
                    + array_intersect_key($trace, array_flip(['local_match','guard_satisfied','eligible','reasons','parameters']));
            }
        }
        $data = [
            'visit_id' => $visit, 'assessment_id' => $row?->id, 'revision' => $row?->revision,
            'is_current' => !$stale && $row !== null && $row->id === $latest->id, 'level' => $row?->level,
            'evaluation_status' => $row?->evaluation_status ?? ($stale ? 'PARTIAL' : 'NOT_EVALUATED'),
            'completeness' => $row?->completeness ?? 'INCOMPLETE', 'data_quality' => $snapshot['quality'] ?? [],
            'missing_data' => $row ? json_decode($row->missing_data, true, 16, JSON_THROW_ON_ERROR)
                : ($stale ? [['reason' => 'assessment_unavailable']] : []),
            'findings' => $findings, 'rule_version' => $row?->rule_version, 'catalog_digest' => $snapshot['catalog_digest'] ?? null,
            'source_version' => $snapshot['source_version'] ?? null, 'assessed_at' => $row?->assessed_at, 'clinical_validation' => false,
            'required_follow_up' => match ($row?->level) {
                'RED' => 'IMMEDIATE_ASSISTANCE', 'YELLOW' => 'CLINICAL_REVIEW', 'GREEN' => 'ROUTINE',
                default => 'RESOLVE_REQUIRED_EVIDENCE',
            },
        ];
        if ($role === Role::DOKTER) {
            $data['rule_trace'] = array_values($snapshot['rules'] ?? []);
            $data['reference_versions'] = $snapshot['reference_versions'] ?? [];
        }
        if ($role !== Role::KADER) {
            $data['measurements'] = [];
            foreach ($snapshot['quality'] ?? [] as $code => $quality) {
                if ($quality === 'valid') {
                    $event = $snapshot['events'][$code];
                    $data['measurements'][$code] = array_intersect_key($event, array_flip(['value','unit','source','measured_at']));
                }
            }
        }
        if (!$stale && $confirmationAllowed && $role === Role::KADER && $row && $row->id === $latest->id) {
            $values = array_filter($snapshot['quality'], static fn ($quality) => $quality === 'valid');
            $data['confirmation_scopes'] = [];
            foreach (VisitEvidence::OBSERVATIONS as $key => $_) {
                $scope = VisitEvidence::scope($snapshot, $values, $key);
                if ($scope !== null) {
                    $data['confirmation_scopes'][$key] = $scope;
                }
            }
        }

        return $data;
    }
}
