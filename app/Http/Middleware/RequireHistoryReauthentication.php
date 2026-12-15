<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class RequireHistoryReauthentication
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        abort_unless($user instanceof User, 401);
        if (!SessionSecurity::historyConfirmed($request, $user)) {
            $request->session()->forget(SessionSecurity::HISTORY);
            return ($request->expectsJson() || $request->is('api/v1/*'))
                ? response()->json(['message' => 'Autentikasi ulang diperlukan.', 'code' => 'REAUTH_REQUIRED'], 403)
                : redirect()->route('warga.history.verify');
        }
        return $next($request);
    }
}
