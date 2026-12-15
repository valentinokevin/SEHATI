<?php

declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\DB;

/** No invented failure codes. Before deadline, revoked/closed attempts are blocked by
 * consent/context gates. At deadline, expire unused attempts under existing locks. */
final class IdentityPendingReconciler
{
    // Caller already holds kiosk and context locks; only authorized callers in services.
    public static function forContextLocked(string $context,int $actor,int $now,?string $consent=null): void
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
    public static function forClosedKioskLocked(int $kiosk,int $actor,int $now): void
    {
        if (DB::transactionLevel()<1) throw new \LogicException('Cleanup requires transaction.');
        $ids=DB::table('kiosk_sessions as s')->where('s.kiosk_id',$kiosk)->whereNotNull('s.closed_at')->where('s.kind','SCREENING')
            ->whereNull('s.patient_profile_id')->whereNull('s.visit_id')->whereNull('s.appointment_id')
            ->whereExists(function($q)use($now){$q->selectRaw('1')->from('identity_verifications as v')->whereColumn('v.kiosk_session_id','s.id')->whereNull('v.consumed_at')->whereNull('v.patient_profile_id')->whereIn('v.status',['PENDING','VERIFIED'])->where('v.expires_at','<=',IdentityRules::stamp($now));})
            ->orderBy('s.id')->limit(50)->pluck('s.id');
        foreach($ids as $id) self::forContextLocked($id,$actor,$now);
    }
}
