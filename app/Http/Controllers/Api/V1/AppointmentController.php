<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StrictHealthJson;
use App\Models\Appointment;
use App\Services\Appointment\Lifecycle;
use App\Services\Patient\PatientServiceException;
use Illuminate\Database\QueryException;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\{DB, Validator};

final class AppointmentController extends Controller
{
    public function book(Request $request, Lifecycle $lifecycle): JsonResponse
    {
        $data = $this->input($request, ['visit_id' => ['required','uuid'], 'slot_id' => ['required','integer','min:1']]);
        return $this->transaction(fn () => $lifecycle->book($request->user(), $request->attributes->get('sehati.authorized_resource'), (int) $data['slot_id']));
    }

    public function show(Request $request, Lifecycle $lifecycle): JsonResponse
    {
        abort_if($request->query->count() > 0, 422);
        return $this->result($lifecycle->view($request->attributes->get('sehati.authorized_resource')));
    }

    public function transition(Request $request, Lifecycle $lifecycle, string $appointment): JsonResponse
    {
        $data = $this->input($request, [
            'action' => ['required','in:JOIN,COMPLETE,CANCEL,NO_SHOW,RELEASE_SCREENING'],
            'reason' => ['required_if:action,CANCEL','prohibited_unless:action,CANCEL','string','max:255'],
            'notes' => ['prohibited_unless:action,COMPLETE','string','max:2000'],
        ], $request->user()->role !== Role::WARGA);
        abort_unless(\Illuminate\Support\Str::isUuid($appointment), 403);
        $row = Appointment::query()->find($appointment);
        abort_unless($row, 403);

        return $this->transaction(fn () => $lifecycle->transition($request->user(), $row, $data));
    }

    private function input(Request $request, array $rules, bool $staff = true): array
    {
        try {
            $data = StrictHealthJson::parse($request->getContent(), (string) $request->header('Content-Type'), $request->query->count() > 0);
        } catch (PatientServiceException $e) {
            abort($e->status);
        }
        abort_if(array_diff(array_keys($data), array_keys($rules)), 422);
        if (!$staff) $rules['reason'] = ['prohibited'];
        return Validator::make($data, $rules)->validate();
    }

    private function transaction(callable $action): JsonResponse
    {
        try {
            return $this->result(DB::transaction(function () use ($action) {
                DB::statement("SET LOCAL lock_timeout = '3s'");
                return $action();
            }));
        } catch (PatientServiceException $e) {
            abort($e->status);
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23505','55P03','40P01','40001'], true)) abort(409);
            throw $e;
        }
    }

    private function result(array $data): JsonResponse
    {
        return response()->json(['data' => $data], 200, ['Cache-Control' => 'private, no-store']);
    }
}
