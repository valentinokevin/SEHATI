<?php

declare(strict_types=1);
namespace App\Services\Identity;

use DateTimeImmutable;
use DateTimeZone;

final class IdentityRules
{
    public const HANDOFF_SECONDS = 300;
    public const VERIFICATION_SECONDS = 900;
    public const MODES = ['WARGA_SELF','KADER_RECORDED_SUBJECT','GUARDIAN'];
    public const CANCEL_REASONS = ['LOST_HANDOFF','DECLINED','ABANDONED','SESSION_LOST'];
    public const REVOKE_REASONS = ['WITHDRAWN'];
    public static function stamp(int $epoch): string { return gmdate('Y-m-d\TH:i:s\Z', $epoch); }
    public static function epoch(string $stamp): int { return (new DateTimeImmutable($stamp))->getTimestamp(); }
    public static function validWindow(int $now, int $issued, int $seconds): bool { return $now >= $issued && $now < $issued+$seconds; }
    public static function screeningHours(int $epoch): bool
    {
        $wib=(new DateTimeImmutable('@'.$epoch))->setTimezone(new DateTimeZone('Asia/Jakarta'));
        return (int)$wib->format('N') <= 5 && $wib->format('H:i:s') >= '08:00:00' && $wib->format('H:i:s') < '12:00:00';
    }
    public static function serviceDate(int $epoch): string { return (new DateTimeImmutable('@'.$epoch))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format('Y-m-d'); }
    public static function purpose(string $mode): string { return $mode==='GUARDIAN'?'GUARDIAN':'IDENTITY'; }
    public static function policy(string $mode): string { return $mode==='GUARDIAN'?'guardian-demo-v1':'identity-demo-v1'; }
    public static function capacity(string $mode): string { return match($mode) {'WARGA_SELF'=>'SELF','KADER_RECORDED_SUBJECT'=>'RECORDED_SUBJECT','GUARDIAN'=>'GUARDIAN'}; }
    /** Expire only unused VERIFIED; PENDING timeout is FAILED, not EXPIRED. */
    public static function elapsedState(string $status, bool $consumed, int $now, int $expiry): ?array
    {
        if ($consumed || $now < $expiry) return null;
        return match($status) {'PENDING'=>['status'=>'FAILED','outcome_code'=>'TIMEOUT'], 'VERIFIED'=>['status'=>'EXPIRED'], default=>null};
    }
}
