<?php

declare(strict_types=1);
namespace App\Http\Requests;

use App\Services\Identity\IdentityServiceException;
use App\Services\Identity\IdentityRules;

/** Flat JSON request contract; no form/query merges, type coercion or duplicate member names. */
final class IdentityApiInput
{
    public const MAX_BYTES = 16384;
    public static function parse(string $operation, string $contentType, #[\SensitiveParameter] string $raw, bool $hasQuery = false): array
    {
        if (strlen($raw) > self::MAX_BYTES) throw new IdentityServiceException(413);
        if (!preg_match('/^application\/json(?:\s*;\s*charset\s*=\s*(?:utf-8|"utf-8"))?$/iD', trim($contentType))) throw new IdentityServiceException(415);
        if ($hasQuery) throw new IdentityServiceException(422);
        try { $object = json_decode($raw, false, 8, JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw new IdentityServiceException(422); }
        if (!$object instanceof \stdClass) throw new IdentityServiceException(422);
        $fields = get_object_vars($object);
        // JSON decoding validates syntax. A bounded linear scan rejects duplicate members
        // (including equivalent escaped names) and nested arrays/objects without PCRE recursion.
        $inside = false; $escaped = false; $members = 0; $depth = 0;
        for ($i = 0, $length = strlen($raw); $i < $length; ++$i) {
            $ch = $raw[$i];
            if ($inside) {
                if ($escaped) { $escaped = false; continue; }
                if ($ch === "\\") { $escaped = true; continue; }
                if ($ch === '"') $inside = false;
                continue;
            }
            if ($ch === '"') { $inside = true; continue; }
            if ($ch === '{') { if (++$depth !== 1) throw new IdentityServiceException(422); }
            if ($ch === '}') --$depth;
            if ($ch === '[' || $ch === ']') throw new IdentityServiceException(422);
            if ($ch === ':') ++$members;
        }
        if ($members !== count($fields)) throw new IdentityServiceException(422);
        [$required, $optional] = match ($operation) {
            'reserve' => [['kiosk_id','mode','subject_ref'], ['participant_user_id']],
            'cancel' => [['reason'], []],
            'consent' => [['context_id','accepted','policy_version'], ['handoff_token','recorded_decision']],
            'revoke' => [['reason'], ['recorded_withdrawal']],
            'verify' => [['context_id','consent_id','fixture_id'], []],
            'guardian.reserve' => [['kiosk_id','subject_ref'], []],
            'guardian.consent' => [['context_id','handoff_token','accepted','policy_version'], []],
            'guardian.verify' => [['context_id','fixture_id','relationship_confirmed','recorded_decision'], []],
            'guardian.complete' => [['context_id','confirmed'], []],
            'guardian.withdraw','guardian.cancel','guardian.revoke' => [['reason'], []],
            'enrollment.start' => [[], []],
            'enrollment.authorize' => [['pairing_id','kiosk_id','subject_ref'], []],
            'enrollment.redeem' => [['pairing_id','pairing_code'], []],
            'enrollment.consent' => [['pairing_id','accepted','policy_version'], []],
            'enrollment.verify' => [['pairing_id','fixture_id'], []],
            'enrollment.complete' => [['pairing_id','password','password_confirmation'], []],
            'enrollment.cancel' => [['pairing_id'], []],
            'enrollment.reservation.cancel' => [['context_id'], []],
            default => throw new \LogicException('Unknown identity API operation.'),
        };
        if (array_diff($required, array_keys($fields)) || array_diff(array_keys($fields), array_merge($required,$optional))) throw new IdentityServiceException(422);
        foreach ($fields as $key => $v) {
            $valid = match ($key) {
                'kiosk_id','participant_user_id' => is_int($v) && $v > 0,
                'context_id','consent_id','pairing_id' => is_string($v) && preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', $v),
                'mode' => in_array($v, ['WARGA_SELF','KADER_RECORDED_SUBJECT'], true),
                'subject_ref','fixture_id' => is_string($v) && preg_match('/^[A-Z][A-Z0-9_]{0,99}$/D', $v),
                'accepted','recorded_decision','recorded_withdrawal','relationship_confirmed','confirmed' => is_bool($v),
                'policy_version' => $v === ($operation === 'guardian.consent' ? 'guardian-demo-v1' : 'identity-demo-v1'),
                'handoff_token' => is_string($v) && strlen($v) > 0 && strlen($v) <= 8192 && preg_match('/^[A-Za-z0-9+\/=]+$/D', $v),
                'pairing_code' => is_string($v) && preg_match('/^[0-9]{8}$/D', $v),
                'password','password_confirmation' => is_string($v) && \App\Services\Auth\PasswordInputPolicy::accepts($v),
                'reason' => in_array($v, match($operation) {'cancel','guardian.cancel'=>IdentityRules::CANCEL_REASONS,'guardian.revoke'=>['WITHDRAWN','RELATIONSHIP_INVALID'],default=>IdentityRules::REVOKE_REASONS}, true),
                default => false,
            };
            if (!$valid) throw new IdentityServiceException(422);
        }
        if ($operation === 'reserve' && (($fields['mode'] === 'KADER_RECORDED_SUBJECT') === array_key_exists('participant_user_id', $fields))) throw new IdentityServiceException(422);
        // UUIDs returned by the server are lowercase; normalize only enrollment identifiers.
        if (str_starts_with($operation,'enrollment.') || str_starts_with($operation,'guardian.')) foreach (['pairing_id','context_id'] as $key) if (isset($fields[$key])) $fields[$key]=strtolower($fields[$key]);
        return $fields;
    }
}
