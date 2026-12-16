<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Integrations\Identity\{FixtureRegistry,IdentityData};
use App\Services\Auth\ResourceScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Internal adult-only service. No routes, patient creation, identity edits or Visit writes. */
final class ExistingPatientService
{
    public function __construct(private readonly FixtureRegistry $registry,private readonly PreVisitContextService $contexts,private readonly IdentityVerificationService $verification) {}

    /** Resolve only after actor/context/consent/verification locks; lock candidate profiles in UUID order. */
    private function patient(Request $r,array $m,object $v): ?object
    {
        $actor=$this->contexts->actor($r);$self=$m['mode']==='WARGA_SELF';
        $identity=$v->synthetic_identity;
        $rows=DB::table('patient_profiles')->where(function($q)use($identity,$self,$actor){
            $q->where('synthetic_identity',$identity);
            if($self)$q->orWhere('user_id',$actor->id);
        })->orderBy('id')->lockForUpdate()->get();
        $matched=$rows->first(fn($p)=>$p->synthetic_identity===$identity);
        if($matched!==null){
            // SELF requires exact ownership, not merely a guardian grant. Kader cannot claim a linked patient.
            if($self){
                if($matched->user_id===null||(int)$matched->user_id!==(int)$actor->id||!(new ResourceScope())->patients($actor)->whereKey($matched->id)->exists())throw new IdentityServiceException(403);
            }elseif($matched->user_id!==null)throw new IdentityServiceException(403);
            if($rows->count()!==1)throw new IdentityServiceException(409);
            $canonical=$this->registry->referenceFor($identity);
            try{$actual=IdentityData::fromArray(['synthetic_identity'=>$matched->synthetic_identity,'name'=>$matched->name,'birth_date'=>$matched->birth_date,'sex'=>$matched->sex]);}
            catch(\InvalidArgumentException){throw new IdentityServiceException(409);}
            if(!$canonical||!$canonical->matches($actual))throw new IdentityServiceException(409);
        }elseif($rows->isNotEmpty())throw new IdentityServiceException(409); // own profile conflicts; never overwrite
        // Missing SELF profile is never a registration path. R2 also rejects it at lockBound.
        if($self && $matched===null)throw new IdentityServiceException(403);
        return $matched;
    }
    private function operate(Request $r,string $context,string $consent,string $verification,?string $expectedPatient,bool $confirm): array
    {
        IdentityTransactions::outside();
        $m=$this->contexts->marker($r,$context);
        if(!in_array($m['mode'],['WARGA_SELF','KADER_RECORDED_SUBJECT'],true))throw new IdentityServiceException(403);
        if($confirm&&($expectedPatient===null||!Str::isUuid($expectedPatient)))throw new IdentityServiceException(422);
        $result=IdentityTransactions::run(function()use($r,$m,$context,$consent,$verification,$expectedPatient,$confirm){
            DB::statement("SET LOCAL lock_timeout = '3s'");
            $this->contexts->actor($r);
            $v=$this->verification->lockUsable($r,$m,$consent,$verification);
            if($v===null)return null;
            $patient=$this->patient($r,$m,$v);
            // A patient lock may have waited. Recheck deadline and session before projection or mutation.
            $this->contexts->actor($r);
            $t=now()->timestamp;
            if($t>=IdentityRules::epoch($v->expires_at)){
                $this->verification->lockUsable($r,$m,$consent,$verification);return null;
            }
            if($t<IdentityRules::epoch($v->verified_at)||(int)$this->contexts->actor($r)->id!==$m['bound_actor'])throw new IdentityServiceException(403);
            if(!$confirm){
                return ['verification_id'=>$verification,'masked_profile'=>$patient===null?null:ExistingPatientProjection::mask($patient->id,$patient->name,$patient->birth_date,$patient->sex),
                    'next_action'=>$patient===null?'REGISTER_PATIENT':'CONFIRM_EXISTING_PATIENT','simulated'=>true];
            }
            if($patient===null)throw new IdentityServiceException(409);
            if($patient->id!==$expectedPatient)throw new IdentityServiceException(403);
            $stamp=IdentityRules::stamp($t);
            // All three rows locked and checked by lockUsable. Conditional updates also fail closed.
            \App\Services\Kiosk\Operations::exclusive($patient->id,$context);
            $s=DB::table('kiosk_sessions')->where('id',$context)->whereNull('patient_profile_id')->whereNull('visit_id')->whereNull('appointment_id')->whereNull('closed_at')->update(['patient_profile_id'=>$patient->id,'updated_at'=>$stamp]);
            $c=DB::table('consents')->where('id',$consent)->where('kiosk_session_id',$context)->whereNull('patient_profile_id')->whereNull('visit_id')->whereNull('revoked_at')->where('accepted',true)->update(['patient_profile_id'=>$patient->id,'updated_at'=>$stamp]);
            $a=DB::table('identity_verifications')->where('id',$verification)->where('kiosk_session_id',$context)->where('consent_id',$consent)->where('actor_user_id',$m['bound_actor'])->where('synthetic_identity',$patient->synthetic_identity)->whereNull('patient_profile_id')->whereNull('consumed_at')->where('status','VERIFIED')->where('outcome_code','SUCCESS')->update(['patient_profile_id'=>$patient->id,'consumed_at'=>$stamp,'updated_at'=>$stamp]);
            if($s!==1||$c!==1||$a!==1)throw new IdentityServiceException(409);
            DB::table('audit_logs')->insert(['actor_type'=>'HUMAN','actor_user_id'=>$m['bound_actor'],'actor_device_id'=>null,'action'=>'PATIENT_CONFIRMED','resource_type'=>'patient_profile','resource_id'=>$patient->id,'correlation_id'=>$context,'occurred_at'=>$stamp,'metadata'=>json_encode(['context_id'=>$context,'verification_id'=>$verification],JSON_THROW_ON_ERROR)]);
            $this->contexts->actor($r);
            if(now()->timestamp>=IdentityRules::epoch($v->expires_at))throw new IdentityServiceException(409);
            return ['patient_id'=>$patient->id,'next_action'=>'WAIT_PATIENT_PROFILE_MODULE','simulated'=>true];
        });
        if($result===null)throw new IdentityServiceException(409);
        return $result;
    }
    public function resolve(Request $r,string $context,string $consent,string $verification): array
    {return $this->operate($r,$context,$consent,$verification,null,false);}
    /** Internal explicit decision; future HTTP contract must validate strict boolean/expected profile. */
    public function confirm(Request $r,string $context,string $consent,string $verification,string $expectedPatient,bool $confirmed): array
    {
        if(!$confirmed)throw new IdentityServiceException(422);
        return $this->operate($r,$context,$consent,$verification,$expectedPatient,true);
    }
}
