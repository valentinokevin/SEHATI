<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\User;
use App\Enums\Role;
use Illuminate\Support\Str;

class UserFactory extends FixtureFactory
{
    protected $model = User::class;
    public function definition(): array
    {
        return ['name'=>'Synthetic '.Str::random(8),'email'=>Str::uuid().'@example.test','password'=>Str::random(32),'role'=>Role::WARGA];
    }
    public function warga(): static { return $this->state(['role'=>Role::WARGA]); }
    public function kader(): static { return $this->state(['role'=>Role::KADER]); }
    public function dokter(): static { return $this->state(['role'=>Role::DOKTER]); }
}
