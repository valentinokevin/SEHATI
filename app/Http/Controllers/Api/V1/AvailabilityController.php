<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Visit;
use App\Services\Appointment\Availability;
use App\Services\Identity\IdentityRules;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\{Gate, Validator};

final class AvailabilityController extends Controller
{
    private const DATE = ['required', 'regex:/\A(?!0000)[0-9]{4}-[0-9]{2}-[0-9]{2}\z/', 'date_format:Y-m-d'];

    public function slots(Request $request, Availability $availability): JsonResponse
    {
        $input = $this->input($request, ['visit_id' => ['required', 'uuid'], 'date' => self::DATE]);
        $visit = Visit::query()->find($input['visit_id']);
        abort_unless($visit && Gate::forUser($request->user())->allows('book', $visit), 403);

        return $this->result($availability->forVisit($visit, $input['date']));
    }

    public function doctor(Request $request, Availability $availability): JsonResponse
    {
        $input = $this->input($request, ['date' => ['sometimes', ...self::DATE], 'session_links' => ['sometimes', 'in:1']]);
        $doctor = $request->user();
        abort_unless($doctor->doctorProfile?->is_active, 403);
        return $this->result($availability->forDoctor($doctor, $input['date'] ?? IdentityRules::serviceDate(now()->timestamp), isset($input['session_links'])));
    }

    private function input(Request $request, array $rules): array
    {
        $query = $request->query();
        $raw = $request->server('QUERY_STRING', '');
        abort_if($request->getContent() !== '' || array_diff(array_keys($query), array_keys($rules))
            || ($raw !== '' && count(explode('&', $raw)) !== count($query)), 422);

        return Validator::make($query, $rules)->validate();
    }

    private function result(array $data): JsonResponse
    {
        return response()->json(['data' => $data], 200, ['Cache-Control' => 'private, no-store']);
    }
}
