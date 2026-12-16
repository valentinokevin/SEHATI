<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PatientHealthProfile;
use App\Services\Identity\IdentityRateLimit;
use App\Services\Screening\VisitCare;
use Illuminate\Cache\RateLimiter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\ScreeningScenario;

final class ScreeningRecoveryTest extends ScreeningScenario
{
    private const READ = self::BASE.'screening/context';

    private function exhaustVisits(int $used): void
    {
        for ($i = $used; $i < 10; $i++) {
            $this->send($this->w, self::BASE.'visits', ['accepted' => false])->assertStatus(422);
        }
        $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(429)->assertHeader('Retry-After', '60');
    }

    public function test_visit_exhaustion(): void
    {
        $this->accept();
        $this->exhaustVisits(1);
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertNotNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
    }

    public function test_ip_exhaustion(): void
    {
        $this->accept();
        $fresh = $this->login($this->guardian);
        $guest = $this->guest();
        $read = self::BASE."kiosks/$this->kiosk/operations";
        for ($i = 4; $i < 60; $i++) {
            $this->send($guest, $read, null, ['HTTP_X_FORWARDED_FOR' => '192.0.2.'.$i])->assertUnauthorized();
        }
        $this->send($this->w, self::BASE.'visits', $this->decision, ['HTTP_X_FORWARDED_FOR' => '192.0.2.91'])->assertStatus(429)->assertHeader('Retry-After', '60');
        $d = $this->send($fresh, self::READ)->assertOk()->json('data');
        self::assertSame(['bound', 'allowed_actions', 'withdrawal_locators', 'simulated'], array_keys($d));
        self::assertFalse($d['bound']);
        self::assertSame([], $d['allowed_actions']);
        self::assertCount(2, $d['withdrawal_locators']);
        foreach ($d['withdrawal_locators'] as $l) {
            self::assertSame(['id', 'purpose', 'kiosk_session_id'], array_keys($l));
        }
        self::assertSame($this->id, collect($d['withdrawal_locators'])->firstWhere('purpose', 'SCREENING')['kiosk_session_id']);
        $this->send($fresh, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        $this->send($fresh, $this->endpoint('assistance'), [])->assertUnprocessable();
    }

    public function test_decline_exhaustion(): void
    {
        $this->context();
        $this->exhaustVisits(0);
        $d = $this->decision;
        unset($d['context_id']);
        $d['accepted'] = false;
        $this->send($this->w, self::BASE."screening/contexts/$this->id/decline", $d)->assertOk();
        self::assertFalse(DB::table('consents')->where('purpose', 'SCREENING')->sole()->accepted);
        self::assertFalse(DB::table('visits')->exists());
    }

    public function test_cancel_exhaustion(): void
    {
        $this->accept();
        $this->exhaustVisits(1);
        $this->send($this->w, $this->endpoint('cancel'), ['context_id' => $this->id, 'reason' => 'SELF_CANCELLED'])->assertOk();
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
    }

    public function test_handover_exhaustion(): void
    {
        $this->accept();
        $path = self::BASE."kiosks/$this->kiosk/close";
        for ($i = 0; $i < 10; $i++) {
            $this->send($this->k, $path, ['confirmed' => true])->assertStatus(409);
        }
        $this->send($this->k, $path, ['confirmed' => true])->assertStatus(429);
        $this->send($this->k, self::BASE."kiosk-sessions/$this->id/handover", ['reason' => 'SESSION_LOST'])->assertOk();
        self::assertSame('CANCELLED', DB::table('visits')->sole()->status);
    }

    public function test_recovery_actor_limit(): void
    {
        $this->accept();
        for ($i = 0; $i < 5; $i++) {
            $this->send($this->w, $this->withdraw(), ['reason' => 'ABANDONED'])->assertStatus(409);
        }
        $this->send($this->w, $this->endpoint('cancel'), ['reason' => 'SELF_CANCELLED', 'context_id' => $this->id])->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->travel(59)->seconds();
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertStatus(429)->assertHeader('Retry-After', '1');
        $this->travel(1)->seconds();
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
    }

    public function test_recovery_ip_limit(): void
    {
        $this->accept();
        $guest = $this->guest();
        $body = ['reason' => 'WITHDRAWN'];
        for ($i = 0; $i < 10; $i++) {
            $this->send($guest, $this->withdraw(), $body, ['HTTP_X_FORWARDED_FOR' => '192.0.2.'.($i + 1)])->assertUnauthorized();
        }
        $this->send($this->w, $this->withdraw(), $body, ['HTTP_X_FORWARDED_FOR' => '192.0.2.91'])->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->send($this->w, self::READ)->assertOk();
        $this->send($this->w, $this->endpoint('assistance'), [])->assertUnprocessable();
        $this->travel(60)->seconds();
        $this->send($this->w, $this->withdraw(), $body)->assertOk();
    }

    public function test_context_limit(): void
    {
        $this->accept();
        $guest = $this->guest();
        for ($i = 0; $i < 30; $i++) {
            $this->send($guest, self::READ, null, ['HTTP_X_FORWARDED_FOR' => '192.0.2.'.($i + 1)])->assertUnauthorized();
        }
        $this->send($this->w, self::READ)->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        $this->travel(60)->seconds();
        $this->send($this->w, self::READ)->assertOk();
    }

    public function test_counter_contention(): void
    {
        $this->accept();
        $peer = $this->peer();
        $hash = hash('sha256', inet_pton('127.0.0.1'));
        $body = ['reason' => 'WITHDRAWN'];
        foreach (['context-ip:'.$hash, 'recovery-ip:'.$hash, 'recovery:'.$this->guardian->id, 'read:'.$this->guardian->id] as $scope) {
            $peer->beginTransaction();
            try {
                $lock = $peer->selectOne('select pg_try_advisory_xact_lock(hashtext(?),hashtext(?)) as held',
                    ['sehati.identity.rate.v1', IdentityRateLimit::PREFIX.'f31:'.$scope]);
                self::assertTrue($lock->held);
                $isWrite = str_starts_with($scope, 'recovery');
                $r = $this->send($this->w, $isWrite ? $this->withdraw() : self::READ, $isWrite ? $body : null)->assertStatus(503);
                self::assertSame(['message'], array_keys($r->json()));
                self::assertNull(DB::table('consents')->where('purpose', 'SCREENING')->sole()->revoked_at);
            } finally {
                $peer->rollBack();
            }
        }
        $this->send($this->w, self::READ)->assertOk();
        $this->send($this->w, $this->withdraw(), $body)->assertOk();
    }

    public function test_recovery_guards(): void
    {
        $this->accept();
        $foreign = $this->login($this->other);
        $this->send($foreign, self::READ)->assertOk()->assertJsonCount(0, 'data.withdrawal_locators');
        $body = ['reason' => 'WITHDRAWN'];
        $this->send($foreign, $this->withdraw(), $body)->assertForbidden();
        $this->send($this->login($this->doctor), $this->withdraw(), $body)->assertForbidden();
        $this->send($this->guest(), $this->withdraw(), $body, ['HTTP_AUTHORIZATION' => 'Bearer '.$this->bearer])->assertUnauthorized();
        foreach ([null, 'wrong'] as $csrf) {
            $this->send($this->w, $this->withdraw(), $body, ['HTTP_X_CSRF_TOKEN' => $csrf])->assertStatus(419);
        }
        $this->send($this->w, $this->withdraw(), '{"reason":"WITHDRAWN","reas\u006fn":"WITHDRAWN"}')->assertStatus(422);
        $this->send($this->w, $this->withdraw(), $body + ['patient_id' => $this->profiles[0]])->assertStatus(422);
        $this->send($this->w, $this->withdraw(), $body)->assertOk();
    }

    public function test_actions(): void
    {
        $this->context();
        $data = $this->send($this->w, self::READ)->assertOk()->json('data');
        self::assertSame(['WITHDRAW_IDENTITY', 'ACCEPT_SCREENING', 'DECLINE_SCREENING', 'ABANDON'], $data['allowed_actions']);
        $this->visit = $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(201)->json('data.visit_id');
        $d = $this->send($this->w, self::READ)->assertOk()->assertJsonMissingPath('data.decision_ref')->json('data');
        self::assertSame(['WITHDRAW_IDENTITY', 'WITHDRAW_SCREENING', 'CANCEL_VISIT', 'APPEND_SYMPTOMS', 'SUBMIT_INITIAL_PROFILE'], $d['allowed_actions']);
        $this->travel(300)->seconds();
        $this->send($this->w, self::READ)->assertOk()->assertJsonPath('data.allowed_actions.4', 'REAUTHENTICATE_HISTORY');
        DB::table('kiosk_service_days')->where('kiosk_id', $this->kiosk)->update(['screening_enabled' => false]);
        $this->send($this->w, self::READ)->assertOk()->assertJsonCount(4, 'data.allowed_actions');
        self::assertSame(1, DB::table('visits')->count());
    }

    public function test_recovered_plan(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $before = DB::table('visits')->sole();
        $rotated = $this->confirm($this->w);
        $this->send($rotated, self::READ)->assertOk()->assertJsonPath('data.bound', false)->assertJsonMissingPath('data.plan');
        $b = $this->login($this->guardian);
        $reply = $this->send($b, self::BASE.'screening/contexts', $this->bindBody($this->id) + ['binding_code' => $this->code($this->id)])->assertOk()->json('data');
        self::assertSame($this->visit, $reply['visit_id']);
        self::assertSame(['WITHDRAW_IDENTITY', 'WITHDRAW_SCREENING', 'CANCEL_VISIT', 'APPEND_SYMPTOMS'], $reply['allowed_actions']);
        self::assertSame(['version' => 'screening-plan-demo-v1', 'required' => ['SBP', 'DBP', 'SPO2', 'PULSE', 'TEMPERATURE', 'WEIGHT', 'HEIGHT'],
            'optional' => [], 'simulated' => true], $reply['plan']);
        self::assertSame(['bound', 'context_id', 'identity_consent_id', 'visit_id', 'status', 'consent_id', 'plan', 'allowed_actions', 'simulated'], array_keys($reply));
        $this->send($b, $this->path())->assertForbidden()->assertJsonPath('code', 'REAUTH_REQUIRED');
        $this->travel(300)->seconds();
        self::assertSame($reply, $this->send($b, self::READ)->assertOk()->json('data'));
        self::assertEquals($before, DB::table('visits')->sole());
        self::assertSame(1, DB::table('patient_health_profiles')->count());
    }

    public function test_plan_failure_closed(): void
    {
        $this->accept();
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $plan = json_decode(DB::table('visits')->sole()->screening_plan, true);
        foreach ([['version' => 'unrecognized'], ['required' => ['SBP']], ['snapshot_id' => -1], ['unexpected' => 'sensitive']] as $bad) {
            DB::table('visits')->where('id', $this->visit)->update(['screening_plan' => json_encode(array_replace($plan, $bad))]);
            $this->send($this->w, self::READ)->assertStatus(409)->assertJsonMissingPath('data.plan');
        }
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
    }

    public function test_uncertain_start(): void
    {
        $this->accept();
        $armed = true;
        DB::listen(function ($q) use (&$armed) {
            if ($armed && str_starts_with($q->sql, 'update "visits"')) {
                $armed = false;
                DB::afterCommit(fn () => throw new \RuntimeException('Injected after start commit'));
            }
        });
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(503);
        self::assertFalse($armed);
        $before = DB::table('visits')->sole();
        $this->send($this->w, self::READ)->assertOk()->assertJsonPath('data.status', 'IN_PROGRESS')->assertJsonPath('data.plan.version', 'screening-plan-demo-v1');
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertStatus(409);
        self::assertEquals($before, DB::table('visits')->sole());
        self::assertSame(1, DB::table('audit_logs')->where('action', 'VISIT_STARTED')->count());
    }

    public function test_consent_scope(): void
    {
        [$browser,$child] = $this->grant();
        $this->send($browser, $this->path($child))->assertOk();
        $guardian = DB::table('consents')->where('purpose', 'GUARDIAN')->sole();
        $this->send($browser, self::BASE.'screening/contexts', $this->bindBody($guardian->kiosk_session_id))->assertForbidden();
        $this->context();
        foreach ([$this->identity['consent_id'], $guardian->id] as $other) {
            $this->send($this->w, self::BASE.'visits', array_replace($this->decision, ['decision_ref' => $other]))->assertForbidden();
        }
        $missing = $this->decision;
        unset($missing['accepted']);
        foreach ([$missing, $this->decision + ['consenter_user_id' => $this->other->id], $this->decision + ['patient_id' => $child]] as $bad) {
            $this->send($this->w, self::BASE.'visits', $bad)->assertStatus(422);
        }
        self::assertFalse(DB::table('visits')->exists());
        $this->visit = $this->send($this->w, self::BASE.'visits', $this->decision)->assertStatus(201)->json('data.visit_id');
        $this->send($this->w, self::BASE.'visits', $this->decision + ['answers' => ['severity' => 'MILD']])->assertStatus(409);
        $this->send($this->w, $this->endpoint('start'), $this->initial() + ['patient_id' => $child])->assertStatus(422);
        $this->send($this->confirm($this->login($this->other)), $this->endpoint('start'), $this->initial())->assertForbidden();
        self::assertFalse(DB::table('visit_symptoms')->exists());
        self::assertFalse(DB::table('patient_health_profiles')->exists());
    }

    public function test_precise_scopes(): void
    {
        $this->context();
        $hash = hash('sha256', inet_pton('127.0.0.1'));
        $limiter = new RateLimiter(Cache::store('database'));
        $hits = fn ($scope) => $limiter->attempts(IdentityRateLimit::PREFIX.$scope.$hash);
        self::assertSame(3, $hits('ip:'));
        self::assertSame(3, $hits('f31:ip:'));
        $this->send($this->w, self::READ)->assertOk();
        $this->send($this->w, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertStatus(409);
        self::assertSame(1, $hits('f31:context-ip:'));
        self::assertSame(1, $hits('f31:recovery-ip:'));
        self::assertSame(3, $hits('f31:ip:'));
        $codePath = self::BASE."kiosk-sessions/$this->id/binding-codes";
        for ($i = 0; $i < 5; $i++) {
            $this->send($this->k, $codePath, ['confirmed' => true])->assertStatus(201);
        }
        $this->send($this->k, $codePath, ['confirmed' => true])->assertStatus(429)->assertHeader('Retry-After', '60');
        $this->travel(59)->seconds();
        $this->send($this->k, $codePath, ['confirmed' => true])->assertStatus(429)->assertHeader('Retry-After', '1');
        $this->travel(1)->seconds();
        $this->send($this->k, $codePath, ['confirmed' => true])->assertStatus(201);
    }

    public function test_authority_changes(): void
    {
        $this->accept();
        $this->send($this->w, self::BASE.'screening/contexts', $this->bindBody((string) Str::uuid()))->assertForbidden();
        $this->send($this->w, $this->endpoint('symptoms'), array_replace($this->revision(0), ['answers' => ['onset_at' => now()->addMinute()->toIso8601String()]]))->assertStatus(422);
        $response = $this->send($this->w, $this->endpoint('symptoms'), $this->revision(0))->assertStatus(201);
        self::assertSame(['revision' => 1, 'simulated' => true], $response->json('data'));
        $event = DB::table('audit_logs')->where('action', 'SYMPTOMS_RECORDED')->sole();
        self::assertSame([$this->guardian->id, $this->id, 'visit_symptom', (string) DB::table('visit_symptoms')->sole()->id],
            [$event->actor_user_id, $event->correlation_id, $event->resource_type, $event->resource_id]);
        self::assertSame(['simulated' => true], json_decode($event->metadata, true));
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $rotated = $this->confirm($this->w);
        $this->send($rotated, $this->withdraw(), ['reason' => 'WITHDRAWN'])->assertOk();
        self::assertSame(1, DB::table('visit_symptoms')->count());
        $this->send($rotated, self::READ)->assertOk()->assertJsonMissingPath('data.plan')->assertJsonPath('data.bound', false);
    }

    public function test_pending_and_cutoff_actions(): void
    {
        $this->accept();
        $changes = self::INITIAL;
        $changes['special_conditions'] = ['fixture'];
        $this->send($this->w, $this->endpoint('start'), array_replace($this->initial(), ['changes' => $changes]))->assertOk()->assertJsonPath('data.status', 'PENDING');
        $this->send($this->w, self::READ)->assertOk()->assertJsonMissingPath('data.plan')->assertJsonCount(4, 'data.allowed_actions');
        $profile = PatientHealthProfile::query()->sole();
        $profile->special_conditions = [];
        self::assertSame(['AGE_UNKNOWN'], VisitCare::plan(null, $profile)['unresolved']);
        $this->send($this->w, $this->endpoint('cancel'), ['reason' => 'SELF_CANCELLED', 'context_id' => $this->id])->assertOk();
        $this->travelTo(Carbon::parse('2026-12-14T11:59:59+07:00'));
        $old = $this->decision;
        $this->context();
        $this->send($this->w,self::BASE.'visits',$old)->assertStatus(409);
        $this->travel(1)->seconds();
        $this->send($this->w,self::READ)->assertOk()->assertJsonPath('data.allowed_actions',['WITHDRAW_IDENTITY', 'DECLINE_SCREENING', 'ABANDON']);
    }
}
