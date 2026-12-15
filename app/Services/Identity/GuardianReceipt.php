<?php
declare(strict_types=1);
namespace App\Services\Identity;

use Illuminate\Support\Facades\{Crypt,DB};
use Illuminate\Support\Str;

/** Encrypted receipt, transaction-only; cache expiration is not authority. */
final class GuardianReceipt
{
    public const PREFIX='sehati:guardian:receipt:v1:';
    private static function key(string $id): string
    {
        if (!Str::isUuid($id) || DB::transactionLevel()!==1) throw new IdentityServiceException(503);
        return self::PREFIX.$id;
    }
    public static function lock(string $id): ?array
    {
        $row=DB::table('cache')->where('key',self::key($id))->lockForUpdate()->first();
        if (!$row) return null;
        try {
            $m=json_decode(Crypt::decryptString($row->value),true,16,JSON_THROW_ON_ERROR);
            if (!is_array($m)||($m['version']??null)!==1||($m['context_id']??null)!==$id
                || !is_int($m['deadline']??null)||(int)$row->expiration!==$m['deadline']
                || !is_int($m['issued_at']??null)||!is_int($m['issuer_user_id']??null)||!is_int($m['guardian_user_id']??null)
                || !is_int($m['kiosk_id']??null)||($m['guardian_subject_ref']??null)!=='P01'||($m['child_subject_ref']??null)!=='C01'
                || ($m['relationship']??null)!=='MOTHER'||!in_array($m['state']??null,['RESERVED','CONSENT_ACCEPTED','VERIFIED'],true)) throw new \RuntimeException();
            return $m;
        } catch (\Throwable) { throw new IdentityServiceException(503); }
    }
    public static function save(array $m,bool $create=false): void
    {
        $key=self::key($m['context_id']);
        $data=['value'=>Crypt::encryptString(json_encode($m,JSON_THROW_ON_ERROR)),'expiration'=>$m['deadline']];
        if ($create) DB::table('cache')->insert(['key'=>$key]+$data);
        elseif(DB::table('cache')->where('key',$key)->update($data)!==1) throw new IdentityServiceException(409);
    }
    public static function erase(string $id): void { DB::table('cache')->where('key',self::key($id))->delete(); }
    public static function handoff(array $m): string
    {
        return Crypt::encryptString(json_encode(['purpose'=>'sehati.guardian.handoff.v1','context_id'=>$m['context_id'],
            'guardian_user_id'=>$m['guardian_user_id'],'issued_at'=>$m['issued_at']],JSON_THROW_ON_ERROR));
    }
    public static function checkHandoff(string $token,array $m): void
    {
        try {$data=json_decode(Crypt::decryptString($token),true,8,JSON_THROW_ON_ERROR);}
        catch (\Throwable) {throw new IdentityServiceException(403);}
        if ($data!==['purpose'=>'sehati.guardian.handoff.v1','context_id'=>$m['context_id'],'guardian_user_id'=>$m['guardian_user_id'],'issued_at'=>$m['issued_at']]) throw new IdentityServiceException(403);
    }
}
