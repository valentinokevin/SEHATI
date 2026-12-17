<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Appointment\SlotSchedule;
use App\Models\User;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\{ScreeningContention, ScreeningScenario};

final class ConsultationAvailabilityTest extends ScreeningScenario
{
    use ScreeningContention;

    private const DAY = '2026-12-15';

    private int $otherDoctor;
    private int $otherKiosk;

    protected function fixtures(): void
    {
        DoctorProfileFactory::new()->create(['user_id' => $this->doctor->id]);
        $doctor = User::factory()->create(['role' => 'DOKTER', 'email' => 'other-doctor@example.test', 'password' => $this->password]);
        $this->otherDoctor = $doctor->id;
        $this->users[] = $doctor->id;
        DoctorProfileFactory::new()->create(['user_id' => $doctor->id]);
        $this->otherKiosk = $this->makeKiosk();
    }

    private function calendar(): void
    {
        $this->accept();
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
        DB::table('kiosk_service_days')->insert(['kiosk_id' => $this->kiosk, 'service_date' => self::DAY,
            'screening_enabled' => false, 'consultation_enabled' => true]);
        DB::table('doctor_availability_slots')->insert(array_map(fn ($slot) => $slot +
            ['doctor_user_id' => $this->doctor->id, 'is_available' => true], (new SlotSchedule)->candidates(self::DAY)));
    }

    private function slots(string $date = self::DAY): string
    {
        return self::BASE.'slots?'.http_build_query(['visit_id' => $this->visit, 'date' => $date]);
    }

