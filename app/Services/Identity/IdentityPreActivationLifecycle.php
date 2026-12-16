<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Pre-visit withdrawal/recovery only. Not wired to HTTP until the separate activation gate. */
final class IdentityPreActivationLifecycle
{
    public function __construct(private readonly PreVisitContextService $contexts) {}

    private function actor(Request $r): User
    {
        return $this->contexts->actor($r);
    }

    private function lockActor(Request $r, User $u): void
    {
        $row = DB::table('users')->where('id', $u->id)->lockForUpdate()->first();
        if (!$row || $row->role !== $u->role->value || (int)$this->actor($r)->id !== (int)$u->id) {
            throw new IdentityServiceException(403);
        }
    }

    /** A provenance check, not an authorization grant. */
    private function provenance(object $s): bool
    {
        return $s->kind === 'SCREENING' && $s->visit_id === null && $s->appointment_id === null
            && DB::table('audit_logs')->where('resource_type', 'kiosk_session')->where('resource_id', $s->id)
                ->where('correlation_id', $s->id)->where('action', 'CONTEXT_RESERVED')->where('actor_user_id', $s->opened_by_user_id)->exists();
    }

    private function preVisit(object $s): bool
    {return $s->patient_profile_id === null && $this->provenance($s);}

    /** Only a coherent confirmed or registered adult graph is eligible for linked pre-visit withdrawal.
     * Preserve consumed history and linkage; no clinical/guardian cascade or automatic kiosk release. */
    private function linkedAdult(object $s,object $c,string $mode,?object $patient): bool
    {
        if(!in_array($mode,['SELF','RECORDED_SUBJECT'],true)||!$this->provenance($s)||$s->patient_profile_id===null||$s->patient_profile_id!==$c->patient_profile_id||$c->visit_id!==null)return false;
        if(DB::table('consents')->where('kiosk_session_id',$s->id)->where('purpose','!=','IDENTITY')->exists()||DB::table('assistance_requests')->where('kiosk_session_id',$s->id)->exists())return false;
        $rows=DB::table('identity_verifications')->where('kiosk_session_id',$s->id)->orderBy('id')->lockForUpdate()->get();
        $linked=$rows->filter(fn($v)=>$v->consumed_at!==null||$v->patient_profile_id!==null)->values();
        if($linked->count()!==1)return false;
        $v=$linked->first();
        if($v->consent_id!==$c->id||$v->patient_profile_id!==$s->patient_profile_id||$v->consumed_at===null||$v->status!=='VERIFIED'||$v->outcome_code!=='SUCCESS'||$v->method!=='MOCK_OCR'||(int)$v->actor_user_id!==(int)$c->actor_user_id)return false;
        if(!$patient||$patient->synthetic_identity!==$v->synthetic_identity)return false;
        return DB::table('audit_logs')->where('resource_type','patient_profile')->where('resource_id',$patient->id)->where('correlation_id',$s->id)->whereIn('action',['PATIENT_CONFIRMED','PATIENT_REGISTERED'])->where('actor_user_id',$c->actor_user_id)->whereRaw("metadata->>'verification_id' = ?",[$v->id])->exists();
    }

