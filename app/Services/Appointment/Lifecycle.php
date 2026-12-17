<?php

declare(strict_types=1);

namespace App\Services\Appointment;

use App\Enums\{AppointmentStatus, Role};
use App\Models\{Appointment, DoctorAvailabilitySlot, User, Visit};
use App\Services\Identity\IdentityRules as Clock;
use App\Services\Kiosk\Operations;
use App\Services\Screening\Usage;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Support\Str;

final class Lifecycle
{
    public function __construct(private Availability $availability) {}

    public function book(User $actor, Visit $locator, int $slotId): array
    {
        $this->lockKiosk($locator->kiosk_id);
        $visit = $this->lockResources($locator);
        abort_unless(Gate::forUser($actor)->allows('book', $visit), 403);
        abort_if($visit->status->value === 'CANCELLED', 409);
        $slot = DoctorAvailabilitySlot::query()->whereKey($slotId)->where('doctor_user_id', $visit->doctor_user_id)
            ->lockForUpdate()->first();
        abort_unless($slot, 409);
        $existing = Appointment::query()->where('visit_id', $visit->id)->where('availability_slot_id', $slotId)
            ->whereIn('status', ['BOOKED', 'IN_PROGRESS'])->first();
        if ($existing && $existing->booked_by_user_id === $actor->id && $existing->kiosk_id === $visit->kiosk_id) {
            return $this->view($existing);
        }
        $date = Clock::serviceDate($slot->start_at->timestamp);
        DB::table('kiosk_service_days')->where('kiosk_id', $visit->kiosk_id)->where('service_date', $date)->lockForUpdate()->first();
        $available = collect($this->availability->forVisit($visit, $date)['slots'])->firstWhere('slot_id', $slotId);
        abort_unless($available, 409);
        $id = (string) Str::uuid();
        DB::table('appointments')->insert([
            'id' => $id, 'visit_id' => $visit->id, 'patient_profile_id' => $visit->patient_profile_id,
            'kiosk_id' => $visit->kiosk_id, 'doctor_user_id' => $visit->doctor_user_id,
            'availability_slot_id' => $slotId, 'service_date' => $date, 'start_at' => $available['start_at'],
            'end_at' => $available['end_at'], 'booked_by_user_id' => $actor->id, 'booked_at' => now()->toIso8601String(),
        ]);
        $this->audit($actor, $id, 'APPOINTMENT_BOOKED');

        return $this->view(Appointment::query()->findOrFail($id));
    }

