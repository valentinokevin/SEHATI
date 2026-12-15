<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Auth\{PortalLogin,SessionSecurity};
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Runs on web routes after StartSession. Never authorizes a technical token. */
final class EnforceHumanSession
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user instanceof User) {
            if (!SessionSecurity::active($request, $user)) {
                SessionSecurity::end($request);
                $response = $request->expectsJson() || $request->is('api/v1/*')
                    ? response()->json(['message' => 'Sesi berakhir. Silakan masuk kembali.', 'code' => 'SESSION_EXPIRED'], 401)
                    : redirect()->route(PortalLogin::forRole($user->role));
                return $this->privateResponse($response);
            }
            SessionSecurity::touch($request, $user);
        }
        return $this->privateResponse($next($request));
    }

    private function privateResponse(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        return $response;
    }
}
