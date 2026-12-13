<?php
declare(strict_types=1);
namespace Database\Factories;
use App\Models\Appointment;
use Illuminate\Support\Str;

final class AppointmentFactory extends FixtureFactory
{
    protected $model = Appointment::class;
    public function definition(): array { return ['service_date'=>'2026-10-08','start_at'=>'2026-10-08T06:00:00+00:00','end_at'=>'2026-10-08T06:30:00+00:00','booked_at'=>'2026-10-08T02:00:00+00:00','status'=>'BOOKED']; }

}
