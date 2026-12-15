<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\SymptomInput;
use App\Services\Identity\IdentityRateLimit;
use App\Services\Identity\IdentityServiceException;
use App\Services\Patient\HealthProfileService;
use App\Services\Patient\PatientServiceException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HealthProfileApiController
{
    public function __construct(private HealthProfileService $profiles) {}

    public function show(Request $request, string $patient): JsonResponse
    {
        return $this->respond($request, 'read', fn () => $this->profiles->show($request, strtolower($patient)));
    }

    public function symptoms(Request $request): JsonResponse
    {
        return $this->respond($request, 'validate', function () use ($request) {
            $this->profiles->assertReporter($request);
            SymptomInput::parse($request->getContent(), (string) $request->header('Content-Type'),
                $request->query->count() > 0 || (string) $request->server->get('QUERY_STRING', '') !== '');

            return ['valid' => true, 'persisted' => false, 'simulated' => true];
        });
    }

    private function respond(Request $request, string $operation, \Closure $action): JsonResponse
    {
        try {
            $retry = IdentityRateLimit::charge('f23:'.$operation.':'.$request->user('web')->id, 10);
            if ($retry !== null) {
                return response()->json(['message' => 'Terlalu banyak permintaan.'], 429, ['Retry-After' => (string) $retry]);
            }

            return response()->json(['data' => $action()]);
        } catch (PatientServiceException $e) {
            if ($e->reauthRequired) {
                return response()->json(['message' => 'Autentikasi ulang diperlukan.', 'code' => 'REAUTH_REQUIRED'], 403);
            }
            $status = $e->status;
        } catch (IdentityServiceException $e) {
            $status = $e->httpStatus;
        } catch (\Throwable) {
            $status = 500;
        }
        $message = match ($status) {
            401 => 'Sesi tidak valid.', 403 => 'Akses ditolak.',
            409 => 'Konteks berubah. Muat ulang halaman.',
            413 => 'Permintaan terlalu besar.', 415 => 'Format tidak didukung.',
            422 => 'Permintaan tidak valid.', 503 => 'Layanan sementara tidak tersedia.',
            default => 'Terjadi kesalahan pada server.',
        };
        $body = ['message' => $message];
        if ($status === 422) {
            $body['errors'] = ['request' => [$message]];
        }

        return response()->json($body, $status);
    }
}