    public function view(Appointment $row): array
    {
        $open = DB::table('kiosk_sessions')->where('kiosk_id', $row->kiosk_id)->whereNull('closed_at')->first();
        return [
            'appointment_id' => $row->id, 'visit_id' => $row->visit_id, 'status' => $row->status->value,
            'start_at' => $row->start_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM),
            'end_at' => $row->end_at->setTimezone('Asia/Jakarta')->format(DATE_ATOM), 'simulated' => true,
            'patient_can_cancel' => $row->status === AppointmentStatus::BOOKED && now() <= $row->start_at->subMinutes(30),
            'can_mark_no_show' => $row->status === AppointmentStatus::BOOKED && now()->timestamp >= $row->start_at->timestamp + 600,
            'can_join' => $this->inSlot($row) && (
                ($row->status === AppointmentStatus::BOOKED && !$open && $this->ready($row) && !$this->activeConflict($row))
                || ($row->status === AppointmentStatus::IN_PROGRESS && $open?->appointment_id === $row->id && $this->ready($row))
            ),
        ];
    }

    public function transition(User $actor, Appointment $locator, array $command): array
    {
        $this->lockKiosk($locator->kiosk_id);
        $action = $command['action'];
        if ($action === 'RELEASE_SCREENING') {
            return $this->releaseScreening($actor, $locator);
        }
        $visit = $this->lockResources(Visit::query()->findOrFail($locator->visit_id));
        $row = Appointment::query()->whereKey($locator->id)->lockForUpdate()->firstOrFail();
        abort_unless($row->kiosk_id === $visit->kiosk_id && $row->patient_profile_id === $visit->patient_profile_id, 409);
        if ($actor->role === Role::KADER) {
            abort_unless(in_array($action, ['CANCEL', 'NO_SHOW'], true)
                && Gate::forUser($actor)->allows('operate', \App\Models\Kiosk::query()->findOrFail($row->kiosk_id)), 403);
            Operations::assigned($row->kiosk_id, $actor->id);
        } else {
            abort_unless(Gate::forUser($actor)->allows('session', $row), 403);
        }
        $stamp = now()->toIso8601String();
        $open = DB::table('kiosk_sessions')->where('kiosk_id', $row->kiosk_id)->whereNull('closed_at')->lockForUpdate()->first();

        if ($action === 'JOIN') {
            abort_unless($this->inSlot($row) && $this->ready($row), 409);
            if ($row->status === AppointmentStatus::IN_PROGRESS && $open?->appointment_id === $row->id) {
                return $this->view($row);
            }
            abort_unless($row->status === AppointmentStatus::BOOKED && !$open && !$this->activeConflict($row), 409);
            DB::table('kiosk_sessions')->insert([
                'id' => (string) Str::uuid(), 'kiosk_id' => $row->kiosk_id, 'opened_by_user_id' => $actor->id,
                'patient_profile_id' => $row->patient_profile_id, 'visit_id' => $row->visit_id, 'appointment_id' => $row->id,
                'kind' => 'CONSULTATION', 'opened_at' => $stamp,
            ]);
            $changes = ['status' => 'IN_PROGRESS', 'joined_at' => $stamp];
        } elseif ($action === 'COMPLETE') {
            abort_unless($actor->role === Role::DOKTER, 403);
            if ($row->status === AppointmentStatus::COMPLETED) return $this->view($row);
            abort_unless($row->status === AppointmentStatus::IN_PROGRESS && $open?->appointment_id === $row->id, 409);
            DB::table('consultation_records')->insert([
                'appointment_id' => $row->id, 'doctor_user_id' => $actor->id, 'revision' => 1,
                'notes' => $command['notes'] ?? null, 'recorded_at' => $stamp, 'simulated' => true,
            ]);
            DB::table('kiosk_sessions')->where('id', $open->id)->update(['closed_at' => $stamp,
                'closed_by_user_id' => $actor->id, 'close_reason' => 'COMPLETED', 'updated_at' => $stamp]);
            $changes = ['status' => 'COMPLETED', 'completed_at' => $stamp];
        } elseif ($action === 'NO_SHOW') {
            abort_unless($actor->role !== Role::WARGA, 403);
            if ($row->status === AppointmentStatus::NO_SHOW) return $this->view($row);
            abort_unless($row->status === AppointmentStatus::BOOKED && now()->timestamp >= $row->start_at->timestamp + 600, 409);
            $changes = ['status' => 'NO_SHOW', 'no_show_at' => $stamp];
        } else {
            if ($row->status === AppointmentStatus::CANCELLED && $row->cancelled_by_user_id === $actor->id) return $this->view($row);
            abort_unless($row->status === AppointmentStatus::BOOKED && ($actor->role !== Role::WARGA
                || now() <= $row->start_at->subMinutes(30)), 409);
            $changes = ['status' => 'CANCELLED', 'cancelled_at' => $stamp, 'cancelled_by_user_id' => $actor->id,
                'cancellation_reason' => $command['reason'] ?? 'PATIENT_CANCELLED'];
        }
        DB::table('appointments')->where('id', $row->id)->update($changes + ['updated_at' => $stamp]);
        $this->audit($actor, $row->id, 'APPOINTMENT_'.$changes['status']);

        return $this->view($row->refresh());
    }

    private function releaseScreening(User $actor, Appointment $locator): array
    {
        abort_unless($actor->role === Role::KADER
            && Gate::forUser($actor)->allows('operate', \App\Models\Kiosk::query()->findOrFail($locator->kiosk_id)), 403);
        // The kiosk lock stabilizes this lookup. Usage then locks the screening graph in its own order.
        $screening = DB::table('kiosk_sessions')->where('kiosk_id', $locator->kiosk_id)->whereNull('closed_at')
            ->where('kind', 'SCREENING')->where('visit_id', $locator->visit_id)
            ->where('patient_profile_id', $locator->patient_profile_id)->value('id');
        abort_unless($screening, 409);
        $graph = Usage::lock($actor->id, 'handover', $screening, $locator->visit_id);
        $row = Appointment::query()->whereKey($locator->id)->lockForUpdate()->firstOrFail();
        abort_unless($row->status === AppointmentStatus::BOOKED && $row->visit_id === $graph->visit->id
            && $row->patient_profile_id === $graph->patient->id && $row->kiosk_id === $graph->session->kiosk_id, 409);
        $graph->release($actor->id, 'CONSULTATION_HANDOVER');

        return $this->view($row);
    }

    private function activeConflict(Appointment $row): bool
    {
        // A consultation holds its resources until completion, including after its planned end.
        return Appointment::query()->whereKeyNot($row->id)->where('status', 'IN_PROGRESS')
            ->where(fn ($query) => $query->where('doctor_user_id', $row->doctor_user_id)
                ->orWhere('patient_profile_id', $row->patient_profile_id)->orWhere('kiosk_id', $row->kiosk_id))
            ->exists();
    }

    private function lockKiosk(int $id): void
    {
        abort_unless(DB::table('kiosks')->where('id', $id)->lockForUpdate()->first(), 409);
    }

    private function lockResources(Visit $locator): Visit
    {
        DB::table('users')->where('id', $locator->doctor_user_id)->lock('for no key update')->first();
        DB::table('patient_profiles')->where('id', $locator->patient_profile_id)->lock('for no key update')->first();
        $visit = Visit::query()->whereKey($locator->id)->lockForUpdate()->firstOrFail();
        abort_unless($visit->kiosk_id === $locator->kiosk_id && $visit->doctor_user_id === $locator->doctor_user_id
            && $visit->patient_profile_id === $locator->patient_profile_id, 409);

        return $visit;
    }

    private function inSlot(Appointment $row): bool
    {
        $now = now();
        return $now >= $row->start_at && $now < $row->end_at;
    }

    private function ready(Appointment $row): bool
    {
        return Visit::query()->whereKey($row->visit_id)->where('kiosk_id', $row->kiosk_id)
            ->where('patient_profile_id', $row->patient_profile_id)->where('doctor_user_id', $row->doctor_user_id)
            ->where('status', '<>', 'CANCELLED')->exists()
            && DB::table('doctor_profiles')->join('users', 'users.id', '=', 'doctor_profiles.user_id')
                ->where('doctor_profiles.user_id', $row->doctor_user_id)->where('doctor_profiles.is_active', true)
                ->where('users.role', 'DOKTER')->exists()
            && DB::table('kiosks')->where('id', $row->kiosk_id)->where('status', 'ACTIVE')->exists()
            && DB::table('kiosk_service_days')->where('kiosk_id', $row->kiosk_id)->where('service_date', $row->service_date->format('Y-m-d'))
                ->where('consultation_enabled', true)->whereNull('closure_reason')->exists()
            && DB::table('consents')->where('visit_id', $row->visit_id)->where('purpose', 'SCREENING')
                ->where('accepted', true)->whereNull('revoked_at')->exists()
            && DB::table('doctor_availability_slots')->where('id', $row->availability_slot_id)->where('is_available', true)->exists()
            && DB::table('kiosk_sessions')->where('visit_id', $row->visit_id)->where('kiosk_id', $row->kiosk_id)
                ->where('patient_profile_id', $row->patient_profile_id)->where('kind', 'SCREENING')->whereNotNull('closed_at')
                ->whereIn('close_reason', ['COMPLETED', 'HANDOVER'])->exists()
            && !DB::table('kiosk_sessions')->where('visit_id', $row->visit_id)->where('kind', 'SCREENING')->whereNull('closed_at')->exists();
    }

    private function audit(User $actor, string $id, string $action): void
    {
        DB::table('audit_logs')->insert(['actor_type' => 'HUMAN', 'actor_user_id' => $actor->id, 'action' => $action,
            'resource_type' => 'appointment', 'resource_id' => $id, 'correlation_id' => $id,
            'occurred_at' => now()->toIso8601String(), 'metadata' => '{"simulated":true}']);
    }
}
