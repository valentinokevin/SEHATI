<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Visit;
use App\Services\Auth\DeviceTokenService as Tokens;
use App\Services\MedicalHistory\Retention;
use App\Services\Synchronization\MockRme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\{MeasurementScenario, ScreeningContention};

final class HistorySyncRmeTest extends MeasurementScenario
{
    use ScreeningContention;

    private string $syncToken;

    protected function fixtures(): void
    {
        parent::fixtures();
        $this->syncToken = app(Tokens::class)->issue($this->gateway, [Tokens::MEASURE, Tokens::SYNC])->plainTextToken;
    }

    private function sync(array $sample, ?string $token = null): TestResponse
    {
        $token ??= $this->syncToken;
        return $this->postJson(self::BASE.'sync/events', [
            'event_id' => $sample['event_id'], 'visit_id' => $sample['visit_id'], 'version' => 'v1',
            'original_at' => $sample['measured_at'], 'payload' => $sample,
        ], ['Authorization' => 'Bearer '.$token]);
    }

    public function test_concurrent_sync_duplicates_and_conflicts_in_postgresql(): void
    {
        $this->ready();
        $sample = $this->sample();
        $request = fn (array $event) => [['bearer' => $this->syncToken], 'sync/events', [
            'event_id' => $event['event_id'], 'visit_id' => $event['visit_id'], 'version' => 'v1',
            'original_at' => $event['measured_at'], 'payload' => $event,
        ]];
        $this->assertSame([200, 200, 409], $this->contend('kiosks', 'id', $this->kiosk, [
            $request($sample), $request($sample), $request(['value' => 38] + $sample),
        ], verifyQueue: false));
        $this->counts(1);
        $this->assertSame(1, DB::table('synchronization_records')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'SYNC_ACKNOWLEDGED')->count());
    }

    public function test_sync_replays_original_receipt_and_mock_retries_separately(): void
    {
        $this->ready();
        $sample = $this->sample();
        $this->travel(5)->seconds();
        $first = $this->sync($sample)->assertOk()->assertJsonPath('data.status', 'SYNCED')->json('data');
        $this->assertNotSame(strtotime($first['original_at']), strtotime($first['received_at']));
        $this->travel(5)->seconds();
        $this->sync($sample)->assertOk()->assertJsonPath('data', $first);
        $this->sync(array_replace($sample, ['value' => 38]))->assertConflict();
        $this->counts(1);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'SYNC_ACKNOWLEDGED')->count());
        $this->assertSame(1, DB::table('synchronization_records')->count());

        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
        $visit = Visit::findOrFail($this->visit);
        $event = $sample['event_id'];
        $adapter = app(MockRme::class);
        $measurement = DB::table('measurements')->where('id', $event)->first();
        $mapping = $adapter->mapping($visit, $measurement);
        $this->assertSame($visit->patient_profile_id, $mapping['Patient']['id']);
        $this->assertSame($visit->id, $mapping['Encounter']['id']);
        $this->assertSame($measurement->measured_at, $mapping['Observation']['original_at']);
        $this->assertSame('VALID', $mapping['Observation']['quality']);
        $measurement->quality = 'UNAVAILABLE';
        $this->assertArrayNotHasKey('value', $adapter->mapping($visit, $measurement)['Observation']);

        $doctor = $this->login($this->doctor);
        $this->send($doctor, $this->endpoint('sync'))->assertOk()->assertJsonPath('data.events.data.0.rme_status', 'NOT_SENT');
        $firstTransfer = ['event' => $event, 'attempt' => 0];
        $this->assertSame([303, 303], $this->contend('visits', 'id', $this->visit, [
            [$doctor, "visits/$this->visit/sync", $firstTransfer],
            [$this->login($this->doctor), "visits/$this->visit/sync", $firstTransfer],
        ]));
        $this->send($doctor, $this->endpoint('sync'))->assertOk()->assertJsonPath('data.events.data.0.rme_status', 'FAILED')
            ->assertJsonPath('data.events.data.0.sync_status', 'SYNCED');
        $this->send($doctor, $this->endpoint('sync'), ['event' => $event, 'attempt' => 0])->assertStatus(303);
        $this->send($doctor, $this->endpoint('sync'), ['event' => $event, 'attempt' => 1])->assertStatus(303);
        $this->send($doctor, $this->endpoint('sync'), ['event' => $event, 'attempt' => 1])->assertStatus(303);
        $this->send($doctor, $this->endpoint('sync'))->assertOk()->assertJsonPath('data.events.data.0.rme_status', 'ACCEPTED');
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'MOCK_RME_FAILED')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'MOCK_RME_ACCEPTED')->count());
        $this->assertSame($sample['event_id'], DB::table('measurements')->value('id'));
    }

    public function test_sync_requires_canonical_device_visit_consent_and_attempt(): void
    {
        $this->ready(true);
        $sample = $this->sample();
        $this->sync($sample, $this->sensorKey)->assertForbidden();
        $this->sync(array_replace($sample, ['visit_id' => (string) Str::uuid()]))->assertForbidden();
        $this->sync($sample)->assertConflict();
        $attempt = $this->send($this->w, $this->endpoint('measurement-attempts'), [
            'request_id' => (string) Str::uuid(), 'device_id' => $this->gateway, 'group' => 'temperature',
        ])->assertOk()->json('data.attempt_id');
        $this->assertNotNull($attempt);
        $expired = $sample + ['retry_attempt_id' => $attempt];
        $this->travel((int) config('measurement_retry.timeout_seconds') + 1)->seconds();
        $this->sync($expired)->assertConflict();
        $this->send($this->w, $this->endpoint('sync'))->assertOk()->assertJsonStructure(['data' => ['queue_owner' => ['key','expires_in']]]);
        DB::table('consents')->where('visit_id', $this->visit)->update(['revoked_at' => now()->toIso8601String()]);
        $this->sync($sample)->assertConflict();
        $this->assertSame(0, DB::table('synchronization_records')->count());
        $this->counts(0);
    }

    public function test_terminal_history_is_scoped_and_purge_requires_explicit_anchor_and_execution(): void
    {
        $this->withoutVite();
        $this->ready();
        $event = $this->sample();
        $this->sync($event)->assertOk();
        $this->finishForHistory();
        $this->send($this->w, $this->endpoint('sync'))->assertOk()->assertJsonPath('data.events.data.0.id', $event['event_id']);
        $this->send($this->k, $this->endpoint('sync'))->assertForbidden();
        $this->send($this->login($this->doctor), $this->endpoint('sync'))->assertOk();
        $this->assertSame(1, DB::table('measurements')->count());

        config(['session.driver' => 'array', 'cache.default' => 'array']);
        $retention = app(Retention::class);
        try {
            $retention->purge($this->visit, now()->format('Y-m-d'), true);
            $this->fail('A new retention anchor must refuse purge.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('90-day', $error->getMessage());
        }
        $demo = now()->format('Y-m-d');
        $this->travel(91)->days();
        $this->assertFalse($retention->purge($this->visit, $demo, false));
        $this->assertTrue(Visit::whereKey($this->visit)->exists());
        $this->assertTrue($retention->purge($this->visit, $demo, true));
        $this->assertFalse(Visit::whereKey($this->visit)->exists());
        $purge = DB::table('audit_logs')->where('correlation_id', $this->visit)->where('action', 'SYNTHETIC_VISIT_PURGED');
        $this->assertSame(1, $purge->count());
        $purge->delete();
        DB::table('audit_logs')->whereIn('correlation_id', [$this->id, $this->visit])->delete();
    }

    public function test_history_direct_access_expiry_and_doctor_assignment_are_enforced(): void
    {
        $this->ready();
        $this->sync($this->sample())->assertOk();
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => $this->doctor->id]);
        $doctor = $this->login($this->doctor);
        $this->send($doctor, '/dokter/history/show?visit='.$this->visit)->assertOk()->assertSee('Lanjutkan tinjauan dokter');
        $this->finishForHistory();

        $detail = '/warga/history/show?visit='.$this->visit;
        $owner = $this->login($this->guardian);
        $this->send($owner, $detail)->assertRedirect('/warga/history/verify');
        $this->send($owner, $this->endpoint('sync'))->assertForbidden();
        $this->send($owner, $this->endpoint('review'))->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
        $this->send($owner, '/warga/history/verify', ['password' => 'SyntheticWrongPassword'], ['HTTP_ACCEPT' => 'application/json'])
            ->assertUnprocessable();
        $owner = $this->confirm($owner);
        $this->send($owner, $detail)->assertOk()->assertSee('Pengukuran tersimpan')->assertSee('08:30:00 WIB');
        $this->send($this->confirm($this->login($this->other)), $detail)->assertForbidden();
        $this->send($this->k, '/dokter/history/index')->assertForbidden();
        $this->send($doctor, '/dokter/history/show?visit='.$this->visit)->assertOk()->assertSee('Resume Kunjungan');
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => null]);
        $this->send($doctor, '/dokter/history/show?visit='.$this->visit)->assertForbidden();

        $this->travel(300)->seconds();
        $this->send($owner, $detail)->assertRedirect('/warga/history/verify');
        $this->send($owner, $this->endpoint('ews'))->assertForbidden();
        $this->send($owner, $this->endpoint('sync'))->assertForbidden();
        $this->counts(1);
    }

    public function test_exact_acknowledgement_recovers_after_closure_without_replaying_ingestion(): void
    {
        $this->ready(true);
        $attempt = $this->send($this->w, $this->endpoint('measurement-attempts'), [
            'request_id' => (string) Str::uuid(), 'device_id' => $this->gateway, 'group' => 'temperature',
        ])->assertOk()->json('data.attempt_id');
        $sample = $this->sample('temperature', ['retry_attempt_id' => $attempt]);
        $this->travel(2)->seconds();
        $receipt = $this->sync($sample)->assertOk()->json('data');
        $this->assertNotSame(strtotime($receipt['original_at']), strtotime($receipt['received_at']));
        $this->send($this->k, $this->endpoint('sync?event='.$sample['event_id']))
            ->assertOk()->assertJsonPath('data.acknowledgement', $receipt)->assertJsonMissingPath('data.queue_owner');

        // Other ledger entries force the real receipt off the first page.
        $row = (array) DB::table('synchronization_records')->where('id', $sample['event_id'])->sole();
        $this->travel(2)->seconds();
        for ($i = 0; $i < 25; $i++) {
            DB::table('synchronization_records')->insert(array_replace($row, [
                'id' => (string) Str::uuid(), 'received_at' => now()->toIso8601String(), 'synced_at' => now()->toIso8601String(),
            ]));
        }

        $this->finishForHistory();
        $lookup = $this->endpoint('sync?event='.$sample['event_id']);
        $owner = $this->login($this->guardian);
        $this->send($owner, $lookup)->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
        $owner = $this->confirm($owner);
        $this->send($owner, $this->endpoint('sync'))->assertOk()->assertDontSee($sample['event_id']);
        $this->send($owner, $lookup)->assertOk()->assertJsonPath('data.acknowledgement', $receipt);
        $this->send($owner, $lookup.'&page=2')->assertUnprocessable();
        $this->send($owner, $this->endpoint('sync?event='.(string) Str::uuid()))
            ->assertOk()->assertJsonPath('data.acknowledgement', null);
        $this->send($this->k, $lookup)->assertForbidden();
        $doctor = $this->login($this->doctor);
        $this->send($doctor, $lookup)->assertOk()->assertJsonPath('data.acknowledgement', $receipt);
        DB::table('visits')->where('id', $this->visit)->update(['doctor_user_id' => null]);
        $this->send($doctor, $lookup)->assertForbidden();
        $this->send($this->login($this->other), $lookup)->assertForbidden();
        $foreignVisit = (string) Str::uuid();
        DB::table('visits')->insert([
            'id' => $foreignVisit, 'patient_profile_id' => $this->profiles[1], 'kiosk_id' => $this->kiosk,
        ]);
        $this->send($owner, self::BASE.'visits/'.$foreignVisit.'/sync?event='.$sample['event_id'])->assertForbidden();
        $this->sync($sample)->assertForbidden();
        DB::table('consents')->where('visit_id', $this->visit)->update(['revoked_at' => now()->toIso8601String()]);
        $this->send($owner, $lookup)->assertForbidden();
        $this->counts(1);
        $this->assertSame(26, DB::table('synchronization_records')->count());
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'SYNC_ACKNOWLEDGED')->count());
    }

    private function finishForHistory(): void
    {
        $stamp = now()->toIso8601String();
        DB::table('kiosk_sessions')->where('id', $this->id)->update([
            'closed_at' => $stamp, 'closed_by_user_id' => $this->guardian->id, 'close_reason' => 'COMPLETED',
        ]);
        DB::table('visits')->where('id', $this->visit)->update([
            'status' => 'COMPLETED', 'completed_at' => $stamp, 'doctor_user_id' => $this->doctor->id,
        ]);
    }
}
