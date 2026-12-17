<?php

declare(strict_types=1);

namespace App\Services\Appointment;

use App\Models\{Appointment, DoctorAvailabilitySlot, User, Visit};
use App\Services\Auth\ResourceScope;
use App\Services\Identity\IdentityRules;
use Illuminate\Support\Facades\DB;

final class Availability
{
    public function __construct(private SlotSchedule $schedule, private ResourceScope $scope) {}

    public function forVisit(Visit $visit, string $date): array
    {
        $clock = now();
        $now = $clock->timestamp;
        $today = IdentityRules::serviceDate($now);
        $occupied = DB::table('kiosk_sessions')->where('kiosk_id', $visit->kiosk_id)
            ->whereNull('closed_at')->where('opened_at', '<=', IdentityRules::stamp($now))->exists();
        $result = ['date' => $date, 'today' => $today, 'kiosk_occupied' => $occupied, 'slots' => []];
        $candidates = $this->schedule->candidates($date);

        if ($date < $today || !$candidates || !$visit->doctor_user_id
            || !DB::table('kiosks')->where('id', $visit->kiosk_id)->where('status', 'ACTIVE')->exists()
            || !DB::table('kiosk_service_days')->where('kiosk_id', $visit->kiosk_id)->where('service_date', $date)
                ->where('consultation_enabled', true)->whereNull('closure_reason')->exists()
            || !DB::table('doctor_profiles')->join('users', 'users.id', '=', 'doctor_profiles.user_id')
                ->where('doctor_profiles.user_id', $visit->doctor_user_id)->where('doctor_profiles.is_active', true)
                ->where('users.role', 'DOKTER')->exists()) {
            return $result;
        }

        $start = $candidates[0]['start_at'];
        $end = $candidates[count($candidates) - 1]['end_at'];
        $available = DoctorAvailabilitySlot::query()->where('doctor_user_id', $visit->doctor_user_id)
            ->where('is_available', true)->where('start_at', '>=', $start)->where('start_at', '<', $end)
            ->get()->keyBy(fn (DoctorAvailabilitySlot $slot) => $slot->start_at->timestamp);
        $busy = Appointment::query()->whereIn('status', ['BOOKED', 'IN_PROGRESS'])
            ->where('start_at', '<', $end)->where('end_at', '>', $start)
            ->where(fn ($q) => $q->where('doctor_user_id', $visit->doctor_user_id)
                ->orWhere('kiosk_id', $visit->kiosk_id)->orWhere('patient_profile_id', $visit->patient_profile_id))
            ->get(['start_at', 'end_at']);

        foreach ($candidates as $interval) {
            $from = IdentityRules::epoch($interval['start_at']);
            $until = IdentityRules::epoch($interval['end_at']);
            $slot = $available->get($from);
            if ($from >= (float) $clock->format('U.u') && $slot && $slot->end_at->timestamp === $until
                && !$busy->contains(fn (Appointment $row) => SlotSchedule::overlaps($from, $until, $row->start_at->timestamp, $row->end_at->timestamp))) {
                $result['slots'][] = ['slot_id' => $slot->id] + $interval;
            }
        }

        return $result;
    }

    public function forDoctor(User $doctor, string $date, bool $sessionLinks = false): array
    {
        $candidates = $this->schedule->candidates($date);
        $result = ['date' => $date, 'today' => IdentityRules::serviceDate(now()->timestamp), 'slots' => [], 'appointments' => []];
        if (!$candidates) {
            return $result;
        }
        $start = $candidates[0]['start_at'];
        $end = $candidates[count($candidates) - 1]['end_at'];
        $result['slots'] = DoctorAvailabilitySlot::query()->where('doctor_user_id', $doctor->id)
            ->where('start_at', '>=', $start)->where('start_at', '<', $end)->orderBy('start_at')->get()
            ->map(fn (DoctorAvailabilitySlot $slot) => [
                'start_at' => $slot->start_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM),
                'end_at' => $slot->end_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM),
                'is_available' => $slot->is_available,
            ])->all();
        $result['appointments'] = $this->scope->appointments($doctor)->where('service_date', $date)->orderBy('start_at')->get()
            ->map(fn (Appointment $appointment) => [
                'start_at' => $appointment->start_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM),
                'end_at' => $appointment->end_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM),
                'status' => $appointment->status->value,
            ] + ($sessionLinks ? ['appointment_id' => $appointment->id] : []))->all();
        return $result;
    }
}
