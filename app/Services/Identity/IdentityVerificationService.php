<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Enums\VerificationOutcome;
use App\Integrations\Identity\{FixtureCase,FixtureRegistry,IdentityData};
use App\Integrations\OCR\OcrProvider;
use App\Integrations\Dukcapil\DukcapilProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Orchestration only. Adapters run outside service transactions. No routes or patient writes. */
final class IdentityVerificationService
{
    public function __construct(private readonly FixtureRegistry $registry,private readonly PreVisitContextService $contexts,
        private readonly IdentityConsentService $consents,private readonly OcrProvider $ocr,private readonly DukcapilProvider $provider) {}
    private function resolve(string $fixture,array $m): FixtureCase
    {
        try{$case=$this->registry->resolve($fixture);}catch(\InvalidArgumentException){throw new IdentityServiceException(422);}
        if($case->subjectRef!==$m['subject_ref'])throw new IdentityServiceException(403);
        if($m['mode']==='GUARDIAN'||$case->method!=='MOCK_OCR')throw new IdentityServiceException(409);
        return $case;
    }
    private function gate(Request $r,array $m,string $consent): void
    {
        // Ensure marker still exists and is exactly the one used at start (e.g. logout or context change).
        if($this->contexts->marker($r,$m['context_id'])!==$m)throw new IdentityServiceException(403);
        $this->contexts->lockBound($r,$m);$this->consents->lockConsent($m,$consent);
    }
    private function expire(object $v,array $m,int $t): bool
    {
        $change=IdentityRules::elapsedState($v->status,$v->consumed_at!==null,$t,IdentityRules::epoch($v->expires_at));
        if($change===null)return false;
        DB::table('identity_verifications')->where('id',$v->id)->update($change+['updated_at'=>IdentityRules::stamp($t)]);
        IdentityAudit::write($m['bound_actor'],$m['context_id'],'VERIFICATION_EXPIRED',$v->id,$t,$change['outcome_code']??'EXPIRED');return true;
    }
    private function pending(Request $r,array $m,string $consent,string $id,FixtureCase $case): object
    {
        $this->gate($r,$m,$consent);
        $v=DB::table('identity_verifications')->where('id',$id)->where('kiosk_session_id',$m['context_id'])->lockForUpdate()->first();
        if(!$v||(int)$v->actor_user_id!==$m['bound_actor']||$v->consent_id!==$consent||$v->fixture_key!==$case->key||$v->method!=='MOCK_OCR')throw new IdentityServiceException(403);
        if($v->status!=='PENDING'||$v->consumed_at!==null||$v->patient_profile_id!==null)throw new IdentityServiceException(409);
        return $v;
    }
    private function result(string $id,string $status,string $outcome,string $expiry): array
    {
        return ['verification_id'=>$id,'status'=>$status,'outcome_code'=>$outcome,'expires_at'=>IdentityRules::stamp(IdentityRules::epoch($expiry)),
            'masked_profile'=>null,'next_action'=>$status==='VERIFIED'?'WAIT_REGISTRATION_MODULE':'RETRY_VERIFICATION',
            'simulated'=>true,'message'=>'Simulasi verifikasi identitas — bukan verifikasi Dukcapil resmi.'];
    }
    public function verify(Request $r,string $context,string $consent,string $fixture): array
    {
        $m=$this->contexts->marker($r,$context);$case=$this->resolve($fixture,$m);
        // Do not allow orchestration to hold caller-owned transaction locks across provider calls.
        if(DB::transactionLevel()!==0)throw new \LogicException('Verification orchestration requires no outer transaction.');
        $id=IdentityTransactions::run(function()use($r,$m,$consent,$case,$context){
            $this->gate($r,$m,$consent);$t=now()->timestamp;
            $all=DB::table('identity_verifications')->where('kiosk_session_id',$context)->orderBy('id')->lockForUpdate()->get();
            foreach($all as $v){
                if($v->consumed_at!==null||$v->patient_profile_id!==null)throw new IdentityServiceException(409);
                if($this->expire($v,$m,$t))continue;
                if(in_array($v->status,['PENDING','VERIFIED'],true))throw new IdentityServiceException(409);
            }
            $id=(string)Str::uuid();
            DB::table('identity_verifications')->insert(['id'=>$id,'actor_user_id'=>$m['bound_actor'],'kiosk_session_id'=>$context,'consent_id'=>$consent,
                'fixture_key'=>$case->key,'method'=>'MOCK_OCR','status'=>'PENDING','created_at'=>IdentityRules::stamp($t),
                'updated_at'=>IdentityRules::stamp($t),'expires_at'=>IdentityRules::stamp($t+IdentityRules::VERIFICATION_SECONDS)]);
            IdentityAudit::write($m['bound_actor'],$context,'VERIFICATION_STARTED',$id,$t);return $id;
        });
        // A short gate before each adapter. Revocation may race a running adapter; finalization rechecks under locks.
        $deadline=IdentityTransactions::run(function()use($r,$m,$consent,$id,$case){$v=$this->pending($r,$m,$consent,$id,$case);return $this->expire($v,$m,now()->timestamp)?$v->expires_at:null;});
        if($deadline!==null)return $this->result($id,'FAILED','TIMEOUT',$deadline);
        try{$extraction=$this->ocr->extract($case);}catch(\Throwable){throw new IdentityServiceException(503);}
        $outcome=$extraction->outcome;$identity=null;
        if($outcome===VerificationOutcome::SUCCESS){
            $deadline=IdentityTransactions::run(function()use($r,$m,$consent,$id,$case){$v=$this->pending($r,$m,$consent,$id,$case);return $this->expire($v,$m,now()->timestamp)?$v->expires_at:null;});
            if($deadline!==null)return $this->result($id,'FAILED','TIMEOUT',$deadline);
            if(!$extraction->identity)throw new IdentityServiceException(503);
            try{$p=$this->provider->verify($extraction->identity,$case);}catch(\Throwable){throw new IdentityServiceException(503);}
            $outcome=$p->outcome;$identity=$p->identity;
        }
        return IdentityTransactions::run(function()use($r,$m,$consent,$id,$case,$outcome,$identity){
            $v=$this->pending($r,$m,$consent,$id,$case);$t=now()->timestamp;
            if($this->expire($v,$m,$t))return $this->result($id,'FAILED','TIMEOUT',$v->expires_at);
            if($t<IdentityRules::epoch($v->created_at))throw new IdentityServiceException(409);
            $success=$outcome===VerificationOutcome::SUCCESS;
            if($success){$subject=$this->registry->authorization->subject($m['subject_ref']);
                $reference=$this->registry->referenceFor($subject['synthetic_identity']);
                if(!$identity instanceof IdentityData||!$reference||!$reference->matches($identity)||$case->providerBehavior!=='LOOKUP'||$case->extracted===null||!$case->extracted->matches($identity))throw new IdentityServiceException(503);
            }
            $status=$success?'VERIFIED':'FAILED';
            DB::table('identity_verifications')->where('id',$id)->update(['status'=>$status,'outcome_code'=>$outcome->value,
                'synthetic_identity'=>$success?$identity->syntheticIdentity:null,'verified_at'=>$success?IdentityRules::stamp($t):null,'updated_at'=>IdentityRules::stamp($t)]);
            IdentityAudit::write($m['bound_actor'],$m['context_id'],'VERIFICATION_FINALIZED',$id,$t,$outcome->value);
            return $this->result($id,$status,$outcome->value,$v->expires_at);
        });
    }
    /** Requires caller-owned transaction. Null means an expired attempt was reconciled.
     * Returned row is INTERNAL ONLY; never serialize it. All acquired locks remain held.
     */
    public function lockUsable(Request $r,array $m,string $consent,string $verification): ?object
    {
        if(DB::transactionLevel()<1)throw new \LogicException('Verification eligibility requires transaction.');
        if(!Str::isUuid($verification))throw new IdentityServiceException(422);
        $this->gate($r,$m,$consent);
        $v=DB::table('identity_verifications')->where('id',$verification)->where('kiosk_session_id',$m['context_id'])->lockForUpdate()->first();
        if(!$v||(int)$v->actor_user_id!==$m['bound_actor']||$v->consent_id!==$consent)throw new IdentityServiceException(403);
        $case=$this->resolve($v->fixture_key,$m);$t=now()->timestamp;
        if($this->expire($v,$m,$t))return null;
        if($v->method!=='MOCK_OCR'||$case->providerBehavior!=='LOOKUP'||$case->extracted===null||!$this->registry->referenceFor($case->extracted->syntheticIdentity)?->matches($case->extracted)||$v->status!=='VERIFIED'||$v->outcome_code!=='SUCCESS'||$v->consumed_at!==null||$v->patient_profile_id!==null||$v->verified_at===null
            ||IdentityRules::epoch($v->verified_at)<IdentityRules::epoch($v->created_at)||IdentityRules::epoch($v->verified_at)>$t||!IdentityRules::validWindow($t,IdentityRules::epoch($v->created_at),900)
            ||$v->synthetic_identity!==$this->registry->authorization->subject($m['subject_ref'])['synthetic_identity'])throw new IdentityServiceException(409);
        return $v;
    }
    /** Readiness only; no consumption grant. */
    public function assertUsable(Request $r,string $context,string $consent,string $verification): array
    {
        $m=$this->contexts->marker($r,$context);if(!Str::isUuid($verification))throw new IdentityServiceException(422);
        $result=IdentityTransactions::run(function()use($r,$m,$consent,$verification){
            $v=$this->lockUsable($r,$m,$consent,$verification);
            return $v===null?null:$this->result($v->id,'VERIFIED','SUCCESS',$v->expires_at);
        });
        if($result===null)throw new IdentityServiceException(409);return $result;
    }
}
