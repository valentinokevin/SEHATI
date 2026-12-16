<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Http\Requests\StrictHealthJson;
use App\Services\Identity\IdentityRateLimit;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ScreeningThrottle
{
    // Mirror the web route constraints before session startup. A request has one IP scope.
    private static function budget(Request $r): ?array
    {
        $path = $r->decodedPath();
        $uuid = '[\da-fA-F]{8}-(?:[\da-fA-F]{4}-){3}[\da-fA-F]{12}';
        $kiosk = '[1-9][0-9]{0,17}';
        if (in_array($r->getMethod(), ['GET', 'HEAD'], true)) {
            if ($path === 'api/v1/screening/context') {
                return ['context-ip', 30];
            }

            if (preg_match("~^api/v1/kiosks/$kiosk/assistance$~D", $path)) {
                return ['assistance-read-ip', 60];
            }
            return preg_match("~^api/v1/kiosks/$kiosk/operations$~D", $path) ? ['ip', 60] : null;
        }
        if (! $r->isMethod('POST')) {
            return null;
        }
        $recovery = "kiosk-sessions/$uuid/handover|screening/contexts/$uuid/(?:decline|withdraw)|visits/$uuid/cancel";
        if (preg_match("~^api/v1/(?:$recovery)$~D", $path)) {
            return ['recovery-ip', 10];
        }
        if (preg_match("~^api/v1/(?:kiosks/$kiosk/assistance|visits/$uuid/assistance)$~D", $path)) {
            return ['assistance-ip', 60];
        }
        if (preg_match("~^api/v1/visits/$uuid/(?:measurement-attempts|manual-measurements)$~D", $path)) {
            return ['measurement-ip', 60];
        }
        $ordinary = "kiosks/$kiosk/(?:activate|close)|kiosk-sessions/$uuid/binding-codes|identity/patients/(?:resolve|confirm)|screening/contexts|visits(?:/$uuid/(?:start|symptoms))?";

        return preg_match("~^api/v1/(?:$ordinary)$~D", $path) ? ['ip', 60] : null;
    }

    public static function targets(Request $r): bool
    {
        return self::budget($r) !== null;
    }

    public function handle(Request $r, \Closure $next): Response
    {
        $budget = self::budget($r);
        if ($budget === null) {
            return $next($r);
        }
        $headers = ['Cache-Control' => 'no-store, private', 'Pragma' => 'no-cache'];
        try {
            $ip = inet_pton((string) $r->server->get('REMOTE_ADDR'));
            if (! $ip) {
                throw new \RuntimeException;
            }
            if (strlen($ip) === 16 && str_starts_with($ip, str_repeat("\0", 10)."\xff\xff")) {
                $ip = substr($ip, 12);
            }
            [$scope, $limit] = $budget;
            $retry = IdentityRateLimit::charge('f31:'.$scope.':'.hash('sha256', $ip), $limit);
        } catch (\Throwable) {
            return response()->json(['message' => 'Layanan sementara tidak tersedia.'], 503, $headers);
        }
        if ($retry !== null) {
            return response()->json(['message' => 'Terlalu banyak permintaan.'], 429, ['Retry-After' => (string) $retry] + $headers);
        }
        if (strlen($r->getContent()) > StrictHealthJson::MAX_BYTES) {
            return response()->json(['message' => 'Permintaan terlalu besar.'], 413, $headers);
        }
        if ($r->query->count() || (string) $r->server->get('QUERY_STRING', '') !== '' || (! $r->isMethod('POST') && $r->getContent() !== '')
            || $r->getRealMethod() !== $r->getMethod()) {
            return response()->json(['message' => 'Permintaan tidak valid.'], 422, $headers);
        }
        $r->attributes->set(self::class, true);

        return $next($r);
    }
}
