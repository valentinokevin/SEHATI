<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Services\Auth\{PasswordInputPolicy, SessionSecurity};
use App\Services\MedicalHistory\History;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\{Hash, Validator};

class HistoryController
{
    public function show(Request $request, History $history)
    {
        $screen = config('screens')[$request->route()->getName()] ?? null;
        abort_unless($screen, 404);
        $actor = $request->user('web');
        $scope = $history->scope($actor)->with(['kiosk:id,name', 'patientProfile:id,name']);
        $doctor = $actor->role->value === 'DOKTER';
        $detailRoute = $doctor ? 'dokter.history.show' : 'warga.history.show';
        $id = $request->query('visit');
        $visit = null;
        $visits = null;
        $data = [];
        if ($request->routeIs($detailRoute) && $id !== null) {
            abort_unless(is_string($id) && Str::isUuid($id), 404);
            $visit = $scope->whereKey($id)->first();
            History::audit($actor, $visit ? 'HISTORY_VISIT_VIEWED' : 'HISTORY_ACCESS_DENIED', $visit?->id);
            abort_unless($visit, 403);
            $data = $history->detail($actor, $visit);
        } else {
            $visits = $scope->orderByRaw('coalesce(visits.started_at, visits.created_at) desc')
                ->orderBy('visits.id')->simplePaginate(20);
            History::audit($actor, 'HISTORY_LIST_VIEWED');
        }

        return response()->view('ews.history', compact('screen', 'visit', 'visits', 'data', 'detailRoute', 'doctor'),
            200, ['Cache-Control' => 'no-store, private']);
    }

    public function verify(Request $request)
    {
        return response()->view('auth.history-reauthenticate', [], 200, ['Cache-Control' => 'no-store, private']);
    }

    public function confirm(Request $request)
    {
        // A new attempt revokes any earlier history proof, even on validation failure.
        $request->session()->forget(SessionSecurity::HISTORY);
        // Read credentials only from the submitted request body.
        $body = $request->isJson()
            ? $request->json()->all()
            : $request->request->all();

        $validator = Validator::make($body, [
            'password' => ['bail', 'required', 'string', 'max:255'],
        ]);

        $password = $validator->fails()
            ? null
            : $validator->validated()['password'];

        $user = $request->user('web');

        // All rejected inputs follow the same failure response.
        // No submitted input is flashed into the session.
        if (
            $password === null
            || !PasswordInputPolicy::accepts($password)
            || !Hash::check($password, $user->getAuthPassword())
        ) {
            History::audit($user, 'HISTORY_REAUTH_REJECTED');
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Kata sandi tidak sesuai.', 'errors' => ['password' => ['Kata sandi tidak sesuai.']]], 422);
            }
            return redirect()->route('warga.history.verify')->withErrors(['password' => 'Kata sandi tidak sesuai.']);
        }
        SessionSecurity::confirmHistory($request, $user);
        History::audit($user, 'HISTORY_REAUTH_CONFIRMED');
        return $request->expectsJson()
            ? response()->json(['data' => ['reauthenticated' => true, 'expires_in' => SessionSecurity::HISTORY_SECONDS]])
            : redirect()->route('warga.history.index');
    }
}
