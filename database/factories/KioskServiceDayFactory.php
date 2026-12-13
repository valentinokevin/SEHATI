<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\KioskServiceDay;
use Illuminate\Support\Str;

final class KioskServiceDayFactory extends FixtureFactory
{
    protected $model = KioskServiceDay::class;
    public function definition(): array { return ['service_date'=>'2026-10-08','screening_enabled'=>true,'consultation_enabled'=>true]; }

}
