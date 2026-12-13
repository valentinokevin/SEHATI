<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\PatientGuardian;
use Illuminate\Support\Str;

final class PatientGuardianFactory extends FixtureFactory
{
    protected $model = PatientGuardian::class;
    public function definition(): array { return ['relationship'=>'Parent', 'verified_at'=>'2026-10-08T01:00:00+00:00']; }

}
