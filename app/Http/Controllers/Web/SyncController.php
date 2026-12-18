<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Models\Visit;
use App\Services\Auth\{SessionSecurity, SyntheticNik};
use App\Services\Measurement\Ingestion;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Binding, Usage};
use App\Services\Synchronization\{Events, MockRme, QueueScope};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class SyncController
{
    private const PRIVATE = ['Cache-Control' => 'private, no-store'];

    public function show(Request $request)
    {
        $visit = $request->query('visit');
        abort_if($visit !== null && (!is_string($visit) || !Str::isUuid($visit)), 404);
        return response()->view('warga.sync.status', ['visit' => $visit], 200, self::PRIVATE);
    }

    public function status(Request $request)
    {
        abort_if(array_diff(array_keys($request->query()), ['page', 'event']), 422);
        $query = $request->validate(['page' => 'sometimes|integer|min:1|max:1000', 'event' => 'sometimes|required|uuid']);
        abort_if(isset($query['page'], $query['event']), 422);
        $visit = $request->attributes->get('sehati.authorized_resource');
        $actor = $request->user('web');
        abort_unless(Visit::query()->withScreeningConsent()->whereKey($visit->id)->exists(), 403);
        $owner = null;
        if ($actor->role === Role::WARGA) {
            if ($visit->status->value === 'IN_PROGRESS' && $visit->kioskSessions()
                ->where('kind', 'SCREENING')->whereNull('closed_at')->exists()) {
                try {
                    $owner = DB::transaction(function () use ($request, $actor, $visit) {
                        DB::statement("SET LOCAL lock_timeout = '3s'");
                        $id = Ingestion::context($visit->id);
                        $receipt = Binding::lock($id);
                        $usage = Usage::measurement($id, $visit->id, $actor->id);
                        $marker = Binding::current($request, $usage, $receipt);
                        Guard::require($actor->id === $usage->patient->user_id, 403);
                        if (!SyntheticNik::isClinicalFixture($usage->patient->synthetic_identity)) {
                            return null;
                        }
                        return [
                            'key' => hash_hmac('sha256', $actor->id.'|'.$request->session()->getId().'|'.$id.'|'.$visit->id.'|'.$marker['interaction'], config('app.key')),
                            'scope' => QueueScope::locator($request),
                            'expires_in' => min(900, $receipt['until'] - now()->timestamp),
                        ];
                    });
                } catch (Guard $error) {
                    abort($error->status);
                } catch (\PDOException) {
                    abort(503);
                }
            } else {
                if (!SessionSecurity::historyConfirmed($request, $actor)) {
                    return response()->json(['message' => 'Autentikasi ulang diperlukan.', 'code' => 'REAUTH_REQUIRED'],
                        403, self::PRIVATE);
                }
            }
        }
        if (isset($query['event'])) {
            // Read an existing committed receipt under the same Visit and consent scope.
            $receipt = Events::acknowledgement($visit->id, strtolower($query['event']));
            return response()->json(['data' => ['visit_id' => $visit->id, 'acknowledgement' => $receipt]],
                200, self::PRIVATE);
        }
        return response()->json(['data' => ['visit_id' => $visit->id, 'queue_owner' => $owner,
            'events' => Events::status($visit->id)->simplePaginate(25)]], 200, self::PRIVATE);
    }

    public function mock(Request $request, MockRme $adapter)
    {
        $data = $request->validate(['event' => ['required','uuid'], 'attempt' => ['required','integer','min:0','max:1']]);
        $visit = $request->attributes->get('sehati.authorized_resource');
        try {
            $adapter->transfer($visit, $request->user('web')->id, $data['event'], (int) $data['attempt']);
        } catch (Guard $error) {
            abort($error->status);
        } catch (\PDOException $error) {
            abort(in_array((string) $error->getCode(), ['55P03', '40P01', '40001'], true) ? 409 : 503);
        }
        return redirect()->route('dokter.history.show', ['visit' => $visit->id], 303);
    }
}
