<?php

declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Contracts\Encryption\DecryptException;

/** Authenticated encryption is not authentication. DB checks and first consent consume the handoff. */
final class IdentityHandoff
{
    public static function issue(array $marker): string
    {
        return Crypt::encryptString(json_encode(['purpose'=>'sehati.identity.handoff.v1']+$marker, JSON_THROW_ON_ERROR));
    }
    public static function open(string $token, int $actor, string $context, int $now): array
    {
        if ($token==='' || strlen($token)>8192) throw new IdentityServiceException(403);
        try { $m=json_decode(Crypt::decryptString($token),true,16,JSON_THROW_ON_ERROR); }
        catch (DecryptException|\JsonException) { throw new IdentityServiceException(403); }
        if (!is_array($m) || ($m['purpose']??null)!=='sehati.identity.handoff.v1'
            || ($m['context_id']??null)!==$context || ($m['participant_id']??null)!==$actor
            || !is_int($m['issuer_id']??null) || $m['issuer_id']<=0
            || !is_int($m['issued_at']??null) || !in_array($m['mode']??null,['WARGA_SELF'],true)
            || !is_string($m['subject_ref']??null) || !Str::isUuid($context)) throw new IdentityServiceException(403);
        if (!IdentityRules::validWindow($now,$m['issued_at'],IdentityRules::HANDOFF_SECONDS)) throw new IdentityServiceException(409);
        unset($m['purpose']);
        return $m;
    }
}
