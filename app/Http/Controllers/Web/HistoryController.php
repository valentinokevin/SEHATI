<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Services\Auth\{PasswordInputPolicy, ResourceScope, SessionSecurity};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Validator};

// History data remains a presentation scaffold until the scoped history service.
class HistoryController extends ScreenController
{
    public function show(Request $request)
    {
        $screen = config('screens')[$request->route()->getName()] ?? null;
        abort_unless($screen, 404);
        $actor = $request->user('web');
        $allowed = app(ResourceScope::class)->history($actor)->where('visits.status', 'COMPLETED')
            ->whereExists(fn ($query) => $query->from('consents')->selectRaw('1')
                ->whereColumn('consents.visit_id', 'visits.id')
                ->whereColumn('consents.patient_profile_id', 'visits.patient_profile_id')
                ->where('purpose', 'SCREENING')->where('accepted', true)->whereNull('revoked_at'));
        $detail = str_ends_with($request->route()->getName(), '.show');
        $visit = $request->query('visit');
        if ($detail && $visit !== null) {
            abort_unless(is_string($visit) && \Illuminate\Support\Str::isUuid($visit), 404);
            abort_unless((clone $allowed)->whereKey($visit)->exists(), 403);
        }

        return response()->view('ews.history', [
            'screen' => $screen, 'visit' => $detail ? $visit : null,
            'visits' => $detail ? [] : $allowed->whereHas('ewsAssessments')->orderByDesc('completed_at')->limit(50)
                ->get(['id','completed_at']),
            'detailRoute' => $actor->role->value === 'WARGA' ? 'warga.history.show' : 'dokter.history.show',
        ], 200, ['Cache-Control' => 'no-store, private']);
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
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Kata sandi tidak sesuai.', 'errors' => ['password' => ['Kata sandi tidak sesuai.']]], 422);
            }
            return redirect()->route('warga.history.verify')->withErrors(['password' => 'Kata sandi tidak sesuai.']);
        }
        SessionSecurity::confirmHistory($request, $user);
        return $request->expectsJson()
            ? response()->json(['data' => ['reauthenticated' => true, 'expires_in' => SessionSecurity::HISTORY_SECONDS]])
            : redirect()->route('warga.history.index');
    }
}
