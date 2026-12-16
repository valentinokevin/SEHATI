<?php

declare(strict_types=1);
namespace App\Services\Identity;

use App\Integrations\Identity\{FixtureRegistry,IdentityData};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Accountless A01 Kader registration only. SELF enrollment is a separate restricted flow. */
final class NewPatientRegistrationService
{
    public function __construct(private readonly FixtureRegistry $registry,private readonly PreVisitContextService $contexts,private readonly IdentityVerificationService $verification) {}

    /** Only known patient identity/account uniqueness conflicts. No SQL or bindings in the response. */
    public static function isDuplicate(\PDOException $e): bool
    {
        return ($e->errorInfo[0]??null)==='23505'
            && preg_match('/unique constraint "(?:patient_profiles_user_id_unique|patient_profiles_synthetic_identity_unique)"/',(string)($e->errorInfo[2]??''))===1;
    }

    /** Explicit confirmation is required; optional official fields are comparison-only. */
    public function register(Request $r,string $context,string $consent,string $verification,array $profile): array
    {
        IdentityTransactions::outside();
        $m=$this->contexts->marker($r,$context);
        if($m['mode']!=='KADER_RECORDED_SUBJECT'||$m['subject_ref']!=='A01'||$m['participant_id']!==null)throw new IdentityServiceException(403);
        if(($profile['confirmed']??null)!==true||array_diff(array_keys($profile),['confirmed','name','birth_date','sex']))throw new IdentityServiceException(422);
        $result=IdentityTransactions::run(function()use($r,$m,$context,$consent,$verification,$profile){
            $this->contexts->actor($r);
            $v=$this->verification->lockUsable($r,$m,$consent,$verification);
            if($v===null)return null;
            $identity=$this->registry->referenceFor($v->synthetic_identity);
            if(!$identity)throw new IdentityServiceException(409);
            $canonical=['synthetic_identity'=>$identity->syntheticIdentity,'name'=>$identity->name,'birth_date'=>$identity->birthDate,'sex'=>$identity->sex];
            // Optional fields must exactly match the normalized canonical data; never copied to storage.
            $provided=$canonical;
            foreach(['name','birth_date','sex'] as $key)if(array_key_exists($key,$profile))$provided[$key]=$profile[$key];
            try{$actual=IdentityData::fromArray($provided);}catch(\InvalidArgumentException){throw new IdentityServiceException(422);}
            if(!$identity->matches($actual))throw new IdentityServiceException(422);
            $actor=$this->contexts->actor($r);$owner=null;
            if((int)$actor->id!==$m['bound_actor'])throw new IdentityServiceException(403);
            $rows=DB::table('patient_profiles')->where('synthetic_identity',$identity->syntheticIdentity)->orderBy('id')->lockForUpdate()->get();
            $matched=$rows->first(fn($p)=>$p->synthetic_identity===$identity->syntheticIdentity);
            if($matched!==null&&$matched->user_id!==null)throw new IdentityServiceException(403);
            if($rows->isNotEmpty())throw new IdentityServiceException(409);
            // Users were locked by lockUsable; recheck after possible patient-row wait.
            $this->contexts->actor($r);$t=now()->timestamp;
            if($t>=IdentityRules::epoch($v->expires_at)){$this->verification->lockUsable($r,$m,$consent,$verification);return null;}
            if($t<IdentityRules::epoch($v->verified_at)||(int)$this->contexts->actor($r)->id!==$m['bound_actor'])throw new IdentityServiceException(403);
            $id=(string)Str::uuid();$stamp=IdentityRules::stamp($t);
            try{
                DB::table('patient_profiles')->insert(['id'=>$id,'user_id'=>$owner,'name'=>$identity->name,'birth_date'=>$identity->birthDate,'sex'=>$identity->sex,'synthetic_identity'=>$identity->syntheticIdentity,'created_at'=>$stamp,'updated_at'=>$stamp]);
            }catch(\PDOException $e){
                // The transaction is rolled back by IdentityTransactions; do not query after a failed insert.
                if(self::isDuplicate($e))throw new IdentityServiceException(409);
                throw $e;
            }
            // The unique index may have waited. Recheck absolute expiry immediately after insert.
            $this->contexts->actor($r);$t=now()->timestamp;
            if($t>=IdentityRules::epoch($v->expires_at)||$t<IdentityRules::epoch($v->verified_at)||(int)$this->contexts->actor($r)->id!==$m['bound_actor'])throw new IdentityServiceException(409);
            $stamp=IdentityRules::stamp($t);
            \App\Services\Kiosk\Operations::exclusive($id,$context);
            $s=DB::table('kiosk_sessions')->where('id',$context)->whereNull('patient_profile_id')->whereNull('visit_id')->whereNull('appointment_id')->whereNull('closed_at')->update(['patient_profile_id'=>$id,'updated_at'=>$stamp]);
            $c=DB::table('consents')->where('id',$consent)->where('kiosk_session_id',$context)->whereNull('patient_profile_id')->whereNull('visit_id')->whereNull('revoked_at')->where('accepted',true)->update(['patient_profile_id'=>$id,'updated_at'=>$stamp]);
            $a=DB::table('identity_verifications')->where('id',$verification)->where('kiosk_session_id',$context)->where('consent_id',$consent)->where('actor_user_id',$m['bound_actor'])->where('synthetic_identity',$identity->syntheticIdentity)->whereNull('patient_profile_id')->whereNull('consumed_at')->where('status','VERIFIED')->where('outcome_code','SUCCESS')->update(['patient_profile_id'=>$id,'consumed_at'=>$stamp,'updated_at'=>$stamp]);
            if($s!==1||$c!==1||$a!==1)throw new IdentityServiceException(409);
            DB::table('audit_logs')->insert(['actor_type'=>'HUMAN','actor_user_id'=>$m['bound_actor'],'actor_device_id'=>null,'action'=>'PATIENT_REGISTERED','resource_type'=>'patient_profile','resource_id'=>$id,'correlation_id'=>$context,'occurred_at'=>$stamp,'metadata'=>json_encode(['context_id'=>$context,'verification_id'=>$verification],JSON_THROW_ON_ERROR)]);
            return ['patient_id'=>$id,'next_action'=>'WAIT_PATIENT_PROFILE_MODULE','simulated'=>true];
        });
        if($result===null)throw new IdentityServiceException(409);
        return $result;
    }
}
