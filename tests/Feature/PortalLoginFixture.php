<?php
declare(strict_types=1);
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Factories\PatientProfileFactory;
use Database\Seeders\SeedSafety;

/** Test-only explicit login fixture. Never used by application code. */
final class PortalLoginFixture
{
    public static function nik(User $user): string
    {
        if (!app()->environment('testing')) throw new \RuntimeException('Test environment required.');
        if ($user->role !== Role::WARGA || $user->id < 1 || $user->id > 999999999) {
            throw new \RuntimeException('Invalid test login account.');
        }
        $profile = $user->patientProfile()->first();
        if ($profile !== null) {
            if (!\App\Services\Auth\SyntheticNik::isEligible($profile->synthetic_identity ?? '', true)) {
                throw new \RuntimeException('Test graph requires explicit eligible identity.');
            }
            return $profile->synthetic_identity;
        }
        SeedSafety::testing();
        return PatientProfileFactory::new()->loginEligible($user, self::idFor($user))->create()->synthetic_identity;
    }
    public static function idFor(User $user): string
    {
        return '0000009'.str_pad((string)$user->id,9,'0',STR_PAD_LEFT);
    }
    public static function path(User $user): string { return $user->role === Role::WARGA ? '/warga/login' : '/login'; }
    public static function payload(User $user, string $password): array
    {
        return ($user->role === Role::WARGA ? ['nik'=>self::nik($user)] : ['email'=>$user->email]) + ['password'=>$password];
    }
}
