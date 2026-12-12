<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\DoctorAvailabilitySlot;
use Illuminate\Support\Str;

final class DoctorAvailabilitySlotFactory extends FixtureFactory
{
    protected $model = DoctorAvailabilitySlot::class;
    public function definition(): array { return ['start_at'=>'2026-10-08T06:00:00+00:00','end_at'=>'2026-10-08T06:30:00+00:00','is_available'=>true]; }

}
