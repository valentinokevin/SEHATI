<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PatientHealthProfile;
use App\Models\User;
use App\Services\Patient\PatientServiceException;
use App\Services\Screening\Binding;
use App\Services\Screening\VisitCare;
use Database\Factories\DeviceFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ScreeningScenario;

final class ScreeningTest extends ScreeningScenario
{
    public function test_intake(): void
    {
        $this->accept(['answers' => ['chief_complaint' => 'synthetic test', 'danger_signs' => ['unresponsive' => null]]]);
        $v = DB::table('visits')->sole();
        $s = DB::table('kiosk_sessions')->whereNull('closed_at')->sole();
        $c = DB::table('consents')->where('purpose', 'SCREENING')->sole();
        self::assertSame([$this->id, $this->visit], [$s->id, $s->visit_id]);
        self::assertSame([$this->id, $this->visit, $this->profiles[0], $this->guardian->id, $this->guardian->id, 'SELF', true, null, 'screening-demo-v1'],
            [$c->kiosk_session_id, $c->visit_id, $c->patient_profile_id, $c->actor_user_id, $c->consenter_user_id, $c->consenter_capacity, $c->accepted, $c->revoked_at, $c->policy_version]);
        self::assertNull($v->patient_health_profile_id);
        self::assertSame($this->profiles[0], $v->patient_profile_id);
        self::assertSame($this->kiosk, $v->kiosk_id);
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS');
        $p = DB::table('patient_health_profiles')->sole();
        $v = DB::table('visits')->sole();
        self::assertSame($p->id, $v->patient_health_profile_id);
        self::assertSame($p->id, json_decode($v->screening_plan, true)['snapshot_id']);
        self::assertNull($p->allergies);
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(1))->assertStatus(201)->assertJsonPath('data.revision', 2);
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(1))->assertStatus(409);
        $revs = DB::table('visit_symptoms')->orderBy('revision')->get();
        self::assertSame([1, 2], $revs->pluck('revision')->all());
        self::assertSame('synthetic test', $revs[0]->chief_complaint);
        self::assertSame($this->guardian->id, $revs[1]->recorded_by_user_id);
        self::assertNull($revs[1]->severity);
        self::assertNull($revs[1]->kader_observations);
        self::assertSame(['cold_sweat' => false], json_decode($revs[1]->symptoms, true));
    }

    protected function fixtures(): void
    {
        if ($this->name() === 'test_calendar') {
            DeviceFactory::new()->create(['kiosk_id' => $this->kiosk, 'status' => 'DISCONNECTED', 'is_authorized' => false]);
        }
    }

    public function test_calendar(): void
    {
        $id = $this->kiosk;
        $uri = self::BASE."kiosks/$id/";
        $k = DB::table('kiosks')->where('id', $id);
        $k->update(['status' => 'INACTIVE', 'connectivity' => 'ONLINE']);
        $day = DB::table('kiosk_service_days')->where('kiosk_id', $id);
        $device = DB::table('devices')->where('kiosk_id', $id)->where('status', 'DISCONNECTED');
        $this->travelTo(Carbon::parse('2026-12-14T07:59:59+07:00'));
        $b = $this->login($this->kader);
        $this->send($b, $uri.'operations')->assertOk()->assertJsonPath('data.connectivity', 'ONLINE')->assertJsonPath('data.devices.1.status', 'DISCONNECTED')
            ->assertJsonPath('data.devices.1.is_authorized', false)->assertJsonPath('data.devices.1.simulated', true)->assertJsonPath('data.occupancy', 'FREE');
        $activate = fn () => $this->send($b, $uri.'activate', ['confirmed' => true]);
        $activate()->assertStatus(409);
        $this->travel(1)->seconds();
        $day->update(['closure_reason' => 'TEST']);
        $activate()->assertStatus(409);
        $day->update(['closure_reason' => null, 'screening_enabled' => false, 'consultation_enabled' => false]);
        $activate()->assertStatus(409);
        $day->update(['screening_enabled' => true]);
        $activate()->assertOk();
        $activate()->assertStatus(409);
        self::assertFalse($device->sole()->is_authorized);
        $this->send($b, $uri.'close', ['confirmed' => true])->assertOk();
        $k->update(['status' => 'MAINTENANCE']);
        $activate()->assertStatus(409);
        $k->update(['status' => 'INACTIVE']);
        DB::table('kader_assignments')->where('kiosk_id', $id)->update(['is_active' => false]);
        $activate()->assertForbidden();
        $this->send($b, $uri.'operations')->assertForbidden();
    }

    public function test_afternoon(): void
    {
        $id = $this->kiosk;
        $uri = self::BASE."kiosks/$id/";
        DB::table('kiosks')->where('id', $id)->update(['status' => 'INACTIVE']);
        $this->travelTo(Carbon::parse('2026-12-14T15:59:59+07:00'));
        $b = $this->login($this->kader);
        $this->send($b, $uri.'activate', ['confirmed' => true])->assertOk();
        $this->travel(1)->seconds();
        $this->send($b, $uri.'close', ['confirmed' => true])->assertOk();
        $this->send($b, $uri.'activate', ['confirmed' => true])->assertStatus(409);
        $this->travelTo(Carbon::parse('2026-12-19T09:00:00+07:00'));
        DB::table('kiosk_service_days')->where('kiosk_id', $id)->update(['service_date' => '2026-12-19']);
        $this->send($this->login($this->kader), $uri.'activate', ['confirmed' => true])->assertStatus(409);
        $this->travelTo(Carbon::parse('2026-12-21T09:00:00+07:00'));
        $this->send($this->login($this->kader), $uri.'activate', ['confirmed' => true])->assertStatus(409);
    }

    public function test_noon(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T11:59:59+07:00'));
        $this->accept();
        $this->travel(1)->seconds();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(409);
        self::assertSame('PENDING', DB::table('visits')->sole()->status);
        $this->send($this->w, $this->endpoint('cancel'), ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED'])->assertOk();
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
        $this->send($this->k, self::BASE.'identity/contexts', $this->reserve($this->kiosk))->assertStatus(409);
    }

    public function test_handover(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T11:59:59+07:00'));
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $this->travel(1)->seconds();
        $uri = self::BASE."kiosks/$this->kiosk/";
        $this->send($this->k, $uri.'operations')->assertOk()->assertJsonPath('data.occupancy', 'SCREENING')->assertJsonPath('data.screening_window', false)->assertJsonMissingPath('data.patient_id');
        $this->send($this->k, $uri.'close', ['confirmed' => true])->assertStatus(409);
        self::assertSame('IN_PROGRESS', DB::table('visits')->sole()->status);
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertStatus(201);
        $path = self::BASE."kiosk-sessions/$this->id/handover";
        $this->send($this->w, $path, ['reason' => 'SESSION_LOST'])->assertForbidden();
        $this->send($this->k, $path, ['reason' => 'diagnosis'])->assertStatus(422);
        $this->send($this->k, $path, ['reason' => 'SESSION_LOST'])->assertOk();
        $this->send($this->k, $uri.'close', ['confirmed' => true])->assertOk();
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
        self::assertSame(1, DB::table('visit_symptoms')->count());
        self::assertSame(0, DB::table('consents')->whereNotNull('revoked_at')->count());
        $s = DB::table('kiosk_sessions')->where('id', $this->id)->sole();
        self::assertSame(['HANDOVER', 'SESSION_LOST', $this->kader->id], [$s->close_reason, $s->handover_note, $s->closed_by_user_id]);
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertSame('SESSION_LOST', DB::table('visits')->sole()->cancellation_reason);
    }

    public function test_decline(): void
    {
        $this->context();
        $this->send($this->w, self::BASE.'screening/context')->assertOk()->assertJsonPath('data.decision_ref', $this->decision['decision_ref']);
        self::assertSame(['IDENTITY'], DB::table('consents')->pluck('purpose')->all());
        $source = DB::table('kiosk_sessions')->where('id', $this->identity['context_id'])->sole();
        self::assertSame('SELF_SCREENING_TRANSFER', $source->handover_note);
        self::assertSame($source->id, DB::table('audit_logs')->where('action', 'SCREENING_TRANSFERRED')->where('correlation_id', $this->id)->sole()->resource_id);
        $d = $this->decision;
        unset($d['context_id']);
        $path = self::BASE."screening/contexts/$this->id/decline";
        $this->send($this->w, $path, $d)->assertStatus(422);
        $d['accepted'] = false;
        $this->send($this->w, $path, $d + ['answers' => ['severity' => 'MILD']])->assertStatus(422);
        $this->send($this->w, $path, $d)->assertOk();
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        self::assertFalse(DB::table('consents')->where('purpose', 'SCREENING')->sole()->accepted);
        foreach (['visits', 'visit_symptoms', 'patient_health_profiles', 'measurements', 'ews_assessments'] as $t) {
            self::assertSame(0, DB::table($t)->count());
        }
        self::assertFalse(DB::table('kiosk_sessions')->whereNull('closed_at')->exists());
    }

    public function test_abandon(): void
    {
        $this->context();
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertStatus(409);
        $this->send($this->w, $this->withdraw(), ['reason' => 'ABANDONED'])->assertOk();
        self::assertSame(['IDENTITY'], DB::table('consents')->pluck('purpose')->all());
        self::assertSame(0, DB::table('visits')->count());
    }

    public function test_withdrawal(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertStatus(201);
        $this->send($this->w, '/logout', [])->assertRedirect();
        self::assertSame(1, DB::table('kiosk_sessions')->whereNull('closed_at')->count());
        $fresh = $this->login($this->guardian);
        $this->send($fresh, self::BASE.'screening/context')->assertOk()->assertJsonPath('data.bound', false)->assertJsonCount(2, 'data.withdrawal_locators');
        $this->send($this->login($this->other), $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertForbidden();
        $this->send($fresh, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($fresh, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertStatus(409);
        $this->send($fresh, $this->endpoint('symptoms'), $this->revision(1))->assertStatus(409);
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
        self::assertSame(1, DB::table('visit_symptoms')->count());
        self::assertSame(['SCREENING'], DB::table('consents')->whereNotNull('revoked_at')->pluck('purpose')->all());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'SCREENING_WITHDRAWN')->count());
    }

    public function test_identity_revocation(): void
    {
        $this->accept();
        $b = $this->login($this->guardian);
        $this->send($b, self::BASE.'identity/consents/'.$this->identity['consent_id'].'/revoke', ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(409);
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertStatus(409);
        self::assertNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
        $this->send($b, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertSame(2, DB::table('consents')->whereNotNull('revoked_at')->count());
    }

    public function test_enrollment(): void
    {
        $guest = $this->guest();
        $this->k = $this->login($this->kader);
        $path = self::BASE.'enrollment/';
        $id = $this->send($guest, $path.'pairing/start', '{}')->assertStatus(201)->json('data.pairing_id');
        $this->pairs[] = $id;
        $body = ['pairing_id' => $id];
        $pair = $this->send($this->k, $path.'pairing/authorize', $body + ['kiosk_id' => $this->kiosk, 'subject_ref' => 'P03'])->assertStatus(201)->json('data.pairing_code');
        $this->send($guest, $path.'pairing/redeem', $body + ['pairing_code' => $pair])->assertOk();
        $this->send($guest, $path.'consent', $body + ['accepted' => true, 'policy_version' => 'identity-demo-v1'])->assertOk();
        $this->send($guest, $path.'verify', $body + ['fixture_id' => 'P03_OK'])->assertOk();
        $this->send($guest, $path.'complete', $body + ['password' => $this->password, 'password_confirmation' => $this->password])->assertStatus(201);
        $patient = DB::table('patient_profiles')->whereNotIn('id', $this->profiles)->sole();
        $this->profiles[] = $patient->id;
        $this->users[] = $patient->user_id;
        $this->assertGuest();
        $this->send($this->guest(), self::BASE.'screening/contexts', $this->bindBody($id))->assertUnauthorized();
        $b = $this->login(User::findOrFail($patient->user_id));
        $this->send($b, self::BASE.'screening/contexts', $this->bindBody($id))->assertForbidden();
        $code = $this->code($id);
        $this->travel(299)->seconds();
        $d = $this->send($b, self::BASE.'screening/contexts', $this->bindBody($id) + ['binding_code' => $code])->assertOk()->json('data');
        $this->send($b, self::BASE.'identity/consents/'.$d['identity_consent_id'].'/revoke', ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($b, self::BASE.'visits', array_intersect_key($d, array_flip(['context_id', 'decision_ref', 'policy_version'])) + ['accepted' => true])->assertStatus(409);
        $this->send($this->k, self::BASE.'kiosk-sessions/'.$d['context_id'].'/handover', ['reason' => 'SESSION_LOST'])->assertOk();
    }

    public function test_rebind(): void
    {
        $this->context();
        $rotated = $this->confirm($this->w);
        $this->send($rotated, self::BASE.'visits', $this->decision)->assertForbidden();
        $code = $this->code($this->id);
        $receipt = DB::table('cache')->where('key', Binding::PREFIX.$this->id)->sole();
        self::assertStringNotContainsString($code, $receipt->value);
        $data = $this->bindBody($this->id) + ['binding_code' => $code];
        $this->send($this->login($this->other), self::BASE.'screening/contexts', $data)->assertForbidden();
        $new = $this->send($rotated, self::BASE.'screening/contexts', $data)->assertOk()->json('data');
        self::assertNotSame($this->decision['decision_ref'], $new['decision_ref']);
        $this->send($rotated, self::BASE.'screening/contexts', $data)->assertForbidden();
        $this->send($rotated, self::BASE.'visits', $this->decision)->assertForbidden();
        $this->decision['decision_ref'] = $new['decision_ref'];
        $this->send($rotated, self::BASE.'visits', $this->decision)->assertStatus(201);
        self::assertSame(2, DB::table('kiosk_sessions')->count());
    }

    public function test_attempts(): void
    {
        $this->context();
        $fresh = $this->login($this->guardian);
        $code = $this->code($this->id);
        $this->travel(60)->seconds();
        $path = self::BASE.'screening/contexts';
        for ($i = 0; $i < 3; $i++) {
            $this->send($fresh, $path, $this->bindBody($this->id) + ['binding_code' => str_repeat('0', 32)])->assertForbidden();
        }
        self::assertFalse(DB::table('cache')->where('key', Binding::PREFIX.$this->id)->exists());
        $this->send($fresh, $path, $this->bindBody($this->id) + ['binding_code' => $code])->assertForbidden();
        $code = $this->code($this->id);
        $this->travel(300)->seconds();
        $this->send($fresh, $path, $this->bindBody($this->id) + ['binding_code' => $code])->assertForbidden();
        self::assertSame(1, DB::table('kiosk_sessions')->whereNull('closed_at')->count());
    }

    public function test_expiry(): void
    {
        $this->accept();
        $this->travel(300)->seconds();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
        $this->travel(900)->seconds();
        $this->send($this->w, self::BASE.'screening/context')->assertUnauthorized();
        self::assertSame('PENDING', DB::table('visits')->sole()->status);
        $this->send($this->login($this->guardian), $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
    }

    public function test_selection(): void
    {
        $this->begin();
        $i = $this->verifySelf($this->k, $this->w, $this->kiosk);
        $path = self::BASE.'identity/patients/confirm';
        $this->send($this->w, $path, $i + ['patient_id' => $this->profiles[1], 'confirmed' => true])->assertForbidden();
        $this->send($this->w, $path, $i + ['patient_id' => $this->profiles[0], 'confirmed' => false])->assertStatus(422);
        $this->send($this->login($this->other), $path, $i + ['patient_id' => $this->profiles[0], 'confirmed' => true])->assertForbidden();
        $this->send($this->k, $path, $i + ['patient_id' => $this->profiles[0], 'confirmed' => true])->assertForbidden();
        $this->send($this->w, self::BASE.'screening/contexts', $this->bindBody($i['context_id']))->assertForbidden();
        self::assertNull(DB::table('identity_verifications')->sole()->consumed_at);
        self::assertNull(DB::table('kiosk_sessions')->sole()->patient_profile_id);
    }

    public function test_scope(): void
    {
        $this->accept();
        $this->send($this->login($this->other), $this->endpoint('symptoms'), $this->revision(0))->assertForbidden();
        $this->send($this->w, self::BASE.'visits/'.Str::uuid().'/symptoms', $this->revision(0))->assertForbidden();
        $this->send($this->w, $this->endpoint('symptoms'), array_replace($this->revision(0), ['context_id' => $this->identity['context_id']]))->assertForbidden();
        $this->send($this->k, self::BASE.'kiosks/999999999/operations')->assertForbidden();
        $this->send($this->k, $this->endpoint('symptoms'), $this->revision(0))->assertForbidden();
        $this->send($this->w, $this->endpoint('symptoms'), array_replace($this->revision(0), ['answers' => ['kader_observations' => 'NO']]))->assertStatus(422);
        DB::table('kader_assignments')->where('kiosk_id', $this->kiosk)->update(['is_active' => false]);
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertForbidden();
        $this->send($this->k, self::BASE."kiosk-sessions/$this->id/handover", ['reason' => 'ABANDONED'])->assertForbidden();
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertSame(0, DB::table('visit_symptoms')->count());
    }

    public function test_strict(): void
    {
        $this->context();
        $path = self::BASE.'visits';
        foreach ([null, 'incorrect'] as $token) {
            $this->send($this->w, $path, $this->decision, ['HTTP_X_CSRF_TOKEN' => $token])->assertStatus(419);
        }
        $this->send($this->w, $path.'?patient_id=x', $this->decision)->assertStatus(422);
        $this->send($this->w, $path, str_repeat(' ', 16385))->assertStatus(413);
        $this->send($this->w, $path, $this->decision, ['CONTENT_TYPE' => 'text/plain'])->assertStatus(415);
        foreach (['{', '[]', '{"accepted":true,"acce\u0070ted":false}', array_replace($this->decision, ['accepted' => 1]), $this->decision + ['actor_user_id' => 1],
            $this->decision + ['answers' => ['chief_complaint' => "INJECT\n"]]] as $bad) {
            $e = $this->send($this->w, $path, $bad)->assertStatus(422)->assertJsonStructure(['message']);
            self::assertSame(['message'], array_keys($e->json()));
        }
        $this->send($this->w, $path, array_replace($this->decision, ['policy_version' => 'synthetic-fixture-v1']))->assertForbidden();
        $this->send($this->w, $path, array_replace($this->decision, ['decision_ref' => (string) Str::uuid()]))->assertForbidden();
        self::assertSame(0, DB::table('visits')->count());
        self::assertSame(0, DB::table('consents')->where('purpose', 'SCREENING')->count());
    }

    public function test_privacy(): void
    {
        $this->context();
        $value = 'sentinel-'.bin2hex(random_bytes(12));
        $this->send($this->w, self::VALIDATE, ['chief_complaint' => $value])->assertOk()->assertJsonPath('data.persisted', false);
        $this->send($this->w, self::BASE.'visits', $this->decision + ['answers' => ['chief_complaint' => $value], 'invalid' => true])->assertStatus(422);
        self::assertStringNotContainsString($value, serialize(session()->all()));
        self::assertSame(0, DB::table('visit_symptoms')->count());
        $this->send($this->w, self::BASE.'visits', $this->decision + ['answers' => ['chief_complaint' => $value]])->assertStatus(201);
        self::assertStringNotContainsString($value, serialize(session()->all()));
        $receipt = DB::table('cache')->where('key', Binding::PREFIX.$this->id)->value('value');
        self::assertStringNotContainsString($value, Crypt::decryptString($receipt));
        $audit = DB::table('audit_logs')->where('correlation_id', $this->id)->get();
        self::assertNotEmpty($audit);
        foreach ($audit as $row) {
            self::assertSame(['simulated' => true], json_decode($row->metadata, true));
            if ($row->action === 'EWS_ASSESSMENT_RECORDED') {
                self::assertNull($row->actor_user_id);
                self::assertSame('SYSTEM', $row->actor_type);
            } else {
                self::assertSame($this->guardian->id, $row->actor_user_id);
                self::assertSame('HUMAN', $row->actor_type);
            }
        }
        $this->send($this->w, self::BASE.'screening/context')->assertJsonMissingPath('data.decision_ref');
    }

    public function test_versions(): void
    {
        $this->accept();
        $start = $this->endpoint('start');
        $this->send($this->w, $start, ['context_id' => $this->id, 'expected_version' => 0])->assertStatus(409);
        $this->send($this->w, $start, array_replace($this->initial(), ['changes' => ['conditions' => null]]))->assertStatus(422);
        $new = function (int $version) {
            return DB::table('patient_health_profiles')->insertGetId(['patient_profile_id' => $this->profiles[0], 'version' => $version,
                'recorded_by_user_id' => $this->guardian->id, 'recorded_at' => now(), 'is_pregnant' => false, 'is_postpartum' => false, 'special_conditions' => '[]']);
        };
        $first = $new(1);
        $this->send($this->w, $start, $this->initial())->assertStatus(409);
        $this->send($this->w, $start, ['context_id' => $this->id, 'expected_version' => 1])->assertOk()->assertJsonPath('data.plan.snapshot_id', $first)
            ->assertJsonPath('data.plan.required', ['SBP', 'DBP', 'SPO2', 'PULSE', 'TEMPERATURE', 'WEIGHT', 'HEIGHT'])->assertJsonPath('data.plan.simulated', true);
        $new(2);
        $this->send($this->w, $start, ['context_id' => $this->id, 'expected_version' => 2])->assertStatus(409);
        self::assertSame($first, DB::table('visits')->sole()->patient_health_profile_id);
        self::assertCount(2, DB::table('patient_health_profiles')->get());
    }

    public function test_unresolved(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), array_replace($this->initial(), ['changes' => ['allergies' => []]]))->assertOk()
            ->assertJsonPath('data.status', 'PENDING')->assertJsonPath('data.plan.staff_required', true)
            ->assertJsonPath('data.plan.unresolved', ['PREGNANCY_UNKNOWN', 'POSTPARTUM_UNKNOWN', 'SPECIAL_UNKNOWN']);
        self::assertNull(DB::table('visits')->sole()->started_at);
        $p = PatientHealthProfile::query()->sole();
        foreach ([null, '2020-01-01'] as $date) {
            self::assertTrue(VisitCare::plan($date, $p)['staff_required']);
        }
        $p->is_pregnant = true;
        $p->special_conditions = ['example'];
        self::assertContains('PREGNANCY_REPORTED', VisitCare::plan('1990-01-01', $p)['unresolved']);
        self::assertContains('SPECIAL_REPORTED', VisitCare::plan('1990-01-01', $p)['unresolved']);
    }

    public function test_limits(): void
    {
        $this->accept();
        for ($i = 0; $i < 10; $i++) {
            $this->send($this->w, $this->endpoint('symptoms'), $this->revision($i))->assertStatus(201);
        }
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(10))->assertStatus(429)->assertHeader('Retry-After');
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        for ($i = 0; $i < 30; $i++) {
            $this->send($this->k, self::BASE."kiosks/$this->kiosk/operations")->assertOk();
        }
        $this->send($this->k, self::BASE."kiosks/$this->kiosk/operations")->assertStatus(429);
        // 4 ordinary intake requests, 11 symptom requests and 31 operations reads.
        $guest = $this->guest();
        for ($i = 0; $i < 14; $i++) {
            $this->send($guest, self::BASE."kiosks/$this->kiosk/operations")->assertUnauthorized();
        }
        $this->send($guest, self::BASE."kiosks/$this->kiosk/operations")->assertStatus(429);
        $this->send($this->w, self::BASE.'screening/context')->assertOk();
        $this->send($this->w, $this->endpoint('assistance'), [])->assertUnprocessable();
        $this->travel(61)->seconds();
        $this->send($this->w, self::BASE.'screening/context')->assertOk();
    }

    public function test_closed_boundary(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('complete'), ['confirmed' => true])->assertNotFound();
        $this->send($this->w, $this->endpoint('assistance'), [])->assertUnprocessable();
        foreach (['assistance_requests', 'measurements', 'ews_assessments'] as $table) {
            self::assertSame(0, DB::table($table)->count());
        }
        $this->expectException(PatientServiceException::class);
        VisitCare::complete();
    }

    public function test_recovery_loss(): void
    {
        $this->accept();
        $key = Binding::PREFIX.$this->id;
        DB::table('cache')->where('key', $key)->delete();
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertForbidden();
        $fresh = $this->login($this->guardian);
        $this->send($fresh, self::BASE.'screening/contexts', $this->bindBody($this->id))->assertForbidden();
        $data = $this->bindBody($this->id) + ['binding_code' => $this->code($this->id)];
        $this->send($fresh, self::BASE.'screening/contexts', $data)->assertOk()->assertJsonPath('data.visit_id', $this->visit);
        $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertForbidden();
        $this->send($fresh, $this->endpoint('symptoms'), $this->revision(0))->assertStatus(201);
        DB::table('cache')->where('key', $key)->update(['value' => 'corrupted']);
        $this->send($fresh, $this->endpoint('symptoms'), $this->revision(1))->assertStatus(503);
        $this->send($fresh, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertSame(1, DB::table('visit_symptoms')->count());
    }

    public function test_mutation_limits(): void
    {
        $this->context();
        $this->travel(61)->seconds();
        for ($i = 0; $i < 5; $i++) {
            $this->send($this->w, self::BASE.'screening/contexts', ['confirmed' => false])->assertStatus(422);
        }
        $this->send($this->w, self::BASE.'screening/contexts', ['confirmed' => false])->assertStatus(429);
        for ($i = 0; $i < 10; $i++) {
            $this->send($this->k, self::BASE."kiosks/$this->kiosk/close", ['confirmed' => true])->assertStatus(409);
            $this->send($this->w, self::BASE.'visits', ['accepted' => false])->assertStatus(422);
        }
        $this->send($this->k, self::BASE."kiosks/$this->kiosk/close", ['confirmed' => true])->assertStatus(429);
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(429);
        $this->travel(61)->seconds();
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(201);
    }

    public function test_late_admission(): void
    {
        $this->travelTo(Carbon::parse('2026-12-14T11:59:59+07:00'));
        $this->context();
        $this->travel(1)->seconds();
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(409);
        self::assertSame(0, DB::table('visits')->count());
        $this->send($this->w, $this->withdraw(), ['reason' => 'ABANDONED'])->assertOk();
    }

    public function test_cancel_active(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $cancel = ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED'];
        $this->send($this->w, $this->endpoint('cancel'), ['context_id' => $this->id])->assertStatus(422);
        $this->send($this->k, $this->endpoint('cancel'), $cancel)->assertForbidden();
        $this->send($this->w, $this->endpoint('cancel'), $cancel)->assertOk();
        $this->send($this->w, $this->endpoint('cancel'), $cancel)->assertStatus(409);
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(409);
        $row = DB::table('visits')->sole();
        self::assertSame(['CANCELLED', 'SELF_CANCELLED'], [$row->status, $row->cancellation_reason]);
        self::assertNotNull($row->cancelled_at);
        self::assertNotNull($row->started_at);
        self::assertNotNull($row->screening_plan);
        self::assertNull(DB::table('consents')->where('purpose','SCREENING')->sole()->revoked_at);
    }

    public function test_preexisting_snapshot(): void
    {
        $id = DB::table('patient_health_profiles')->insertGetId(['patient_profile_id' => $this->profiles[0], 'version' => 1,
            'recorded_by_user_id' => $this->guardian->id, 'recorded_at' => now(), 'is_pregnant' => false, 'is_postpartum' => false, 'special_conditions' => '[]']);
        $this->accept();
        self::assertSame($id,DB::table('visits')->sole()->patient_health_profile_id);
        $this->send($this->w,$this->endpoint('start'),array_replace($this->initial(),['expected_version' => 1]))->assertStatus(409);
        $this->send($this->w,$this->endpoint('start'),['expected_version' => 1, 'context_id' => $this->id])->assertOk();
        self::assertSame(1,DB::table('patient_health_profiles')->count());
    }

    public function test_unbound_source_resolution(): void
    {
        $this->source();
        $this->travel(900)->seconds();
        $id = $this->identity['context_id'];
        $k = $this->login($this->kader);
        $this->send($k,self::BASE."kiosk-sessions/$id/binding-codes",['confirmed' => true])->assertStatus(409);
        $this->send($k,self::BASE."kiosk-sessions/$id/handover",['reason' => 'SESSION_LOST'])->assertOk();
        self::assertSame('HANDOVER',DB::table('kiosk_sessions')->sole()->close_reason);
        self::assertNull(DB::table('consents')->sole()->revoked_at);
    }
}
