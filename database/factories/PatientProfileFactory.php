<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\PatientProfile;
use Illuminate\Support\Str;

final class PatientProfileFactory extends FixtureFactory
{
    protected $model = PatientProfile::class;
    public function definition(): array { return ['name'=>'Synthetic '.Str::random(8), 'synthetic_identity'=>'FACTORY-'.Str::uuid(), 'birth_date'=>'1990-01-01', 'sex'=>'F']; }
    public function child(): static { return $this->state(['user_id'=>null,'birth_date'=>'2020-01-01']); }
}
