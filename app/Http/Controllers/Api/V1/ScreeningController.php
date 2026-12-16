<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Middleware\IdentitySerializedStartSession;
use App\Http\Middleware\ScreeningThrottle;
use App\Http\Requests\ScreeningInput;
use App\Services\Identity\IdentityRateLimit;
use App\Services\Identity\IdentityServiceException;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\Routine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ScreeningController
{
    public function __invoke(Request $r, Routine $routine): JsonResponse
    {
        try {
            Guard::require($r->attributes->get(ScreeningThrottle::class) === true, 503);
            Guard::require($r->attributes->get(IdentitySerializedStartSession::ATTRIBUTE) === $r->session()->getId(), 401);
            if ($r->isMethod('POST')) {
                Guard::require(is_string($r->header('X-CSRF-TOKEN')) && hash_equals($r->session()->token(), $r->header('X-CSRF-TOKEN')), 419);
            }
            $op = substr($r->route()->getName(), strlen('api.v1.f31.'));
            [$group,$limit] = match ($op) {
                'operations','context' => ['read', 30],
                'activate','close' => ['kiosk', 10],
                'decline','withdraw','cancel','handover' => ['recovery', 5],
                'bind','codes','resolve','confirm' => ['binding', 5],
                'symptoms' => ['symptoms', 10],
                default => ['visit', 10],
            };
            $retry = IdentityRateLimit::charge('f31:'.$group.':'.$r->user('web')->id, $limit);
            if ($retry !== null) {
                return response()->json(['message' => 'Terlalu banyak permintaan.'], 429, ['Retry-After' => (string) $retry]);
            }
            $data = ScreeningInput::parse($r, $op);
            if ($op === 'withdraw' && $data['reason'] === 'ABANDONED') {
                $op = 'abandon';
            }
            $result = $routine->execute($r, $op, $data);

            return response()->json(['data' => $result + ['simulated' => true]], in_array($op, ['accept', 'codes', 'symptoms'], true) ? 201 : 200);
        } catch (Guard $e) {
            if ($e->reauthRequired) {
                return response()->json(['message' => 'Autentikasi ulang diperlukan.', 'code' => 'REAUTH_REQUIRED'], 403);
            }
            $status = $e->status;
        } catch (IdentityServiceException $e) {
            $status = $e->httpStatus;
        } catch (\PDOException $e) {
            $status = in_array((string) ($e->errorInfo[0] ?? $e->getCode()), ['23505', '55P03', '40P01', '40001'], true) ? 409 : 503;
        } catch (\Throwable) {
            $status = 503;
        }

        return response()->json(['message' => match ($status) {
            401 => 'Sesi tidak valid.',403 => 'Akses ditolak.',409 => 'Konteks atau status tidak dapat digunakan.',
            419 => 'Sesi perlu diperbarui.',415,422 => 'Permintaan tidak valid.',default => 'Layanan sementara tidak tersedia.',
        }], $status);
    }
}
