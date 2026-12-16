<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Auth\DeviceTokenService as Tokens;
use Database\Factories\DeviceFactory;
use Illuminate\Support\Facades\DB;
use Tests\Support\{MeasurementScenario, ScreeningContention};

final class MeasurementReviewTest extends MeasurementScenario
{
    use ScreeningContention;

    protected ?string $reviewDatabase = null;
    private string $originalDatabase;
    private int $secondKiosk;
    private int $secondDevice;
    private string $secondBearer;

    protected function fixtures(): void
    {
        parent::fixtures();
        $this->originalDatabase = database_path();
        $this->reviewDatabase = sys_get_temp_dir().'/sehati-measurement-review-'.bin2hex(random_bytes(16));
        mkdir($this->reviewDatabase.'/fixtures/identity_v1', 0700, true);
        foreach (glob($this->originalDatabase.'/fixtures/*.json') as $f) {
            copy($f, $this->reviewDatabase.'/fixtures/'.basename($f));
        }
        foreach (glob($this->originalDatabase.'/fixtures/identity_v1/*.json') as $f) {
            $data = json_decode(file_get_contents($f), true);
            foreach ($data['rows'] ?? [] as $i => $row) {
                if (($row['subject_ref'] ?? '') === 'P02') {
                    foreach (['identity', 'extracted'] as $key) {
                        if (isset($row[$key])) {
                            $data['rows'][$i][$key]['birth_date'] = '1990-01-15';
                        }
                    }
                }
            }
            file_put_contents($this->reviewDatabase.'/fixtures/identity_v1/'.basename($f), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");
        }
        app()->useDatabasePath($this->reviewDatabase);
        DB::table('patient_profiles')->where('id', $this->profiles[1])->update(['birth_date' => '1990-01-15']);
        $this->secondKiosk = $this->makeKiosk();
        $this->secondDevice = DeviceFactory::new()->create(['kiosk_id' => $this->secondKiosk,
            'device_type' => 'GATEWAY', 'status' => 'READY', 'is_authorized' => true])->id;
        $this->secondBearer = app(Tokens::class)->issue($this->secondDevice, [Tokens::MEASURE])->plainTextToken;
    }

    protected function tearDown(): void
    {
        if ($this->reviewDatabase !== null) {
            app()->useDatabasePath($this->originalDatabase);
            foreach (glob($this->reviewDatabase.'/fixtures/identity_v1/*') as $f) unlink($f);
            rmdir($this->reviewDatabase.'/fixtures/identity_v1');
            foreach (glob($this->reviewDatabase.'/fixtures/*') as $f) unlink($f);
            rmdir($this->reviewDatabase.'/fixtures');
            rmdir($this->reviewDatabase);
        }
        parent::tearDown();
    }

    protected function reserve(int $kid): array
    {
        return ['kiosk_id' => $kid, 'mode' => 'WARGA_SELF', 'subject_ref' => $kid === $this->secondKiosk ? 'P02' : 'P01',
            'participant_user_id' => $this->guardian->id];
    }

    protected function verifySelf(array $staff, array $self, int $kid): array
    {
        if ($kid !== $this->secondKiosk) {
            return parent::verifySelf($staff, $self, $kid);
        }
        $prefix = self::BASE.'identity/';
        $m = $this->send($staff, $prefix.'contexts', $this->reserve($kid))->assertCreated()->json('data');
        $id = $m['context_id'];
        $c = $this->send($self, $prefix.'consents', ['context_id' => $id, 'handoff_token' => $m['handoff_token'],
            'accepted' => true, 'policy_version' => 'identity-demo-v1'])->assertCreated()->json('data.consent_id');
        $v = $this->send($self, $prefix.'verifications', ['context_id' => $id, 'consent_id' => $c,
            'fixture_id' => 'P02_OK'])->assertCreated()->json('data.verification_id');
        return ['context_id' => $id, 'consent_id' => $c, 'verification_id' => $v];
    }

    public function test_two_active_workflows(): void
    {
        $this->ready();
        $firstVisit = $this->visit;
        $first = $this->sample();
        $this->submit($first)->assertCreated();
        $firstPair = $this->sample('systolic');
        $originalKiosk = $this->kiosk;
        $this->guardian = $this->other;
        $this->profiles = array_reverse($this->profiles);
        $this->kiosk = $this->secondKiosk;
        $this->travel(61)->seconds();
        $this->ready();
        $second = $this->sample('temperature', ['device_id' => $this->secondDevice]);
        $this->submit($second, $this->secondBearer)->assertCreated();
        $this->submit($this->sample('weight'))->assertForbidden();
        $this->submit(['visit_id' => $firstVisit] + $this->sample('weight', ['device_id' => $this->secondDevice]), $this->secondBearer)->assertForbidden();
        $this->counts(2);
        $secondPair = $this->sample('diastolic', ['device_id' => $this->secondDevice, 'acquisition_id' => $firstPair['acquisition_id']]);
        self::assertSame([201, 403], $this->contend('kiosks', 'id', $originalKiosk, [
            [['bearer' => $this->bearer], 'iot/measurements', $firstPair],
            [['bearer' => $this->secondBearer], 'iot/measurements', $secondPair],
        ]));
        $this->counts(3);
        self::assertSame([$firstVisit], DB::table('measurements')->where('acquisition_id', $firstPair['acquisition_id'])->pluck('visit_id')->all());
        $before = DB::table('measurements')->where('device_id', $this->gateway)->orderBy('id')->get()->toJson();
        DB::table('devices')->where('id', $this->gateway)->update(['kiosk_id' => $this->secondKiosk]);
        $weight = $this->sample('weight');
        $this->submit($weight)->assertForbidden();
        config(['session.driver' => 'array', 'cache.default' => 'array']);
        try {
            $token = app(Tokens::class)->issue($this->gateway, [Tokens::MEASURE]);
        } finally {
            self::durable();
        }
        $this->submit($weight, $token->plainTextToken)->assertCreated();
        $this->counts(4);
        self::assertSame($before, DB::table('measurements')->where('device_id', $this->gateway)
            ->where('visit_id', $firstVisit)->orderBy('id')->get()->toJson());
    }

    public function test_missing_consent_and_future_times(): void
    {
        $this->ready();
        $this->submit($this->sample())->assertCreated();
        $body = $this->sample('weight');
        $consent = DB::table('consents')->where('kiosk_session_id', $this->id)->sole();
        DB::table('consents')->where('id', $consent->id)->delete();
        try {
            $this->submit($body)->assertStatus(409);
            $this->counts(1);
        } finally {
            DB::table('consents')->insert((array) $consent);
        }
        foreach ([['kiosk_sessions', $this->id, 'opened_at'], ['visits', $this->visit, 'started_at']] as [$table, $id, $column]) {
            $query = DB::table($table)->where('id', $id);
            $original = $query->value($column);
            $query->update([$column => now()->addMinute()->toIso8601String()]);
            try {
                $this->submit($body)->assertForbidden();
                $this->counts(1);
            } finally {
                $query->update([$column => $original]);
            }
        }
        $this->submit($body)->assertCreated();
        $this->counts(2);
    }
}
