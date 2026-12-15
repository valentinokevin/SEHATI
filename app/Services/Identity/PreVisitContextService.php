<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Enums\Role;
use App\Integrations\Identity\{FixtureRegistry,IdentityData};
use Database\Seeders\ScenarioFixtureSeeder;
use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB};
use Illuminate\Support\Str;

/** Pre-visit only. Never activates a kiosk, creates a patient/visit, or grants clinical access. */
final class PreVisitContextService
{
    public const MARKER='sehati.identity.context.v1';
    public function __construct(private readonly FixtureRegistry $registry, private readonly bool $durable = false) {}
    public function actor(Request $r): User
    {
        $u=Auth::guard('web')->user();
        if (!$u instanceof User || !$r->hasSession() || !SessionSecurity::active($r,$u)) throw new IdentityServiceException(401);
        if (!in_array($u->role,[Role::WARGA,Role::KADER],true)) throw new IdentityServiceException(403);
        // R2 is an internal service-test checkpoint. R3 must provide durable locking
        // before a non-test caller can use these services.
        if (!$this->durable && !app()->environment('testing')) throw new IdentityServiceException(503);
        if ($this->durable) {
            if (!class_exists(\App\Http\Middleware\IdentitySerializedStartSession::class) || !class_exists(IdentityPersistedSession::class)) throw new IdentityServiceException(503);
            $bound = $r->attributes->get(\App\Http\Middleware\IdentitySerializedStartSession::ATTRIBUTE);
            if (!is_string($bound) || $bound !== $r->session()->getId()) throw new IdentityServiceException(401);
            if (DB::transactionLevel() > 0) {
                \App\Http\Middleware\IdentitySerializedStartSession::assertHeld($bound);
                (new IdentityPersistedSession())->assertCurrent($r, $u);
            }
        }
        return $u;
    }
    public function marker(Request $r, string $context): array
    {
        $u=$this->actor($r); $m=$r->session()->get(self::MARKER);
        if (!is_array($m) || ($m['context_id']??null)!==$context || ($m['bound_actor']??null)!==(int)$u->id
            || !in_array($m['mode']??null,IdentityRules::MODES,true) || !is_string($m['subject_ref']??null)
            || !is_int($m['issuer_id']??null) || !is_int($m['issued_at']??null) || !array_key_exists('participant_id',$m) || ($m['participant_id']!==null&&!is_int($m['participant_id']))) throw new IdentityServiceException(403);
        return $m;
    }
    private function subject(string $ref): array
    {
        try { return $this->registry->authorization->subject($ref); } catch (\InvalidArgumentException) { throw new IdentityServiceException(422); }
    }
    private function lockUsers(array $ids): array
    {
        $ids=array_values(array_unique($ids)); sort($ids,SORT_NUMERIC);
        return DB::table('users')->whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id')->all();
    }
    private function assigned(int $kiosk,int $kader): bool
    {
        $row=DB::table('kader_assignments')->where('kiosk_id',$kiosk)->where('user_id',$kader)->lockForUpdate()->first();
        return $row!==null && $row->is_active===true;
    }
    private function eligibility(array $m,array $users): void
    {
        $issuer=$users[$m['issuer_id']]??null;
        $pid=$m['participant_id']??null;
        $participant=$pid===null?$issuer:($users[$pid]??null);
        $mode=$m['mode']; $subject=$this->subject($m['subject_ref']);
        if (!in_array($mode,['WARGA_SELF','KADER_RECORDED_SUBJECT'],true)) throw new IdentityServiceException(403);
        if (!$issuer || $issuer->role!=='KADER' || !$participant || $subject['mode']!==$mode
            || ($mode==='KADER_RECORDED_SUBJECT' ? $pid!==null : ($pid===null || $participant->role!=='WARGA'))
            || !$this->registry->authorization->allows($m['subject_ref'],$mode,$participant->email,Role::from($participant->role),$subject['relationship'])) throw new IdentityServiceException(403);
        // A catalog alias alone does not establish account or patient ownership.
        $identity=$subject['synthetic_identity'];
        $profiles=DB::table('patient_profiles')->where(function($q)use($identity,$mode,$participant){
            $q->where('synthetic_identity',$identity);
            if($mode==='WARGA_SELF')$q->orWhere('user_id',$participant->id);
        })->orderBy('id')->lockForUpdate()->get();
        if($mode==='KADER_RECORDED_SUBJECT'){
            if($profiles->count()>1 || ($profiles->isNotEmpty() && $profiles->first()->user_id!==null)) throw new IdentityServiceException(403);
            return;
        }
        $profile=$profiles->first();
        if($profiles->count()!==1 || !$profile || $profile->user_id===null || (int)$profile->user_id!==(int)$participant->id || $profile->synthetic_identity!==$identity) throw new IdentityServiceException(403);
        try{
            [, $manifest]=ScenarioFixtureSeeder::catalog();
            $entry=$manifest['scenarios'][$m['subject_ref']]??null;
            $reference=$this->registry->referenceFor($identity);
            $actual=IdentityData::fromArray(['synthetic_identity'=>$profile->synthetic_identity,'name'=>$profile->name,'birth_date'=>$profile->birth_date,'sex'=>$profile->sex]);
            if(!$entry || $entry['patient_id']!==$profile->id || $entry['email']!==$participant->email || !$reference || !$reference->matches($actual)) throw new \InvalidArgumentException('Profile linkage mismatch.');
        }catch(\Throwable){throw new IdentityServiceException(403);}
    }
    public function reserve(Request $r, int $kiosk, string $mode, string $subject, ?int $participant=null): array
    {
        IdentityTransactions::outside();
        $u=$this->actor($r); if ($u->role!==Role::KADER) throw new IdentityServiceException(403);
        if ($mode==='GUARDIAN') throw new IdentityServiceException(403);
        if ($kiosk<=0 || !in_array($mode,IdentityRules::MODES,true) || ($mode==='KADER_RECORDED_SUBJECT' ? $participant!==null : ($participant===null || $participant<=0))) throw new IdentityServiceException(422);
        // Do not overwrite a live reservation marker; orphan cancellation is explicit.
        $previous=$r->session()->get(self::MARKER);
        if (is_array($previous) && (!is_string($previous['context_id']??null) || !Str::isUuid($previous['context_id']) || IdentityTransactions::run(fn()=>DB::table('kiosk_sessions')->where('id',$previous['context_id'])->whereNull('closed_at')->exists()))) throw new IdentityServiceException(409);
        [$m,$token]=IdentityTransactions::run(function()use($r,$u,$kiosk,$mode,$subject,$participant){
            $k=DB::table('kiosks')->where('id',$kiosk)->lockForUpdate()->first();
            if (!$k) throw new IdentityServiceException(403);
            $open=DB::table('kiosk_sessions')->where('kiosk_id',$kiosk)->whereNull('closed_at')->lockForUpdate()->first();
            $issuer=(int)$u->id; $users=$this->lockUsers($participant===null?[$issuer]:[$issuer,$participant]);
            $m=['context_id'=>(string)Str::uuid(),'issuer_id'=>$issuer,'participant_id'=>$participant,'mode'=>$mode,'subject_ref'=>$subject,'issued_at'=>now()->timestamp];
            $this->eligibility($m,$users);
            if (!$this->assigned($kiosk,$issuer)) throw new IdentityServiceException(403);
            $t=now()->timestamp; $m['issued_at']=$t;
            $date=IdentityRules::serviceDate($t);
            $day=DB::table('kiosk_service_days')->where('kiosk_id',$kiosk)->where('service_date',$date)->lockForUpdate()->first();
            $t=now()->timestamp; $m['issued_at']=$t;
            if (IdentityRules::serviceDate($t)!==$date) throw new IdentityServiceException(409);
            if ($k->status!=='ACTIVE' || $open || !$day || $day->screening_enabled!==true || !IdentityRules::screeningHours($t)) throw new IdentityServiceException(409);
            if((int)$this->actor($r)->id!==$issuer)throw new IdentityServiceException(403);
            // Encrypt before commit: encryption failure rolls back reservation.
            $token=$participant===null?null:IdentityHandoff::issue($m);
            DB::table('kiosk_sessions')->insert(['id'=>$m['context_id'],'kiosk_id'=>$kiosk,'opened_by_user_id'=>$issuer,'kind'=>'SCREENING','opened_at'=>IdentityRules::stamp($t),'created_at'=>IdentityRules::stamp($t),'updated_at'=>IdentityRules::stamp($t)]);
            self::reconcileClosedKioskLocked($kiosk,$issuer,$t);
            IdentityAudit::write($issuer,$m['context_id'],'CONTEXT_RESERVED',$m['context_id'],$t,$mode);
            return [$m,$token];
        });
        $r->session()->put(self::MARKER,$m+['bound_actor'=>(int)$u->id]);
        return ['context_id'=>$m['context_id'],'handoff_token'=>$token,'handoff_expires_at'=>$token===null?null:IdentityRules::stamp($m['issued_at']+IdentityRules::HANDOFF_SECONDS),'simulated'=>true];
    }
    /** Call ONLY inside transaction. Kiosk -> session -> users -> profiles -> assignment; then caller locks consent/verification. */
    public function lockBound(Request $r, array $m, bool $allowClosed=false): object
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Identity context requires transaction.');
        $u=$this->actor($r); $id=$m['context_id'];
        if (!Str::isUuid($id)) throw new IdentityServiceException(422);
        $candidate=DB::table('kiosk_sessions')->where('id',$id)->first();
        if (!$candidate) throw new IdentityServiceException(403);
        $k=DB::table('kiosks')->where('id',$candidate->kiosk_id)->lockForUpdate()->first();
        $s=DB::table('kiosk_sessions')->where('id',$id)->lockForUpdate()->first();
        $actor=(int)$u->id; $issuer=$m['issuer_id']; $pid=$m['participant_id'];
        if (!$s || !$k || (int)$s->kiosk_id!==(int)$k->id || (int)$s->opened_by_user_id!==$issuer || $s->kind!=='SCREENING'
            || IdentityRules::epoch($s->opened_at)!==$m['issued_at']
            || ($m['mode']==='KADER_RECORDED_SUBJECT' ? $actor!==$issuer : $actor!==$pid)) throw new IdentityServiceException(403);
        $users=$this->lockUsers($pid===null?[$issuer]:[$issuer,$pid]);
        $this->eligibility($m,$users);
        if (!$this->assigned((int)$k->id,$issuer)) throw new IdentityServiceException(403);
        if ((!$allowClosed && ($s->closed_at!==null || $k->status!=='ACTIVE')) || $s->patient_profile_id!==null || $s->visit_id!==null || $s->appointment_id!==null || IdentityRules::epoch($s->opened_at)>now()->timestamp) throw new IdentityServiceException(409);
        if((int)$this->actor($r)->id!==$actor)throw new IdentityServiceException(403);
        return $s;
    }
    public function cancel(Request $r,string $context,string $reason): array
    {
        IdentityTransactions::outside();
        $u=$this->actor($r); if($u->role!==Role::KADER) throw new IdentityServiceException(403);
        if (!Str::isUuid($context)||!in_array($reason,IdentityRules::CANCEL_REASONS,true)) throw new IdentityServiceException(422);
        $closed=IdentityTransactions::run(function()use($r,$u,$context,$reason){
            $c=DB::table('kiosk_sessions')->where('id',$context)->first(); if(!$c)throw new IdentityServiceException(403);
            $k=DB::table('kiosks')->where('id',$c->kiosk_id)->lockForUpdate()->first();
            $s=DB::table('kiosk_sessions')->where('id',$context)->lockForUpdate()->first();
            $actor=(int)$u->id; $users=$this->lockUsers([$actor]);
            if(!$s||!$k||(int)$s->kiosk_id!==(int)$k->id||($users[$actor]->role??null)!=='KADER'||!$this->assigned((int)$k->id,$actor))throw new IdentityServiceException(403);
            // Audit establishes this was a pre-visit reservation, never actor authority.
            if ($s->kind!=='SCREENING'||$s->closed_at!==null||$s->patient_profile_id!==null||$s->visit_id!==null||$s->appointment_id!==null
                || !DB::table('audit_logs')->where('resource_type','kiosk_session')->where('resource_id',$context)->where('action','CONTEXT_RESERVED')->where('actor_user_id',$s->opened_by_user_id)->exists()
                || DB::table('consents')->where('kiosk_session_id',$context)->where('purpose','SCREENING')->exists()
                || DB::table('identity_verifications')->where('kiosk_session_id',$context)->whereNotNull('consumed_at')->exists()
                || DB::table('assistance_requests')->where('kiosk_session_id',$context)->exists()) throw new IdentityServiceException(409);
            if((int)$this->actor($r)->id!==$actor)throw new IdentityServiceException(403);
            $t=now()->timestamp; if($t<IdentityRules::epoch($s->opened_at))throw new IdentityServiceException(409);
            DB::table('kiosk_sessions')->where('id',$context)->update(['closed_by_user_id'=>$actor,'closed_at'=>IdentityRules::stamp($t),'close_reason'=>'CANCELLED','updated_at'=>IdentityRules::stamp($t)]);
            IdentityAudit::write($actor,$context,'CONTEXT_CANCELLED',$context,$t,$reason);
            self::reconcileContextLocked($context,$actor,$t);return IdentityRules::stamp($t);
        });
        if(($r->session()->get(self::MARKER)['context_id']??null)===$context)$r->session()->forget(self::MARKER);
        return ['context_id'=>$context,'closed_at'=>$closed,'simulated'=>true];
    }

    // R2 bridge: unchanged historical cleanup algorithm, private to this service.
    // R3 must extract/reconcile it with IdentityPendingReconciler, not duplicate it.
    // Caller already holds kiosk and context locks; only authorized callers in services.
    private static function reconcileContextLocked(string $context,int $actor,int $now,?string $consent=null): void
    {
        if (DB::transactionLevel() < 1) throw new \LogicException('Cleanup requires transaction.');
        $s=DB::table('kiosk_sessions')->where('id',$context)->lockForUpdate()->first();
        if (!$s || $s->kind!=='SCREENING' || $s->patient_profile_id!==null || $s->visit_id!==null || $s->appointment_id!==null
            || !DB::table('audit_logs')->where('resource_type','kiosk_session')->where('resource_id',$context)->where('correlation_id',$context)->where('action','CONTEXT_RESERVED')->where('actor_user_id',$s->opened_by_user_id)->exists()) return;
        $cs=DB::table('consents')->where('kiosk_session_id',$context)->whereIn('purpose',['IDENTITY','GUARDIAN'])->whereNull('patient_profile_id')->whereNull('visit_id');
        if ($consent!==null) $cs->where('id',$consent);
        if ($s->closed_at===null) $cs->whereNotNull('revoked_at');
        $ids=$cs->orderBy('id')->lockForUpdate()->pluck('id')->all();
        if (!$ids) return;
        $rows=DB::table('identity_verifications')->where('kiosk_session_id',$context)->whereIn('consent_id',$ids)
            ->whereNull('consumed_at')->whereNull('patient_profile_id')->whereIn('status',['PENDING','VERIFIED'])
            ->where('expires_at','<=',IdentityRules::stamp($now))->orderBy('id')->lockForUpdate()->get();
        foreach($rows as $v){
            $change=IdentityRules::elapsedState($v->status,false,$now,IdentityRules::epoch($v->expires_at));
            if ($change===null) continue;
            DB::table('identity_verifications')->where('id',$v->id)->update($change+['updated_at'=>IdentityRules::stamp($now)]);
            IdentityAudit::write($actor,$context,'VERIFICATION_EXPIRED',$v->id,$now,$change['outcome_code']??'EXPIRED');
        }
    }
    // Bounded, opportunistic cleanup of prior closed pre-visit contexts at an authorized new reservation.
    // Never clears kiosk occupancy, linked clinical rows or unexpired attempts.
    private static function reconcileClosedKioskLocked(int $kiosk,int $actor,int $now): void
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Cleanup requires transaction.');
        $ids=DB::table('kiosk_sessions as s')->where('s.kiosk_id',$kiosk)->whereNotNull('s.closed_at')->where('s.kind','SCREENING')
            ->whereNull('s.patient_profile_id')->whereNull('s.visit_id')->whereNull('s.appointment_id')
            ->whereExists(function($q)use($now){$q->selectRaw('1')->from('identity_verifications as v')->whereColumn('v.kiosk_session_id','s.id')->whereNull('v.consumed_at')->whereNull('v.patient_profile_id')->whereIn('v.status',['PENDING','VERIFIED'])->where('v.expires_at','<=',IdentityRules::stamp($now));})
            ->orderBy('s.id')->limit(50)->pluck('s.id');
        foreach($ids as $id) self::reconcileContextLocked($id,$actor,$now);
    }
}
