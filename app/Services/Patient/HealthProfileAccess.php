<?php

declare(strict_types=1);

namespace App\Services\Patient;

use App\Enums\Role;
use App\Http\Middleware\IdentitySerializedStartSession as Serialized;
use App\Models\User;
use App\Services\Auth\ResourceScope;
use App\Services\Auth\SessionSecurity;
use App\Services\Identity\GuardianAudit;
use App\Services\Identity\GuardianVerificationService;
use App\Services\Identity\IdentityPersistedSession;
use App\Services\Identity\IdentityRules;
use App\Services\Patient\PatientServiceException as Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class HealthProfileAccess
{
    public function __construct(private ResourceScope $scope, private IdentityPersistedSession $sessions) {}

    public function session(Request $request): User
    {
        $actor = Auth::guard('web')->user();
        Guard::require($actor instanceof User && $request->hasSession(), 401);
        Guard::require($actor->role === Role::WARGA, 403);
        $id = $request->session()->getId();
        Guard::require($request->attributes->get(Serialized::ATTRIBUTE) === $id, 401);
        Serialized::assertHeld($id);
        $this->sessions->assertCurrent($request, $actor);

        return $actor;
    }

    public function history(Request $request): User
    {
        $actor = $this->session($request);
        if (! SessionSecurity::historyConfirmed($request, $actor)) {
            $request->session()->forget(SessionSecurity::HISTORY);
            throw new Guard(403, reauthRequired: true);
        }

        return $actor;
    }

    public function lockUsers(User $actor, ?int $kader = null): void
    {
        $users = DB::table('users')->whereIn('id', array_filter([$actor->id, $kader]))
            ->orderBy('id')->lock('for no key update')->pluck('role', 'id');
        Guard::require($users->get($actor->id) === 'WARGA'
            && ($kader === null || $users->get($kader) === 'KADER'), 403);
    }

    private function context(string $id): array
    {
        $kid = DB::table('kiosk_sessions')->where('id', $id)->value('kiosk_id');
        $kiosk = DB::table('kiosks')->where('id', $kid)->lockForUpdate()->first();
        $session = DB::table('kiosk_sessions')->where('id', $id)->lockForUpdate()->first();
        Guard::require($kiosk && $session && $session->kiosk_id === $kiosk->id
            && $session->kind === 'SCREENING' && $session->appointment_id === null, 403);

        return [$kiosk, $session];
    }

    public function read(User $actor, string $patient): void
    {
        Guard::require($this->scope->patients($actor)->whereKey($patient)->exists(), 403);
        if (DB::table('patient_profiles')->where('id', $patient)->where('user_id', $actor->id)->exists()) {
            $this->lockUsers($actor);
            DB::table('patient_profiles')->where('id', $patient)->where('user_id', $actor->id)
                ->lockForUpdate()->first() ?: throw new Guard(403);

            return;
        }

        // Candidates are locators only. Mirror Guardian revocation's context -> users ->
        // patient -> consent -> verification -> grant order, then re-authorize on locked facts.
        $link = DB::table('patient_guardians as g')->join('consents as c', 'c.id', '=', 'g.consent_id')
            ->where('g.patient_profile_id', $patient)->where('g.guardian_user_id', $actor->id)
            ->whereNull('g.revoked_at')->first(['g.id', 'g.consent_id', 'g.verified_by_user_id', 'c.kiosk_session_id']);
        Guard::require($link && $patient === GuardianVerificationService::CHILD_ID, 403);
        [, $session] = $this->context($link->kiosk_session_id);
        $issuer = (int) $link->verified_by_user_id;
        $this->lockUsers($actor, $issuer);
        $child = DB::table('patient_profiles')->where('id', $patient)->lockForUpdate()->first();
        $c = DB::table('consents')->where('id', $link->consent_id)->lockForUpdate()->first();
        $proofs = DB::table('identity_verifications')->where('consent_id', $link->consent_id)
            ->orderBy('id')->lockForUpdate()->limit(2)->get();
        $v = $proofs->first();
        $g = DB::table('patient_guardians')->where('id', $link->id)->lockForUpdate()->first();
        Guard::require($child && $child->user_id === null && $c && $g && $proofs->count() === 1
            && $g->revoked_at === null && $c->accepted === true && $c->revoked_at === null
            && $c->purpose === 'GUARDIAN' && $c->consenter_capacity === 'GUARDIAN'
            && $c->patient_profile_id === $patient && $c->consenter_user_id === $actor->id
            && $c->actor_user_id === $issuer && strtotime($c->decided_at) <= strtotime($g->verified_at)
            && $g->patient_profile_id === $patient && $g->guardian_user_id === $actor->id
            && $g->verified_by_user_id === $issuer && $g->consent_id === $c->id && $g->relationship === 'MOTHER'
            && $session->patient_profile_id === $patient && $session->opened_by_user_id === $issuer
            && $session->closed_by_user_id === $actor->id && $session->close_reason === 'COMPLETED'
            && $session->visit_id === null && $c->visit_id === null && $c->kiosk_session_id === $session->id
            && $c->policy_version === 'guardian-demo-v1' && $v->kiosk_session_id === $session->id
            && $v->actor_user_id === $issuer && $v->patient_profile_id === $patient
            && $v->method === 'GUARDIAN' && $v->fixture_key === 'C01_GUARDIAN'
            && $v->status === 'VERIFIED' && $v->outcome_code === 'SUCCESS'
            && $v->synthetic_identity === $child->synthetic_identity && $v->verified_at === $g->verified_at
            && $v->consumed_at !== null && $v->consumed_at === $session->closed_at
            && $v->expires_at !== null && strtotime($session->opened_at) <= strtotime($c->decided_at)
            && strtotime($g->verified_at) <= strtotime($v->consumed_at)
            && strtotime($v->consumed_at) < strtotime($v->expires_at)
            && strtotime($v->consumed_at) <= now()->timestamp
            && GuardianAudit::exists($session->id, 'GUARDIAN_RESERVED', $issuer, $session->id)
            && GuardianAudit::exists($session->id, 'GUARDIAN_DECIDED', $actor->id, $session->id)
            && GuardianAudit::exists($session->id, 'GUARDIAN_RECORDED', $issuer, $c->id)
            && GuardianAudit::exists($session->id, 'GUARDIAN_VERIFIED', $issuer, $v->id)
            && GuardianAudit::exists($session->id, 'GUARDIAN_GRANTED', $actor->id, $patient)
            && $this->scope->patients($actor)->whereKey($patient)->exists(), 403);
    }

    /** Only the established synthetic fixture policy has provenance at this checkpoint. */
    public function screening(User $actor, string $patient, string $sessionId, string $consentId): string
    {
        foreach ([$patient, $sessionId, $consentId] as $id) {
            Guard::require(Str::isUuid($id));
        }
        [$kiosk, $s] = $this->context($sessionId);
        $issuer = (int) $s->opened_by_user_id;
        $this->lockUsers($actor, $issuer);
        // Serialize revisions and ownership changes while permitting FK key-share locks.
        $owner = DB::table('patient_profiles')->where('id', $patient)->lock('for no key update')->first();
        Guard::require($owner && $owner->user_id === $actor->id && $s->patient_profile_id === $owner->id
            && $kiosk->status === 'ACTIVE' && $s->closed_at === null && $s->visit_id !== null, 403);
        $assignment = DB::table('kader_assignments')->where('user_id', $issuer)
            ->where('kiosk_id', $kiosk->id)->lockForUpdate()->first();
        $date = IdentityRules::serviceDate(now()->timestamp);
        $day = DB::table('kiosk_service_days')->where('kiosk_id', $kiosk->id)
            ->where('service_date', $date)->lockForUpdate()->first();
        $visit = DB::table('visits')->where('id', $s->visit_id)->lockForUpdate()->first();
        $c = DB::table('consents')->where('id', $consentId)->lockForUpdate()->first();
        Guard::require($assignment?->is_active === true && $day?->screening_enabled === true
            && $visit && $visit->status === 'IN_PROGRESS' && $visit->patient_profile_id === $patient
            && $visit->kiosk_id === $kiosk->id && $c && $c->kiosk_session_id === $sessionId
            && $c->patient_profile_id === $patient && $c->visit_id === $visit->id
            && ! DB::table('consents')->where('kiosk_session_id', $sessionId)
                ->where('purpose', 'SCREENING')->where('id', '<>', $consentId)->exists()
            && $c->purpose === 'SCREENING' && $c->policy_version === 'synthetic-fixture-v1'
            && $c->consenter_capacity === 'SELF' && $c->consenter_user_id === $actor->id
            && $c->actor_user_id === $issuer && $c->accepted === true && $c->revoked_at === null
            && IdentityRules::serviceDate(strtotime($s->opened_at)) === $date
            && IdentityRules::screeningHours(strtotime($s->opened_at))
            && strtotime($s->opened_at) <= strtotime($c->decided_at)
            && strtotime($c->decided_at) <= strtotime($visit->started_at)
            && strtotime($visit->started_at) <= now()->timestamp, 403);

        return $date;
    }
}
