<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StrictHealthJson;
use App\Services\Auth\SessionSecurity;
use App\Services\Doctor\{ReadModel, Workflow};
use App\Services\Patient\PatientServiceException;
use Illuminate\Database\QueryException;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Validator;

final class DoctorWorkflowController extends Controller
{
    public function queue(Request $request, ReadModel $read): JsonResponse
    {
        $query = $request->query();
        abort_if(array_diff(array_keys($query), ['status','level','page','per_page']), 422);
        $data = Validator::make($query, ['status'=>'in:PENDING,IN_REVIEW,COMPLETED','level'=>'in:RED,YELLOW,GREEN',
            'page'=>'integer|min:1|max:1000','per_page'=>'integer|min:1|max:50'])->validate();
        return $this->result($read->queue($request->user(), $data));
    }

    public function show(Request $request, ReadModel $read): JsonResponse
    {
        abort_if($request->query->count(), 422);
        $visit = $request->attributes->get('sehati.authorized_resource');
        $actor = $request->user('web');
        if ($actor->role === Role::WARGA && $visit->status->value === 'COMPLETED'
            && !SessionSecurity::historyConfirmed($request, $actor)) {
            return response()->json(['message' => 'Autentikasi ulang diperlukan.', 'code' => 'REAUTH_REQUIRED'],
                403, ['Cache-Control' => 'private, no-store']);
        }
        return $this->result($read->visit($actor, $visit));
    }

    public function write(Request $request, Workflow $workflow): JsonResponse
    {
        try {
            $data = StrictHealthJson::parse($request->getContent(), (string)$request->header('Content-Type'), $request->query->count() > 0);
            $kind = $request->route()->defaults['doctor_operation'];
            $data = $this->validateAction($kind, $data);
            return $this->result($workflow->run($request->user(),$request->attributes->get('sehati.authorized_resource'),$kind,$data));
        } catch (PatientServiceException $e) {
            abort($e->status);
        } catch (QueryException $e) {
            if (in_array($e->getCode(),['23505','55P03','40001','40P01'],true)) abort(409);
            throw $e;
        }
    }

    private function validateAction(string $kind, array $data): array
    {
        $action = $data['action'] ?? null;
        abort_unless(is_string($action), 422);
        $text = 'required|string|max:2000';
        $optional = 'sometimes|string|max:2000';
        $reason = 'required|string|max:255';
        $uuid = 'required|uuid';
        $clinical = ['assessment'=>$text,'instructions'=>$text,'follow_up'=>$text,
            'disposition'=>'required|in:ROUTINE,DIRECT_ASSESSMENT,REFERRAL'];
        $items = ['instructions'=>$optional,'items'=>'required|array|list|min:1|max:10'];
        $rules = match ($kind.':'.$action) {
            'review:START','review:COMPLETE_VISIT' => [],
            'review:SAVE','review:FINALIZE' => $clinical,
            'review:CORRECT' => $clinical + ['revision_reason'=>$reason],
            'prescription:DRAFT' => $items,
            'prescription:CORRECT' => $items + ['prescription_id'=>$uuid,'reason'=>$reason],
            'prescription:ISSUE' => ['prescription_id'=>$uuid,'confirmed'=>'required|accepted'],
            'prescription:CANCEL' => ['prescription_id'=>$uuid,'reason'=>$reason],
            'referral:RECORD' => ['facility_name'=>$reason,'reason'=>$text,'instructions'=>$optional],
            'referral:RESOLVE','referral:CANCEL' => ['referral_id'=>$uuid,'reason'=>$reason],
            default => abort(422),
        };
        $rules += ['action'=>'required|string','request_id'=>$uuid];
        if ($kind === 'review') {
            abort_unless(is_int($data['expected_revision'] ?? null), 422);
            $rules['expected_revision'] = 'required|integer|min:0';
        }
        if ($kind === 'prescription') $rules['review_id'] = $uuid;
        abort_if(array_diff(array_keys($data),array_keys($rules)), 422);
        if ($action === 'ISSUE') abort_unless(($data['confirmed'] ?? null) === true, 422);
        if (isset($rules['items']) && is_array($data['items'] ?? null)) {
            $fields = ['medication_name'=>$reason,'dosage_text'=>$reason,'frequency_text'=>$reason,
                'duration_text'=>'sometimes|string|max:120','quantity_text'=>'sometimes|string|max:120','instructions'=>$optional];
            foreach ($data['items'] as &$item) {
                abort_unless($item instanceof \stdClass, 422);
                abort_if(array_diff(array_keys((array)$item),array_keys($fields)), 422);
                $item = Validator::make((array)$item,$fields)->validate();
                ksort($item);
            }
            unset($item);
        }
        $validated = Validator::make($data,$rules)->validate();
        ksort($validated);
        return $validated;
    }

    private function result(array $data): JsonResponse
    {
        return response()->json(['data'=>$data], 200, ['Cache-Control'=>'private, no-store']);
    }
}