    public function test_slots_use_wib_exact_starts_and_fail_closed_on_calendar_and_assignment(): void
    {
        $this->calendar();
        $uri = $this->slots();
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(6, 'data.slots')
            ->assertJsonPath('data.kiosk_occupied', true)
            ->assertJsonPath('data.slots.0.start_at', self::DAY.'T13:00:00+07:00')
            ->assertJsonPath('data.slots.5.end_at', self::DAY.'T16:00:00+07:00');
        foreach (['2026-12-13', '2026-12-14', '2026-12-19'] as $date) {
            $this->send($this->w, $this->slots($date))->assertOk()->assertJsonCount(0, 'data.slots');
        }
        $day = DB::table('kiosk_service_days')->where('service_date', self::DAY);
        foreach ([['closure_reason' => 'PRIVATE_HOLIDAY'], ['closure_reason' => null, 'consultation_enabled' => false]] as $change) {
            $day->update($change);
            $this->send($this->w, $uri)->assertOk()->assertJsonCount(0, 'data.slots')->assertDontSee('PRIVATE_HOLIDAY');
        }
        $day->update(['consultation_enabled' => true]);
        $this->send($this->w, $this->endpoint('assistance'),
            ['request_id' => (string) Str::uuid(), 'reason' => 'REQUEST_KADER'])
            ->assertOk()->assertJsonPath('data.status', 'REQUESTED');
        $doctor = DB::table('doctor_profiles')->where('user_id', $this->doctor->id);
        $doctor->update(['is_active' => false]);
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(0, 'data.slots');
        $doctor->update(['is_active' => true]);
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => null]);
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(0, 'data.slots');
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);

        $this->travelTo(Carbon::parse('2026-12-14T17:00:00Z'));
        $fresh = $this->login($this->guardian);
        $this->send($fresh, $uri)->assertOk()->assertJsonPath('data.today', self::DAY)->assertJsonCount(6, 'data.slots');
        $this->travelTo(Carbon::parse('2026-12-15T06:00:00Z'));
        $fresh = $this->login($this->guardian);
        $this->send($fresh, $uri)->assertOk()->assertJsonCount(6, 'data.slots');
        $this->travel(1)->seconds();
        $this->send($fresh, $uri)->assertOk()->assertJsonCount(5, 'data.slots')
            ->assertJsonPath('data.slots.0.start_at', self::DAY.'T13:30:00+07:00');
        $this->travelTo(Carbon::parse('2026-12-15T09:00:00Z'));
        $this->send($this->login($this->guardian), $uri)->assertOk()->assertJsonCount(0, 'data.slots');
    }

    public function test_authorized_slots_and_doctor_projection_reflect_bookings_without_writes(): void
    {
        $this->calendar();
        $uri = $this->slots();
        $this->send($this->k, $uri)->assertOk()->assertJsonCount(6, 'data.slots');
        $this->send($this->login($this->other), $uri)->assertForbidden();
        $this->send($this->w, $uri.'&kiosk_id='.$this->kiosk)->assertUnprocessable();
        $this->send($this->w, $this->slots('2026-02-30'))->assertUnprocessable();
        $this->send($this->w, self::BASE.'slots?date='.self::DAY)->assertUnprocessable();

        $slot = DB::table('doctor_availability_slots')->orderBy('start_at')->first();
        $id = (string) Str::uuid();
        DB::table('appointments')->insert(['id' => $id, 'visit_id' => $this->visit, 'patient_profile_id' => $this->profiles[0],
            'kiosk_id' => $this->kiosk, 'doctor_user_id' => $this->doctor->id, 'availability_slot_id' => $slot->id,
            'service_date' => self::DAY, 'booked_by_user_id' => $this->guardian->id, 'start_at' => $slot->start_at,
            'end_at' => $slot->end_at, 'booked_at' => now()->toIso8601String()]);
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(5, 'data.slots')->assertDontSee($id)
            ->assertJsonPath('data.slots.0.start_at', self::DAY.'T13:30:00+07:00');
        $this->send($this->login($this->doctor), self::BASE.'doctor/appointments?date='.self::DAY)
            ->assertOk()->assertJsonCount(6, 'data.slots')->assertJsonCount(1, 'data.appointments')
            ->assertJsonPath('data.appointments.0.status', 'BOOKED')->assertDontSee($id)->assertDontSee($this->profiles[0]);
        DB::table('appointments')->where('id', $id)->update(['status' => 'CANCELLED', 'cancelled_at' => now(),
            'cancelled_by_user_id' => $this->guardian->id, 'cancellation_reason' => 'PRIVATE_REASON']);
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(6, 'data.slots')->assertDontSee('PRIVATE_REASON');
        DB::table('doctor_availability_slots')->where('id', $slot->id)->update(['is_available' => false]);
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(5, 'data.slots');
        DB::table('kiosk_sessions')->where('id', $this->id)->update([
            'closed_at' => now()->toIso8601String(), 'closed_by_user_id' => $this->kader->id, 'close_reason' => 'COMPLETED']);
        $this->send($this->k, $uri)->assertForbidden();
        $this->send($this->w, $uri)->assertOk()->assertJsonCount(5, 'data.slots');
        DB::table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false]);
        $this->send($this->k, $uri)->assertForbidden();
        self::assertSame(1, DB::table('appointments')->count());
        self::assertSame(0, DB::table('consultation_records')->count());
    }
    public function test_each_booked_resource_independently_excludes_the_overlapping_slot(): void
    {
        $this->accept();
        // The peer-backed test database already holds these synthetic actor/kiosk fixtures.
        $otherDoctor = $this->otherDoctor;
        $otherKiosk = $this->otherKiosk;
        foreach ([$this->kiosk, $otherKiosk] as $kiosk) {
            DB::table('kiosk_service_days')->insert(['kiosk_id' => $kiosk, 'service_date' => self::DAY, 'consultation_enabled' => true]);
        }
        $intervals = (new SlotSchedule)->candidates(self::DAY);
        foreach ([$this->doctor->id, $otherDoctor] as $doctor) {
            DB::table('doctor_availability_slots')->insert(array_map(fn ($slot) => $slot +
                ['doctor_user_id' => $doctor, 'is_available' => true], $intervals));
        }
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
        $booked = DB::table('doctor_availability_slots')->where('doctor_user_id', $this->doctor->id)->orderBy('start_at')->first();
        DB::table('appointments')->insert($intervals[0] + ['id' => (string) Str::uuid(), 'visit_id' => $this->visit,
            'patient_profile_id' => $this->profiles[0], 'kiosk_id' => $this->kiosk, 'doctor_user_id' => $this->doctor->id,
            'availability_slot_id' => $booked->id, 'service_date' => self::DAY, 'booked_by_user_id' => $this->guardian->id,
            'booked_at' => now()->toIso8601String()]);

        $otherBrowser = $this->login($this->other);
        foreach ([
            [$this->profiles[1], $otherKiosk, $this->doctor->id, $otherBrowser],
            [$this->profiles[1], $this->kiosk, $otherDoctor, $otherBrowser],
            [$this->profiles[0], $otherKiosk, $otherDoctor, $this->w],
            [$this->profiles[1], $otherKiosk, $otherDoctor, $otherBrowser],
        ] as $index => [$patient, $kiosk, $doctor, $owner]) {
            $id = (string) Str::uuid();
            DB::table('visits')->insert(['id' => $id, 'patient_profile_id' => $patient, 'kiosk_id' => $kiosk,
                'doctor_user_id' => $doctor, 'status' => 'PENDING']);
            $this->send($owner, self::BASE.'slots?'.http_build_query(['visit_id' => $id, 'date' => self::DAY]))
                ->assertOk()->assertJsonCount($index === 3 ? 6 : 5, 'data.slots')
                ->assertJsonPath('data.slots.0.start_at', self::DAY.($index === 3 ? 'T13:00:00+07:00' : 'T13:30:00+07:00'));
        }
    }
    public function test_booking_replay_cancellation_release_and_no_show(): void
    {
        $this->calendar();
        $slot = DB::table('doctor_availability_slots')->where('doctor_user_id', $this->doctor->id)->orderBy('start_at')->value('id');
        $body = ['visit_id' => $this->visit, 'slot_id' => $slot];
        $path = self::BASE.'appointments';
        $this->send($this->login($this->other), $path, $body)->assertForbidden();
        $reservation = $this->send($this->w, $path, $body)->assertOk()->json('data.appointment_id');
        $this->send($this->w, $path, $body)->assertOk()->assertJsonPath('data.appointment_id', $reservation);
        $this->send($this->w, $this->slots())->assertOk()->assertJsonCount(5, 'data.slots');
        $session = "$path/$reservation/session";
        $this->send($this->w, $session, ['action' => 'JOIN'])->assertStatus(409);
        $this->send($this->w, $session, ['action' => 'CANCEL'])->assertOk()->assertJsonPath('data.status', 'CANCELLED');
        $this->send($this->w, $this->slots())->assertOk()->assertJsonCount(6, 'data.slots');
        $replacement = $this->send($this->w, $path, $body)->assertOk()->json('data.appointment_id');
        self::assertNotSame($reservation, $replacement);
        $this->travelTo(Carbon::parse(self::DAY.'T13:10:00+07:00'));
        $doctor = $this->login($this->doctor);
        $this->send($doctor, "$path/$replacement/session", ['action' => 'NO_SHOW'])
            ->assertOk()->assertJsonPath('data.status', 'NO_SHOW');
        self::assertSame(2, DB::table('audit_logs')->where('action', 'APPOINTMENT_BOOKED')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'APPOINTMENT_CANCELLED')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'APPOINTMENT_NO_SHOW')->count());
    }

    public function test_simulated_consultation_requires_handover_and_records_single_completion(): void
    {
        $this->calendar();
        $slot = DB::table('doctor_availability_slots')->where('doctor_user_id', $this->doctor->id)->orderBy('start_at')->value('id');
        $reservation = $this->send($this->w, self::BASE.'appointments', ['visit_id' => $this->visit, 'slot_id' => $slot])
            ->assertOk()->json('data.appointment_id');
        $session = self::BASE."appointments/$reservation/session";
        $this->send($this->w, $session, ['action' => 'RELEASE_SCREENING'])->assertForbidden();
        $this->send($this->login($this->other), $session, ['action' => 'JOIN'])->assertForbidden();
        $this->travelTo(Carbon::parse(self::DAY.'T13:00:00+07:00'));
        $doctor = $this->login($this->doctor);
        $this->send($doctor, $session, ['action' => 'JOIN'])->assertStatus(409);
        $this->travelTo(Carbon::parse(self::DAY.'T12:29:00+07:00'));
        $staff = $this->login($this->kader);
        $this->send($staff, $session, ['action' => 'RELEASE_SCREENING'])->assertOk();
        $this->travelTo(Carbon::parse(self::DAY.'T13:00:00+07:00'));
        $warga = $this->login($this->guardian);
        $doctor = $this->login($this->doctor);
        $otherScreening = (string) Str::uuid();
        DB::table('kiosk_sessions')->insert(['id' => $otherScreening, 'kiosk_id' => $this->kiosk,
            'opened_by_user_id' => $this->kader->id, 'patient_profile_id' => $this->profiles[1],
            'kind' => 'SCREENING', 'opened_at' => now()->toIso8601String()]);
        $this->send($doctor, $session, ['action' => 'JOIN'])->assertStatus(409);
        DB::table('kiosk_sessions')->where('id', $otherScreening)->update([
            'closed_by_user_id' => $this->kader->id, 'closed_at' => now()->toIso8601String(), 'close_reason' => 'CANCELLED']);
        $this->send($warga, $session)->assertOk()->assertJsonPath('data.can_join', true);
        $this->send($warga, $session, ['action' => 'JOIN'])->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');
        $this->send($doctor, $session, ['action' => 'JOIN'])->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');
        $this->send($warga, $session, ['action' => 'COMPLETE'])->assertForbidden();
        $this->send($doctor, $session, ['action' => 'COMPLETE', 'notes' => 'Synthetic'])
            ->assertOk()->assertJsonPath('data.status', 'COMPLETED');
        $this->send($doctor, $session, ['action' => 'COMPLETE'])->assertOk()->assertJsonPath('data.status', 'COMPLETED');
        self::assertSame(1, DB::table('consultation_records')->count());
        self::assertSame(1, DB::table('kiosk_sessions')->where('kind', 'CONSULTATION')->count());
        self::assertSame(0, DB::table('kiosk_sessions')->whereNull('closed_at')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'APPOINTMENT_COMPLETED')->count());
    }
    public static function resources(): iterable
    {
        yield 'same doctor' => ['doctor'];
        yield 'same kiosk' => ['kiosk'];
        yield 'same patient' => ['patient'];
    }

    #[DataProvider('resources')]
    public function test_booking_contention_serializes_each_shared_resource(string $resource): void
    {
        $this->calendar();
        $doctor = $resource === 'doctor' ? $this->doctor->id : $this->otherDoctor;
        $kiosk = $resource === 'kiosk' ? $this->kiosk : $this->otherKiosk;
        $patient = $resource === 'patient' ? $this->profiles[0] : $this->profiles[1];
        $browser = $this->login($resource === 'patient' ? $this->guardian : $this->other);
        $visit = (string) Str::uuid();
        DB::table('visits')->insert(['id' => $visit, 'patient_profile_id' => $patient, 'kiosk_id' => $kiosk,
            'doctor_user_id' => $doctor, 'status' => 'PENDING']);
        if ($kiosk !== $this->kiosk) DB::table('kiosk_service_days')->insert([
            'kiosk_id' => $kiosk, 'service_date' => self::DAY, 'consultation_enabled' => true]);
        $interval = (new SlotSchedule)->candidates(self::DAY)[0];
        $first = DB::table('doctor_availability_slots')->where('doctor_user_id', $this->doctor->id)->orderBy('start_at')->value('id');
        $second = $doctor === $this->doctor->id ? $first : DB::table('doctor_availability_slots')->insertGetId(
            $interval + ['doctor_user_id' => $doctor, 'is_available' => true]);
        [$table, $id] = match ($resource) {
            'doctor' => ['users', $doctor],
            'kiosk' => ['kiosks', $kiosk],
            'patient' => ['patient_profiles', $patient],
        };
        self::assertSame([200, 409], $this->contend($table, 'id', $id, [
            [$this->w, 'appointments', ['visit_id' => $this->visit, 'slot_id' => $first]],
            [$browser, 'appointments', ['visit_id' => $visit, 'slot_id' => $second]],
        ], verifyQueue: true));
        self::assertSame(1, DB::table('appointments')->count());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'APPOINTMENT_BOOKED')->count());
    }
    #[DataProvider('resources')]
    public function test_overdue_consultation_holds_shared_resource_until_doctor_completes(string $resource): void
    {
        $this->calendar();
        $doctor = $resource === 'doctor' ? $this->doctor->id : $this->otherDoctor;
        $kiosk = $resource === 'kiosk' ? $this->kiosk : $this->otherKiosk;
        $patient = $resource === 'patient' ? $this->profiles[0] : $this->profiles[1];
        $owner = $resource === 'patient' ? $this->guardian : $this->other;
        $ownerBrowser = $resource === 'patient' ? $this->w : $this->login($owner);
        $visit = (string) Str::uuid();
        $screening = (string) Str::uuid();
        $stamp = now()->toIso8601String();
        DB::table('visits')->insert(['id' => $visit, 'patient_profile_id' => $patient, 'kiosk_id' => $kiosk,
            'doctor_user_id' => $doctor, 'status' => 'PENDING']);
        DB::table('kiosk_sessions')->insert(['id' => $screening, 'kiosk_id' => $kiosk, 'kind' => 'SCREENING',
            'visit_id' => $visit, 'patient_profile_id' => $patient, 'opened_at' => $stamp, 'closed_at' => $stamp,
            'opened_by_user_id' => $this->kader->id, 'closed_by_user_id' => $this->kader->id, 'close_reason' => 'COMPLETED']);
        DB::table('consents')->insert(['id' => (string) Str::uuid(), 'kiosk_session_id' => $screening,
            'visit_id' => $visit, 'patient_profile_id' => $patient, 'consenter_capacity' => 'SELF',
            'actor_user_id' => $owner->id, 'consenter_user_id' => $owner->id, 'accepted' => true,
            'purpose' => 'SCREENING', 'policy_version' => 'screening-demo-v1', 'decided_at' => $stamp]);
        if ($kiosk !== $this->kiosk) DB::table('kiosk_service_days')->insert([
            'kiosk_id' => $kiosk, 'service_date' => self::DAY, 'consultation_enabled' => true]);
        $slots = DB::table('doctor_availability_slots')->where('doctor_user_id', $this->doctor->id)->orderBy('start_at')->pluck('id');
        $nextSlot = $doctor === $this->doctor->id ? $slots[1]
            : DB::table('doctor_availability_slots')->insertGetId((new SlotSchedule)->candidates(self::DAY)[1] + [
                'doctor_user_id' => $doctor, 'is_available' => true]);
        $endpoint = self::BASE.'appointments';
        $first = $this->send($this->w, $endpoint, ['visit_id' => $this->visit, 'slot_id' => $slots[0]])
            ->assertOk()->json('data.appointment_id');
        $second = $this->send($ownerBrowser, $endpoint, ['visit_id' => $visit, 'slot_id' => $nextSlot])
            ->assertOk()->json('data.appointment_id');
        $old = "$endpoint/$first/session";
        $next = "$endpoint/$second/session";
        $this->send($this->k, $old, ['action' => 'RELEASE_SCREENING'])->assertOk();

        $this->travelTo(Carbon::parse(self::DAY.'T13:00:00+07:00'));
        $firstDoctor = $this->login($this->doctor);
        $this->send($firstDoctor, $old, ['action' => 'JOIN'])->assertOk();
        $this->send($firstDoctor, $old, ['action' => 'JOIN'])->assertOk();
        self::assertSame(1, DB::table('kiosk_sessions')->where('appointment_id', $first)->count());

        $this->travelTo(Carbon::parse(self::DAY.'T13:30:00+07:00'));
        $firstDoctor = $this->login($this->doctor);
        $warga = $this->login($owner);
        $this->send($firstDoctor, $old, ['action' => 'JOIN'])->assertStatus(409);
        $this->send($warga, $next)->assertOk()->assertJsonPath('data.can_join', false);
        $this->send($warga, $next, ['action' => 'JOIN'])->assertStatus(409);
        self::assertSame(0, DB::table('kiosk_sessions')->where('appointment_id', $second)->count());

        $this->send($firstDoctor, $old, ['action' => 'COMPLETE'])->assertOk()->assertJsonPath('data.status', 'COMPLETED');
        self::assertSame(1, DB::table('consultation_records')->where('appointment_id', $first)->count());
        self::assertSame(0, DB::table('kiosk_sessions')->where('appointment_id', $first)->whereNull('closed_at')->count());
        $this->send($warga, $next)->assertOk()->assertJsonPath('data.can_join', true);
        $this->send($warga, $next, ['action' => 'JOIN'])->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');
        self::assertSame(1, DB::table('kiosk_sessions')->where('appointment_id', $second)->whereNull('closed_at')->count());
    }
}
