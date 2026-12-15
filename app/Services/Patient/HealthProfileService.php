<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Http\Middleware\IdentitySerializedStartSession;
use App\Http\Requests\HealthProfileInput as Input;
use App\Models\PatientHealthProfile;
use App\Services\Identity\IdentityRules;
use App\Services\Identity\IdentityServiceException;
use App\Services\Identity\IdentityTransactions;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class HealthProfileService
{
    public function __construct(private HealthProfileAccess $access) {}

    private function transaction(Request $request, \Closure $operation): mixed
    {
        Guard::require($request->hasSession()
            && $request->attributes->get(IdentitySerializedStartSession::ATTRIBUTE) === $request->session()->getId(), 401);
        IdentityTransactions::outside();
        try {
            return DB::transaction(function () use ($operation) {
                DB::statement("SET LOCAL lock_timeout = '3s'");

                return $operation();
            }, 1);
        } catch (IdentityServiceException $e) {
            throw new Guard($e->httpStatus);
        } catch (\PDOException $e) {
            $state = (string) ($e->errorInfo[0] ?? $e->getCode());
            throw new Guard(in_array($state, ['23505', '55P03', '40P01', '40001'], true) ? 409 : 503);
        }
    }

    /** This operation deliberately has no patient selection or history precondition. */
    public function assertReporter(Request $request): void
    {
        $this->transaction($request, function () use ($request) {
            $actor = $this->access->session($request);
            $this->access->lockUsers($actor);
            $this->access->session($request);
        });
    }

    public function show(Request $request, string $patient): array
    {
        return $this->transaction($request, function () use ($request, $patient) {
            $actor = $this->access->history($request);
            $this->access->read($actor, $patient);
            $profile = PatientHealthProfile::query()->where('patient_profile_id', $patient)
                ->orderByDesc('version')->first(['version', ...Input::LISTS, ...Input::FLAGS, 'recorded_at']);
            $snapshot = null;
            if ($profile) {
                $snapshot = $profile->only(['version', ...Input::LISTS, ...Input::FLAGS]);
                $snapshot['recorded_at'] = IdentityRules::stamp($profile->recorded_at->timestamp);
            }
            $this->access->history($request);

            return ['patient_id' => $patient, 'health_profile' => $snapshot,
                'allowed_actions' => ['VIEW_HEALTH_PROFILE'], 'simulated' => true];
        });
    }

    /** Internal only. All three locators are checked independently under lock. */
    public function append(Request $request, string $patient, string $sessionId, string $consentId,
        #[\SensitiveParameter] string $command): array
    {
        [$expected, $changes] = Input::parse($command);

        return $this->transaction($request, function () use ($request, $patient, $sessionId, $consentId, $expected, $changes) {
            $actor = $this->access->history($request);
            $serviceDate = $this->access->screening($actor, $patient, $sessionId, $consentId);
            $latest = PatientHealthProfile::query()->where('patient_profile_id', $patient)
                ->orderByDesc('version')->first();
            Guard::require(($latest?->version ?? 0) === $expected, 409);
            $fields = [...Input::LISTS, ...Input::FLAGS, 'oxygen_target_min', 'oxygen_target_max', 'context_notes'];
            $previous = $latest?->only($fields) ?? array_fill_keys($fields, null);
            $snapshot = array_replace($previous, $changes);
            if ($latest && $snapshot === $previous) {
                $this->access->history($request);
                Guard::require(IdentityRules::serviceDate(now()->timestamp) === $serviceDate, 403);

                return ['changed' => false, 'version' => $expected];
            }

            Guard::require($expected < 2147483647, 409);
            $stamp = IdentityRules::stamp(now()->timestamp);
            $version = $expected + 1;
            foreach (Input::LISTS as $key) {
                if ($snapshot[$key] !== null) {
                    $snapshot[$key] = json_encode($snapshot[$key], JSON_THROW_ON_ERROR);
                }
            }
            $id = DB::table('patient_health_profiles')->insertGetId($snapshot + [
                'patient_profile_id' => $patient, 'version' => $version,
                'recorded_by_user_id' => $actor->id, 'recorded_at' => $stamp, 'created_at' => $stamp,
            ]);
            DB::table('audit_logs')->insert([
                'actor_type' => 'HUMAN', 'actor_user_id' => $actor->id,
                'action' => $latest ? 'HEALTH_PROFILE_REVISED' : 'HEALTH_PROFILE_CREATED',
                'resource_type' => 'patient_health_profile', 'resource_id' => (string) $id,
                'correlation_id' => $sessionId, 'occurred_at' => $stamp,
                'metadata' => json_encode(['version' => $version, 'capacity' => 'SELF'], JSON_THROW_ON_ERROR),
            ]);
            $this->access->history($request);
            Guard::require(IdentityRules::serviceDate(now()->timestamp) === $serviceDate, 403);

            return ['changed' => true, 'version' => $version];
        });
    }
}
