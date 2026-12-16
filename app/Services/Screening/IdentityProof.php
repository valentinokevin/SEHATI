<?php

declare(strict_types=1);

namespace App\Services\Screening;

use App\Integrations\Identity\FixtureRegistry;
use App\Integrations\Identity\IdentityData;
use App\Services\Auth\SyntheticNik;
use App\Services\Identity\IdentityRules as Time;
use App\Services\Patient\PatientServiceException as Guard;
use Database\Seeders\ScenarioFixtureSeeder;
use Illuminate\Support\Facades\DB;

/** Read with the source kiosk, session, patient and decision already locked. */
final readonly class IdentityProof
{
    private function __construct(public object $consent, public object $verification, public bool $enrolled) {}

    public static function enrolled(object $s, object $c, ?object $patient): bool
    {
        if (! $patient || $s->kind !== 'SCREENING' || $s->appointment_id !== null || $s->visit_id !== null
            || $s->patient_profile_id !== $patient->id || $c->patient_profile_id !== $patient->id || $patient->user_id !== $c->actor_user_id
            || $c->kiosk_session_id !== $s->id || $c->visit_id !== null || $c->purpose !== 'IDENTITY' || $c->policy_version !== 'identity-demo-v1'
            || $c->consenter_capacity !== 'SELF' || $c->consenter_user_id !== $c->actor_user_id || ! $c->accepted) {
            return false;
        }
        $audit = DB::table('audit_logs')->where('correlation_id', $s->id);
        if (! (clone $audit)->where('action', 'ENROLLMENT_RESERVED')->where('actor_type', 'HUMAN')->where('actor_user_id', $s->opened_by_user_id)
            ->where('resource_type', 'kiosk_session')->where('resource_id', $s->id)->exists()) {
            return false;
        }
        $system = $audit->where('actor_type', 'SYSTEM')->whereNull('actor_user_id');
        if (! (clone $system)->where('action', 'ENROLLMENT_ACCOUNT_CREATED')->where('resource_type', 'patient_profile')->where('resource_id', $patient->id)->exists()) {
            return false;
        }
        foreach (['ENROLLMENT_CONSENT_ACCEPTED', 'ENROLLMENT_VERIFIED'] as $event) {
            if (! (clone $system)->where('resource_type', 'enrollment')->where('resource_id', $s->id)->where('action', $event)->exists()) {
                return false;
            }
        }
        $rows = DB::table('identity_verifications')->where('kiosk_session_id', $s->id)->orderBy('id')->lockForUpdate()->get();

        return $rows->count() === 1 && self::verified($rows->first(), $patient, $c);
    }

    private static function verified(object $v, object $p, object $c): bool
    {
        return $v->consent_id === $c->id && $v->actor_user_id === $c->actor_user_id && $v->patient_profile_id === $p->id
            && $v->synthetic_identity === $p->synthetic_identity && $v->method === 'MOCK_OCR' && $v->status === 'VERIFIED'
            && $v->outcome_code === 'SUCCESS' && $v->verified_at && $v->consumed_at
            && Time::epoch($c->decided_at) <= Time::epoch($v->created_at)
            && Time::epoch($v->created_at) <= Time::epoch($v->verified_at) && Time::epoch($v->verified_at) <= Time::epoch($v->consumed_at)
            && Time::epoch($v->consumed_at) <= now()->timestamp && Time::epoch($v->consumed_at) < Time::epoch($v->expires_at)
            && Time::epoch($v->expires_at) === Time::epoch($v->created_at) + Time::VERIFICATION_SECONDS;
    }

    public static function lock(object $s, object $patient, object $owner, bool $recovery): self
    {
        Guard::require($s->kind === 'SCREENING' && ! $s->appointment_id && ! $s->visit_id && $s->patient_profile_id === $patient->id, 403);
        $rows = DB::table('consents')->where('kiosk_session_id', $s->id)->orderBy('id')->lockForUpdate()->get();
        $c = $rows->first();
        Guard::require($rows->count() === 1 && $c->purpose === 'IDENTITY' && $c->policy_version === 'identity-demo-v1'
            && $c->consenter_capacity === 'SELF' && $c->consenter_user_id === $owner->id && $c->actor_user_id === $owner->id
            && $c->patient_profile_id === $patient->id && ! $c->visit_id && $c->accepted
            && Time::epoch($s->opened_at) <= Time::epoch($c->decided_at), 403);
        $linked = DB::table('identity_verifications')->where('kiosk_session_id', $s->id)
            ->where(fn ($q) => $q->whereNotNull('consumed_at')->orWhereNotNull('patient_profile_id'))->orderBy('id')->lockForUpdate()->get();
        $v = $linked->first();
        Guard::require($linked->count() === 1 && self::verified($v, $patient, $c), 403);
        $enrolled = self::enrolled($s, $c, $patient);
        if (! $enrolled) {
            $events = DB::table('audit_logs')->where('correlation_id', $s->id)->where('actor_type', 'HUMAN');
            Guard::require((clone $events)->where('action', 'CONTEXT_RESERVED')->where('actor_user_id', $s->opened_by_user_id)
                ->where('resource_type', 'kiosk_session')->where('resource_id', $s->id)->whereRaw("metadata->>'code' = 'WARGA_SELF'")->exists()
                && (clone $events)->where('action', 'CONSENT_DECIDED')->where('actor_user_id', $owner->id)->where('resource_type', 'consent')->where('resource_id', $c->id)->exists()
                && $events->where('action', 'PATIENT_CONFIRMED')->where('actor_user_id', $owner->id)->where('resource_type', 'patient_profile')
                    ->where('resource_id', $patient->id)->whereRaw("metadata->>'verification_id' = ?", [$v->id])->exists(), 403);
        }
        if (! $recovery) {
            Guard::require(! $c->revoked_at, 409);
            $registry = FixtureRegistry::fromDirectory(database_path('fixtures/identity_v1'));
            $ref = array_search($patient->synthetic_identity, SyntheticNik::SCENARIOS, true);
            [, $manifest] = ScenarioFixtureSeeder::catalog();
            $entry = $manifest['scenarios'][$ref] ?? null;
            Guard::require($ref !== false && $entry && $entry['patient_id'] === $patient->id && $entry['email'] === $owner->email, 403);
            try {
                $actual = IdentityData::fromArray(array_intersect_key((array) $patient, array_flip(['synthetic_identity', 'name', 'birth_date', 'sex'])));
                $case = $registry->resolve($v->fixture_key);
                Guard::require($case->subjectRef === $ref && $case->method === 'MOCK_OCR' && $case->providerBehavior === 'LOOKUP'
                    && $case->extracted && $case->extracted->matches($actual) && $registry->referenceFor($patient->synthetic_identity)?->matches($actual), 403);
            } catch (\InvalidArgumentException) {
                throw new Guard(403);
            }
        }

        return new self($c,$v,$enrolled);
    }
}