    /** The actual original consenter (or original recorder with explicit withdrawal attestation)
     * may withdraw after logout/re-login, cancellation or assignment loss. Never grants access. */
    public function withdraw(Request $r, string $consent, string $reason, ?bool $recordedWithdrawal = null): array
    {
        IdentityTransactions::outside();
        $u = $this->actor($r);
        if (!Str::isUuid($consent) || $reason !== 'WITHDRAWN') throw new IdentityServiceException(422);
        if ($u->role === Role::KADER ? $recordedWithdrawal !== true : $recordedWithdrawal !== null) throw new IdentityServiceException(422);
        return IdentityTransactions::run(function () use ($r, $u, $consent, $reason) {
            if((int)$this->actor($r)->id!==(int)$u->id)throw new IdentityServiceException(403);
            $initial = DB::table('consents')->where('id', $consent)->first();
            if (!$initial) throw new IdentityServiceException(403);
            $context = DB::table('kiosk_sessions')->where('id', $initial->kiosk_session_id)->first();
            if (!$context) throw new IdentityServiceException(403);
            $kiosk = DB::table('kiosks')->where('id', $context->kiosk_id)->lockForUpdate()->first();
            $s = DB::table('kiosk_sessions')->where('id', $context->id)->lockForUpdate()->first();
            if (!$kiosk || !$s || (int)$s->kiosk_id !== (int)$kiosk->id) throw new IdentityServiceException(403);
            $this->lockActor($r, $u);
            // Lock any linked profile before consent and verification rows.
            $patient=$s->patient_profile_id===null?null:DB::table('patient_profiles')->where('id',$s->patient_profile_id)->lockForUpdate()->first();
            $c = DB::table('consents')->where('id', $consent)->where('kiosk_session_id', $s->id)->lockForUpdate()->first();
            if (!$c || (int)$c->actor_user_id !== (int)$u->id) throw new IdentityServiceException(403);
            $mode = match ([$c->purpose, $c->consenter_capacity, $c->policy_version]) {
                ['IDENTITY', 'SELF', 'identity-demo-v1'] => 'SELF',
                ['IDENTITY', 'RECORDED_SUBJECT', 'identity-demo-v1'] => 'RECORDED_SUBJECT',
                default => null,
            };
            $authorized = $mode === 'RECORDED_SUBJECT'
                ? $u->role === Role::KADER && $c->consenter_user_id === null && (int)$s->opened_by_user_id === (int)$u->id
                : $mode !== null && $u->role === Role::WARGA && (int)$c->consenter_user_id === (int)$u->id;
            // Q31-03. Enrollment has a SYSTEM decision trail before account creation.
            $enrolled = $authorized && $mode === 'SELF' && \App\Services\Screening\IdentityProof::enrolled($s,$c,$patient);
            if (!$authorized || (!$enrolled && !DB::table('audit_logs')->where('resource_type', 'consent')->where('resource_id', $c->id)
                ->where('correlation_id', $s->id)->where('action', 'CONSENT_DECIDED')->where('actor_user_id', $u->id)->exists())) throw new IdentityServiceException(403);
            // Only an unlinked staged decision or the exact adult confirmation graph is supported.
            // Inconsistent partial links, clinical data and guardian grants remain fail-closed.
            if (DB::table('patient_guardians')->where('consent_id', $c->id)->exists()) throw new IdentityServiceException(409);
            if ($s->patient_profile_id!==null || $c->patient_profile_id!==null) {
                if(!$enrolled && !$this->linkedAdult($s,$c,$mode,$patient))throw new IdentityServiceException(409);
            } elseif (!$this->preVisit($s) || $c->visit_id!==null || DB::table('identity_verifications')->where('consent_id',$c->id)->where(function($q){$q->whereNotNull('consumed_at')->orWhereNotNull('patient_profile_id');})->exists())throw new IdentityServiceException(409);
            $t = now()->timestamp;
            if ($c->accepted !== true || $c->revoked_at !== null || $t < IdentityRules::epoch($c->decided_at)) throw new IdentityServiceException(409);
            DB::table('consents')->where('id', $c->id)->update(['revoked_at'=>IdentityRules::stamp($t), 'updated_at'=>IdentityRules::stamp($t)]);
            IdentityAudit::write((int)$u->id, $s->id, 'CONSENT_REVOKED', $c->id, $t, $reason);
            IdentityPendingReconciler::forContextLocked($s->id,(int)$u->id,$t,$c->id);
            $this->actor($r);
            return ['consent_id'=>$c->id, 'revoked_at'=>IdentityRules::stamp($t), 'simulated'=>true];
        });
    }

    /** Explicit recovery hint for currently assigned Kader, not a new reservation or auto-close.
     * Caller must NOT expose the hint to any other actor. Existing cancel rechecks all conditions. */
    public function recoverableContext(Request $r, int $kiosk): ?string
    {
        IdentityTransactions::outside();
        $u = $this->actor($r);
        if ($u->role !== Role::KADER || $kiosk <= 0) throw new IdentityServiceException(403);
        return IdentityTransactions::run(function () use ($r, $u, $kiosk) {
            if((int)$this->actor($r)->id!==(int)$u->id)throw new IdentityServiceException(403);
            $k = DB::table('kiosks')->where('id', $kiosk)->lockForUpdate()->first();
            if (!$k) throw new IdentityServiceException(403);
            $s = DB::table('kiosk_sessions')->where('kiosk_id', $kiosk)->whereNull('closed_at')->lockForUpdate()->first();
            $this->lockActor($r, $u);
            $assignment = DB::table('kader_assignments')->where('kiosk_id', $kiosk)->where('user_id', $u->id)->lockForUpdate()->first();
            if (!$assignment || $assignment->is_active !== true) throw new IdentityServiceException(403);
            if (!$s || !$this->preVisit($s) || IdentityRules::epoch($s->opened_at) > now()->timestamp
                || DB::table('consents')->where('kiosk_session_id', $s->id)->where('purpose', 'SCREENING')->exists()
                || DB::table('identity_verifications')->where('kiosk_session_id', $s->id)->where(function ($q) { $q->whereNotNull('consumed_at')->orWhereNotNull('patient_profile_id'); })->exists()
                || DB::table('assistance_requests')->where('kiosk_session_id', $s->id)->exists()) return null;
            return $s->id;
        });
    }
}
