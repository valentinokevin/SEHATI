<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Appointment\SlotSchedule;
use App\Models\User;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ScreeningScenario;

final class ConsultationAvailabilityTest extends ScreeningScenario
{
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
}
