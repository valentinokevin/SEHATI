<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\DoctorProfile;
use Illuminate\Support\Str;

final class DoctorProfileFactory extends FixtureFactory
{
    protected $model = DoctorProfile::class;
    public function definition(): array { return ['professional_title'=>'Dokter Demo', 'facility_name'=>'Fasilitas Sintetis', 'is_active'=>true]; }

}
