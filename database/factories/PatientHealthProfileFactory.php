<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\PatientHealthProfile;
use Illuminate\Support\Str;

final class PatientHealthProfileFactory extends FixtureFactory
{
    protected $model = PatientHealthProfile::class;
    public function definition(): array { return ['version'=>1, 'recorded_at'=>'2026-10-08T01:00:00+00:00', 'conditions'=>null, 'routine_medications'=>null, 'allergies'=>null]; }

}
