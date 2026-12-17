<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\MeasurementAction;
use App\Services\Identity\IdentityServiceException;
use App\Services\Measurement\{Ingestion, Progress, Workflow};
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Synchronization\Events;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\DB;

final class MeasurementController
{
    public function store(Request $request, Ingestion $service): JsonResponse
    {
        return $this->respond(fn () => $service->record($request));
    }

    public function sync(Request $request, Events $events, Ingestion $ingestion): JsonResponse
    {
        return $this->respond(fn () => $events->record($request, $ingestion), sync: true);
    }

    public function measurements(Request $request, Progress $progress): JsonResponse
    {
        return $this->respond(fn () => $progress->read($request, true));
    }

    public function validation(Request $request, Progress $progress): JsonResponse
    {
        return $this->respond(fn () => $progress->read($request, false));
    }

    public function workflow(Request $request, Workflow $workflow): JsonResponse
    {
        $operation = $request->route()->defaults['measurement_action'];

        return $this->respond(fn () => $workflow->run($request, $operation,
            $operation === 'list' ? [] : MeasurementAction::parse($request, $operation)));
    }

    private function respond(callable $operation, bool $sync = false): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            $data = DB::transaction(function () use ($operation) {
                DB::statement("SET LOCAL lock_timeout = '3s'");
                $data = $operation();
                Guard::require(DB::transactionLevel() === 1, 503);

                return $data;
            });

            return response()->json(['data' => $data, 'simulated' => true],
                ($data['status'] ?? null) === 'accepted' ? 201 : 200, $headers);
        } catch (Guard $e) {
            $status = $e->status;
        } catch (IdentityServiceException $e) {
            $status = $e->httpStatus;
        } catch (\PDOException $e) {
            $conflicts = $sync ? ['23505'] : ['23505', '55P03', '40P01', '40001'];
            $status = in_array((string) $e->getCode(), $conflicts, true) ? 409 : 503;
        } catch (\Throwable) {
            $status = 503;
        }

        return response()->json(['message' => 'Permintaan pengukuran ditolak.'], $status, $headers);
    }
}
