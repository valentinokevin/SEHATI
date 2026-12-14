<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\{PatientProfile,User};
use App\Enums\Role;
use Database\Seeders\{SeedSafety,SyntheticLoginIdentity};
use RuntimeException;
use Illuminate\Support\Str;

final class PatientProfileFactory extends FixtureFactory
{
    protected $model = PatientProfile::class;
    public function definition(): array { return ['name'=>'Synthetic '.Str::random(8), 'synthetic_identity'=>'FACTORY-'.Str::uuid(), 'birth_date'=>'1990-01-01', 'sex'=>'F']; }
    public function child(): static { return $this->state(['user_id'=>null,'birth_date'=>'2020-01-01']); }
    /** Explicit test-only login profile. Existing non-auth factories remain unchanged. */
    public function loginEligible(User $user, string $nik): static
    {
        if (!SyntheticLoginIdentity::isFactoryNik($nik)) throw new RuntimeException('Invalid synthetic login fixture identifier.');
        return $this->state(['user_id'=>$user->id,'synthetic_identity'=>$nik])->afterMaking(static function (PatientProfile $profile) use ($user,$nik): void {
            $db = SeedSafety::testing();
            $persisted = $user->exists && $user->getConnection() === $db ? User::query()->find($user->id) : null;
            if (!$persisted || $persisted->role !== Role::WARGA || $profile->user_id !== $persisted->id || $profile->synthetic_identity !== $nik) {
                throw new RuntimeException('Invalid synthetic login fixture account or identity.');
            }
        });
    }
}
