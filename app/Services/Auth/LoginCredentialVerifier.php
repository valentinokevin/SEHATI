<?php
declare(strict_types=1);
namespace App\Services\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/** Verification only: no login, session, account creation, or password updates. */
final class LoginCredentialVerifier
{
    // Random, discarded input; bcrypt cost 12 matches the default Laravel configuration.
    // A match to this dummy hash can never authenticate a user.
    private const DUMMY_HASH = '$2y$12$pemOvkhtC/aKB7VLlpdn4ePC.8PC/SRd6.d6.CKTV46o9ltK.uibq';

    public function verifyWarga(#[\SensitiveParameter] string $nik, #[\SensitiveParameter] string $password): ?User
    {
        $user = null;
        if (SyntheticNik::isEligible($nik, app()->environment('testing'))) {
            try {
                $user = User::query()->where('role', Role::WARGA->value)
                    ->whereHas('patientProfile', fn ($query) => $query->where('synthetic_identity', $nik))
                    ->first();
            } catch (QueryException) {
                // Do not propagate SQL bindings containing identifiers into exception logs.
                throw new RuntimeException('Credential lookup unavailable.');
            }
        }
        return $this->verify($user, $password);
    }

    public function verifyStaff(#[\SensitiveParameter] string $email, #[\SensitiveParameter] string $password): ?User
    {
        try {
            $user = User::query()->where('email', $email)
                ->whereIn('role', [Role::KADER->value, Role::DOKTER->value])->first();
        } catch (QueryException) {
            throw new RuntimeException('Credential lookup unavailable.');
        }
        return $this->verify($user, $password);
    }

    private function verify(?User $user, #[\SensitiveParameter] string $password): ?User
    {
        // The existing bcrypt store cannot safely distinguish suffixes beyond 72 bytes.
        // Reject invalid byte lengths generically rather than silently truncate.
        $safe = $password !== '' && strlen($password) <= 72 && !str_contains($password, "\0");
        $candidate = $safe ? $password : 'synthetic-invalid-password';
        $hash = $safe && $user !== null ? $user->getAuthPassword() : self::DUMMY_HASH;
        $valid = Hash::check($candidate, $hash);
        return $safe && $valid && $user !== null ? $user : null;
    }
}
