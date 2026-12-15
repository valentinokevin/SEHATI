<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Enums\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Initial identity/guardian decision only; no guardian grant, screening or patient creation. */
final class IdentityConsentService
{
    public function __construct(private readonly PreVisitContextService $contexts) {}
    public function decide(Request $r,string $context,bool $accepted,string $policy,?string $handoff=null,?bool $recordedDecision=null,?string $relationship=null): array
    {
        IdentityTransactions::outside();
        $u=$this->contexts->actor($r); $actor=(int)$u->id;
        if(!Str::isUuid($context)) throw new IdentityServiceException(422);
        if($u->role===Role::WARGA){
            if($handoff===null||$recordedDecision!==null)throw new IdentityServiceException(422);
            $m=IdentityHandoff::open($handoff,$actor,$context,now()->timestamp);
            $previous=$r->session()->get(PreVisitContextService::MARKER);
            if(is_array($previous)&&($previous['context_id']??null)!==$context&&IdentityTransactions::run(fn()=>DB::table('kiosk_sessions')->where('id',$previous['context_id'])->whereNull('closed_at')->exists()))throw new IdentityServiceException(409);
        }else{
            $m=$this->contexts->marker($r,$context);
            if($m['mode']!=='KADER_RECORDED_SUBJECT'||$handoff!==null)throw new IdentityServiceException(403);
            // Explicit confirmation that the actual synthetic subject's decision was recorded, even if declined.
            if($recordedDecision!==true)throw new IdentityServiceException(422);
        }
        $mode=$m['mode'];
        if(!in_array($mode,['WARGA_SELF','KADER_RECORDED_SUBJECT'],true))throw new IdentityServiceException(403);
        if($policy!==IdentityRules::policy($mode)||($mode==='GUARDIAN'?$relationship!=='MOTHER':$relationship!==null))throw new IdentityServiceException(422);
        $id=IdentityTransactions::run(function()use($r,$m,$actor,$accepted,$policy,$mode,$context){
            $s=$this->contexts->lockBound($r,$m);
            $t=now()->timestamp;
            if($mode!=='KADER_RECORDED_SUBJECT'&&!IdentityRules::validWindow($t,$m['issued_at'],IdentityRules::HANDOFF_SECONDS))throw new IdentityServiceException(409);
            // The first decision (including denial) consumes this handoff, under kiosk/session lock.
            if(DB::table('consents')->where('kiosk_session_id',$context)->lockForUpdate()->first())throw new IdentityServiceException(409);
            $id=(string)Str::uuid();
            DB::table('consents')->insert(['id'=>$id,'kiosk_session_id'=>$context,'actor_user_id'=>$actor,
                'consenter_user_id'=>$mode==='KADER_RECORDED_SUBJECT'?null:$actor,'consenter_capacity'=>IdentityRules::capacity($mode),
                'purpose'=>IdentityRules::purpose($mode),'policy_version'=>$policy,'accepted'=>$accepted,
                'decided_at'=>IdentityRules::stamp($t),'created_at'=>IdentityRules::stamp($t),'updated_at'=>IdentityRules::stamp($t)]);
            IdentityAudit::write($actor,$context,'CONSENT_DECIDED',$id,$t,$policy,$accepted);return $id;
        });
        $m['bound_actor']=$actor;$m['consent_id']=$id;$this->contexts->bindMarker($r,$m);
        return ['consent_id'=>$id,'accepted'=>$accepted,'purpose'=>IdentityRules::purpose($mode),'guardian_receipt'=>null,'receipt_expires_at'=>null,'next_action'=>!$accepted?'CANCEL_CONTEXT':($mode==='GUARDIAN'?'WAIT_GUARDIAN_MODULE':'VERIFY_IDENTITY'),'simulated'=>true];
    }
    /** Requires the caller's locked context. The initial decision cannot authorize a different subject or actor. */
    public function lockConsent(array $m,string $id,bool $requireAccepted=true): object
    {
        if(DB::transactionLevel()<1)throw new \LogicException('Consent requires transaction.');
        if(!Str::isUuid($id))throw new IdentityServiceException(422);
        if(($m['consent_id']??null)!==$id)throw new IdentityServiceException(403);
        $c=DB::table('consents')->where('id',$id)->where('kiosk_session_id',$m['context_id'])->lockForUpdate()->first();
        $mode=$m['mode'];$actor=$m['bound_actor'];
        if(!$c||(int)$c->actor_user_id!==$actor||$c->purpose!==IdentityRules::purpose($mode)||$c->consenter_capacity!==IdentityRules::capacity($mode)
            ||$c->policy_version!==IdentityRules::policy($mode)||($mode==='KADER_RECORDED_SUBJECT'?$c->consenter_user_id!==null:(int)$c->consenter_user_id!==$actor)
            ||$c->patient_profile_id!==null||$c->visit_id!==null)throw new IdentityServiceException(403);
        if(IdentityRules::epoch($c->decided_at)>now()->timestamp||($requireAccepted&&($c->accepted!==true||$c->revoked_at!==null)))throw new IdentityServiceException(409);
        return $c;
    }
    public function revoke(Request $r,string $context,string $consent,string $reason): array
    {
        IdentityTransactions::outside();
        $m=$this->contexts->marker($r,$context);
        if(!in_array($reason,IdentityRules::REVOKE_REASONS,true))throw new IdentityServiceException(422);
        // Pre-visit only; later patient/guardian revocation requires the atomic F2.2.3 service.
        $t=IdentityTransactions::run(function()use($r,$m,$consent,$reason){
            $this->contexts->lockBound($r,$m,true);$this->lockConsent($m,$consent);
            $t=now()->timestamp;
            DB::table('consents')->where('id',$consent)->update(['revoked_at'=>IdentityRules::stamp($t),'updated_at'=>IdentityRules::stamp($t)]);
            IdentityAudit::write($m['bound_actor'],$m['context_id'],'CONSENT_REVOKED',$consent,$t,$reason);
            IdentityPendingReconciler::forContextLocked($m['context_id'],$m['bound_actor'],$t,$consent);return $t;
        });
        return ['consent_id'=>$consent,'revoked_at'=>IdentityRules::stamp($t),'simulated'=>true];
    }
}
