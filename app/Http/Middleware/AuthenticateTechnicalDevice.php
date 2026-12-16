<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use App\Models\Device;
use App\Services\Auth\DeviceTokenService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\Identity\IdentityRateLimit;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/** Use Sanctum's real bearer guard, not a human session or a synthetic user ID. */
final class AuthenticateTechnicalDevice
{
    private function deny(int $status, string $message, array $headers = []): Response
    {
        return response()->json(['message'=>$message], $status, $headers + ['Cache-Control'=>'no-store, private']);
    }

    private function limit(string $key, int $maximum): ?Response
    {
        try {
            $retry = IdentityRateLimit::chargeKey($key, $maximum);
        } catch (\Throwable) {
            return $this->deny(503, 'Layanan sementara tidak tersedia.');
        }
        return $retry === null ? null : $this->deny(429, 'Terlalu banyak permintaan.', ['Retry-After'=>(string)$retry]);
    }

    public function handle(Request $request, Closure $next, string $ability): Response
    {
        // Always JSON, including validation/exception responses. No web login redirects.
        $request->headers->set('Accept', 'application/json');
        if ($limited = $this->limit('sehati:technical:ip:'.hash('sha256', (string)$request->server->get('REMOTE_ADDR')), 120)) return $limited;
        $bearer = $request->bearerToken();
        if (!is_string($bearer) || strlen($bearer)>512 || !preg_match('/^([1-9][0-9]{0,18})\|[^\s|]+$/D', $bearer, $parts)
            || (strlen($parts[1])===19 && strcmp($parts[1], '9223372036854775807')>0)) {
            return $this->deny(401, 'Token perangkat diperlukan.', ['WWW-Authenticate'=>'Bearer']);
        }
        if (config('sanctum.guard') !== []) return $this->deny(403, 'Konfigurasi autentikasi teknis tidak diizinkan.');
        // RequestGuard may survive multiple test requests or worker requests; resolve each time.
        $guard = Auth::guard('sanctum');
        $guard->forgetUser();
        $guard->setRequest($request);
        $principal = $guard->user();
        if ($principal === null) return $this->deny(401, 'Token tidak valid atau kedaluwarsa.', ['WWW-Authenticate'=>'Bearer']);
        if (!$principal instanceof Device) return $this->deny(403, 'Principal teknis diperlukan.');
        $token = $principal->currentAccessToken();
        if (!$token instanceof PersonalAccessToken || !$token->exists || (string)$token->getKey() !== $parts[1]
            || !hash_equals($token->token, hash('sha256', explode('|', $bearer, 2)[1]))
            || $token->tokenable_type !== $principal->getMorphClass() || (string)$token->tokenable_id !== (string)$principal->getKey()) {
            return $this->deny(403, 'Kredensial teknis tidak diizinkan.');
        }
        if ($token->expires_at === null || $token->created_at === null || $token->expires_at->lte(now())
            || $token->expires_at->gt($token->created_at->copy()->addMinutes(DeviceTokenService::MAX_MINUTES))) {
            return $this->deny(401, 'Masa berlaku token tidak valid.', ['WWW-Authenticate'=>'Bearer']);
        }
        if ($limited = $this->limit('sehati:technical:device:'.$principal->getKey(), 60)) return $limited;
        $device = Device::query()->with('kiosk')->find($principal->getKey());
        if (!$device || !$device->simulated || !$device->is_authorized || $device->status->value !== 'READY'
            || $device->kiosk?->status->value !== 'ACTIVE' || $token->name !== DeviceTokenService::tokenName($device)
            || !DeviceTokenService::validAbilities($device, $token->abilities) || !in_array($ability, $token->abilities, true)) {
            return $this->deny(403, 'Akses perangkat tidak diizinkan.');
        }
        // Do not switch the default auth guard to Device. Future controllers must use these trusted attributes.
        $request->attributes->set('sehati.technical_device', $device);
        $request->attributes->set('sehati.technical_token_id', $token->getKey());
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        return $response;
    }
}
