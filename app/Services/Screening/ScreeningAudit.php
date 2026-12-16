<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Services\Identity\IdentityRules;
use Illuminate\Support\Facades\DB;

final class ScreeningAudit
{
    public static function record(int $actor, string $context, string $action, string $resource): void
    {
        $type = match ($action) {
            'KIOSK_ACTIVATED','KIOSK_CLOSED' => 'kiosk',
            'SCREENING_TRANSFERRED','SCREENING_BOUND','BINDING_ISSUED','SCREENING_HANDOVER','SCREENING_RELEASED' => 'kiosk_session',
            'SCREENING_ACCEPTED','SCREENING_DECLINED','SCREENING_WITHDRAWN' => 'consent',
            'PLAN_BLOCKED','VISIT_PENDING','VISIT_STARTED','VISIT_CANCELLED' => 'visit',
            'INITIAL_PROFILE_CREATED' => 'patient_health_profile',
            'SYMPTOMS_RECORDED' => 'visit_symptom',
        };
        DB::table('audit_logs')->insert(['actor_type' => 'HUMAN', 'actor_user_id' => $actor, 'action' => $action, 'resource_type' => $type,
            'resource_id' => $resource, 'correlation_id' => $context, 'occurred_at' => IdentityRules::stamp(now()->timestamp), 'metadata' => '{"simulated":true}']);
    }
}
