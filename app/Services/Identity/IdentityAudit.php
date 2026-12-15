<?php

declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Closed metadata surface: no free-text input, raw identities, tokens or model serialization. */
final class IdentityAudit
{
    public static function write(int $actor, string $context, string $action, string $id, int $now, ?string $code=null, ?bool $decision=null): void
    {
        $allowed=match($action) {
            'CONTEXT_RESERVED'=>IdentityRules::MODES,
            'CONTEXT_CANCELLED'=>IdentityRules::CANCEL_REASONS,
            'CONSENT_DECIDED'=>['identity-demo-v1','guardian-demo-v1'],
            'CONSENT_REVOKED'=>IdentityRules::REVOKE_REASONS,
            'VERIFICATION_STARTED'=>[null],
            'VERIFICATION_FINALIZED'=>['SUCCESS','NOT_FOUND','MISMATCH','OCR_FAILED','TIMEOUT','UNAVAILABLE'],
            'VERIFICATION_EXPIRED'=>['TIMEOUT','EXPIRED'],
            default=>[],
        };
        if (!in_array($code,$allowed,true) || ($action==='CONSENT_DECIDED')!==($decision!==null) || !Str::isUuid($context) || !Str::isUuid($id)) throw new \LogicException('Invalid identity audit contract.');
        $metadata=['context_id'=>$context];
        if ($code!==null) $metadata['code']=$code;
        if ($decision!==null) $metadata['accepted']=$decision;
        DB::table('audit_logs')->insert(['actor_type'=>'HUMAN','actor_user_id'=>$actor,'actor_device_id'=>null,
            'action'=>$action,'resource_type'=>str_starts_with($action,'CONTEXT_')?'kiosk_session':(str_starts_with($action,'CONSENT_')?'consent':'identity_verification'),
            'resource_id'=>$id,'correlation_id'=>$context,'occurred_at'=>IdentityRules::stamp($now),'metadata'=>json_encode($metadata,JSON_THROW_ON_ERROR)]);
    }
}
