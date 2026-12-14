<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Services\Auth\{PasswordInputPolicy, SessionSecurity};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Hash, Validator};

// History data remains a presentation scaffold until the scoped history service.
class HistoryController extends ScreenController
{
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
