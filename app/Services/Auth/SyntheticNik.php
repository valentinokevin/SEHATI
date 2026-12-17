<?php
declare(strict_types=1);
namespace App\Services\Auth;

/** Academic-only reserved login identifiers; no population identifier validation. */
final class SyntheticNik
{
    public const SCENARIOS = [
        'P01'=>'0000000000000001',
        'P02'=>'0000000000000002',
        'P03'=>'0000000000000003',
    ];

    public static function isClinicalFixture(?string $identity): bool
    {
        return $identity !== null && (self::isEligible($identity, app()->environment('testing'))
            || in_array($identity, ['0000000000000101', '0000000000000201'], true));
    }

    public static function isFactoryNik(string $nik): bool
    {
        return preg_match('/\A0000009[0-9]{9}\z/', $nik) === 1;
    }

    public static function isEligible(string $nik, bool $testing): bool
    {
        return in_array($nik, self::SCENARIOS, true)
            || ($testing && self::isFactoryNik($nik));
    }
}
