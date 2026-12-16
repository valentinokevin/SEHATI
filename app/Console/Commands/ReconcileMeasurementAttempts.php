<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\Measurement\{Attempts, Ingestion};
use App\Services\Patient\PatientServiceException;
use App\Services\Identity\IdentityServiceException;
use App\Services\Screening\{Usage, VisitCare};
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class ReconcileMeasurementAttempts extends Command
{
    protected $signature = 'sehati:measurement-timeouts';

    protected $description = 'Reconcile expired simulated screening attempts';

    public function handle(): int
    {
        $due = DB::table('measurement_retry_attempts as a')->join('visits as v', 'v.id', '=', 'a.visit_id')
            ->where('v.status', 'IN_PROGRESS')->where('a.status', 'OPEN')->where('a.deadline_at', '<=', now()->toIso8601String())
            ->orderBy('a.deadline_at')->limit(300)->get(['a.id','a.device_id','a.visit_id']);
        $failed = false;
        foreach ($due as $attempt) {
            try {
                DB::transaction(function () use ($attempt) {
                    DB::statement("SET LOCAL lock_timeout = '3s'");
                    // Match the technical writer's device-before-kiosk lock order.
                    Device::query()->whereKey($attempt->device_id)->lockForUpdate()->firstOrFail();
                    $graph = Usage::measurement(Ingestion::context($attempt->visit_id), $attempt->visit_id);
                    VisitCare::operationalPlan($graph);
                    Attempts::reconcile($graph, $attempt->id);
                });
            } catch (PatientServiceException|IdentityServiceException) {
                // Loss of authority forbids clinical escalation and evidence writes.
                continue;
            } catch (\Throwable) {
                $failed = true;
            }
        }
        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
