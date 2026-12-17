<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Enums\Role;
use App\Http\Middleware\IdentitySerializedStartSession as Session;
use App\Http\Requests\StrictHealthJson;
use App\Services\Auth\{ResourceScope, SessionSecurity};
use App\Services\EWS\{AssessmentProjection, Assessments, VisitEvidence};
use App\Services\Identity\{IdentityPersistedSession, IdentityRateLimit, IdentityServiceException};
use App\Services\Kiosk\Operations;
use App\Services\Patient\PatientServiceException as Guard;
use App\Services\Screening\{Binding, Usage};
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\DB;

final class EwsController
{
    public function show(Request $request): JsonResponse
    {
        return $this->respond($request, false);
    }

    public function confirm(Request $request): JsonResponse
    {
        return $this->respond($request, true);
    }

    private function respond(Request $request, bool $confirmation): JsonResponse
    {
        $headers = ['Cache-Control' => 'private, no-store'];
        try {
            $actor = $request->user('web');
            $session = $request->session()->getId();
            Guard::require($request->attributes->get(Session::ATTRIBUTE) === $session, 401);
            Session::assertHeld($session);
            $persisted = new IdentityPersistedSession();
            $command = $confirmation ? self::parse($request) : null;
            if ($confirmation) {
                $retry = IdentityRateLimit::charge('f42:confirmation:'.$actor->id, 12);
                if ($retry !== null) {
                    return response()->json(['message'=>'Terlalu banyak permintaan.'], 429, $headers + ['Retry-After'=>(string) $retry]);
                }
            }
            $revision = $request->query('revision');
            Guard::require(!$request->getContent() || $confirmation);
            Guard::require($revision === null ? $request->query->count() === 0
                : $request->query->count() === 1 && is_string($revision) && preg_match('/^[1-9][0-9]{0,9}$/D', $revision)
                    && (int) $revision <= 2147483647);
            $visit = $request->attributes->get('sehati.authorized_resource')->id;
            $data = DB::transaction(function () use ($request, $confirmation, $actor, $visit, $command, $revision, $persisted, $session) {
                DB::statement("SET LOCAL lock_timeout = '3s'");
                $persisted->assertCurrent($request, $actor);
                $initial = DB::table('visits')->where('id', $visit)->first();
                Guard::require($initial && app(ResourceScope::class)->visitAllowed($actor, $visit), 403);
                $context = DB::table('kiosk_sessions')->where('visit_id', $visit)->where('kind', 'SCREENING')
                    ->whereNull('closed_at')->value('id');
                $live = $context && in_array($initial->status, ['PENDING','IN_PROGRESS'], true);
                if ($live) {
                    $receipt = $actor->role === Role::WARGA ? Binding::lock($context) : null;
                    $graph = $actor->role === Role::WARGA
                        ? Usage::lock($actor->id, 'context', $context, $visit)
                        : Usage::assessment($context, $visit, $actor->id);
                    if ($actor->role === Role::WARGA) {
                        Binding::current($request, $graph, $receipt);
                    } elseif ($actor->role === Role::KADER) {
                        Operations::assigned($graph->session->kiosk_id, $actor->id);
                    }
                    if ($confirmation) {
                        Guard::require($actor->role === Role::KADER && $revision === null, 403);
                        Assessments::refresh($graph, $actor->id, $command);
                    }
                } else {
                    Guard::require(!$confirmation && $actor->role !== Role::KADER && $initial->status === 'COMPLETED', 403);
                    DB::table('visits')->where('id', $visit)->sharedLock()->first();
                    Guard::require(DB::table('consents')->where('visit_id', $visit)->where('purpose', 'SCREENING')
                        ->where('patient_profile_id', $initial->patient_profile_id)->where('accepted', true)
                        ->whereNull('revoked_at')->sharedLock()->first() !== null, 403);
                }
                if ($actor->role === Role::WARGA && (!$live || $revision !== null)) {
                    Guard::require(SessionSecurity::historyConfirmed($request, $actor), 403);
                }
                if ($actor->role === Role::KADER && $revision !== null) {
                    Guard::require(Assessments::latest($visit)?->revision === (int) $revision, 403);
                }
                Guard::require(app(ResourceScope::class)->visitAllowed($actor, $visit), 403);
                $data = AssessmentProjection::view($visit, $revision === null ? null : (int) $revision, $actor->role, $live);
                $persisted->assertCurrent($request, $actor);
                Session::assertHeld($session);

                return $data;
            });

            return response()->json(['data' => $data, 'simulated' => true], 200, $headers);
        } catch (Guard $e) {
            $status = $e->status;
        } catch (IdentityServiceException $e) {
            $status = $e->httpStatus;
        } catch (\PDOException $e) {
            $status = in_array((string) $e->getCode(), ['23505','55P03','40P01','40001'], true) ? 409 : 503;
        } catch (\Throwable) {
            $status = 503;
        }

        return response()->json(['message' => 'Permintaan hasil EWS tidak dapat diproses.'], $status, $headers);
    }

    private static function parse(Request $request): array
    {
        $token = $request->header('X-CSRF-TOKEN');
        Guard::require(is_string($token) && hash_equals($request->session()->token(), $token), 419);
        $input = StrictHealthJson::parse($request->getContent(), (string) $request->header('Content-Type'), $request->query->count() > 0);
        Guard::require(count($input) === 2 && is_int($input['expected_revision'] ?? null) && $input['expected_revision'] > 0
            && $input['expected_revision'] <= 2147483647 && ($input['observations'] ?? null) instanceof \stdClass);
        $observations = (array) $input['observations'];
        Guard::require($observations !== [] && !array_diff_key($observations, VisitEvidence::OBSERVATIONS));
        foreach ($observations as &$observation) {
            Guard::require($observation instanceof \stdClass && count((array) $observation) === 2
                && is_bool($observation->value ?? null) && is_string($observation->scope ?? null)
                && preg_match('/^[a-f0-9]{64}$/D', $observation->scope) === 1);
            $observation = (array) $observation;
        }

        return ['expected_revision' => $input['expected_revision'], 'observations' => $observations];
    }
}
