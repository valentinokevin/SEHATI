<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Services\Auth\SessionSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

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
        $data = $request->validate(['password' => ['required', 'string', 'max:255']]);
        $user = $request->user('web');
        if (!Hash::check($data['password'], $user->getAuthPassword())) {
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
