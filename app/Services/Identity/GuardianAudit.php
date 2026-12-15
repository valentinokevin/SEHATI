<?php
declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class GuardianAudit
{
    public static function write(int $actor,string $context,string $action,string $resource,string $id,?string $reason=null,?bool $accepted=null): void
    {
        $actions=['GUARDIAN_RESERVED'=>'kiosk_session','GUARDIAN_DECIDED'=>'kiosk_session','GUARDIAN_RECORDED'=>'consent',
            'GUARDIAN_VERIFIED'=>'identity_verification','GUARDIAN_GRANTED'=>'patient_profile','GUARDIAN_CONTEXT_WITHDRAWN'=>'kiosk_session',
            'GUARDIAN_CONTEXT_CANCELLED'=>'kiosk_session','GUARDIAN_REVOKED'=>'consent'];
        if (DB::transactionLevel()!==1||($actions[$action]??null)!==$resource||!Str::isUuid($context)||!Str::isUuid($id)
            || ($reason!==null&&!in_array($reason,['WITHDRAWN','RELATIONSHIP_INVALID',...IdentityRules::CANCEL_REASONS],true))
            || (($action==='GUARDIAN_DECIDED')!==($accepted!==null))) throw new \LogicException('Guardian audit contract.');
        $meta=['context_id'=>$context];if($reason!==null)$meta['reason']=$reason;if($accepted!==null)$meta['accepted']=$accepted;
        DB::table('audit_logs')->insert(['actor_type'=>'HUMAN','actor_user_id'=>$actor,'actor_device_id'=>null,'action'=>$action,
            'resource_type'=>$resource,'resource_id'=>$id,'correlation_id'=>$context,'occurred_at'=>IdentityRules::stamp(now()->timestamp),
            'metadata'=>json_encode($meta,JSON_THROW_ON_ERROR)]);
    }
    public static function exists(string $context,string $action,int $actor,string $id): bool
    {
        return DB::table('audit_logs')->where('correlation_id',$context)->where('resource_id',$id)->where('action',$action)
            ->where('actor_type','HUMAN')->where('actor_user_id',$actor)->exists();
    }
}
