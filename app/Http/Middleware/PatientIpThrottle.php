<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Requests\StrictHealthJson;
use App\Services\Identity\IdentityRateLimit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PatientIpThrottle
{
    public function handle(Request $request, Closure $next): Response
    {
        $read = preg_match('~^api/v1/patients/[^/]+/health-profile$~D', $request->decodedPath())
            && in_array($request->getMethod(), ['GET', 'HEAD'], true);
        $validate = $request->is('api/v1/screening/symptoms/validate') && $request->isMethod('POST');
        if (! $read && ! $validate) {
            return $next($request);
        }
        $headers = ['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache'];
        try {
            $ip = inet_pton((string) $request->server->get('REMOTE_ADDR'));
            if ($ip === false) {
                throw new \RuntimeException;
            }
            if (strlen($ip) === 16 && str_starts_with($ip, str_repeat("\0", 10)."\xff\xff")) {
                $ip = substr($ip, 12);
            }
            $retry = IdentityRateLimit::charge('f23:ip:'.hash('sha256', $ip), 60);
        } catch (\Throwable) {
            return response()->json(['message' => 'Layanan sementara tidak tersedia.'], 503, $headers);
        }
        if ($retry !== null) {
            return response()->json(['message' => 'Terlalu banyak permintaan.'], 429,
                ['Retry-After' => (string) $retry] + $headers);
        }
        if (strlen($request->getContent()) > StrictHealthJson::MAX_BYTES) {
            return response()->json(['message' => 'Permintaan terlalu besar.'], 413, $headers);
        }
        // Reject before StartSession can remember a URL containing query data.
        if ($request->query->count() || (string) $request->server->get('QUERY_STRING', '') !== ''
            || ($read && $request->getContent() !== '')) {
            return response()->json(['message' => 'Permintaan tidak valid.', 'errors' => ['request' => ['Permintaan tidak valid.']]], 422, $headers);
        }

        return $next($request);
    }
}
