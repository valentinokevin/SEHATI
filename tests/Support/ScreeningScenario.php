<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\Screening\Routine;

abstract class ScreeningScenario extends PatientScenario
{
    protected const BASE = '/api/v1/';

    protected const INITIAL = ['is_pregnant' => false, 'is_postpartum' => false, 'special_conditions' => []];

    protected array $w;

    protected array $k;

    protected array $identity;

    protected array $decision;

    protected string $id;

    protected string $visit;

    protected function begin(): void
    {
        $this->k = $this->login($this->kader);
        $this->w = $this->confirm($this->login($this->guardian));
    }

    protected function reserve(int $kid): array
    {
        return ['kiosk_id' => $kid, 'mode' => 'WARGA_SELF', 'subject_ref' => 'P01', 'participant_user_id' => $this->guardian->id];
    }

    protected function verifySelf(array $staff, array $self, int $kid): array
    {
        $prefix = self::BASE.'identity/';
        $m = $this->send($staff, $prefix.'contexts', $this->reserve($kid))->assertStatus(201)->json('data');
        $id = $m['context_id'];
        $c = $this->send($self, $prefix.'consents', ['context_id' => $id, 'handoff_token' => $m['handoff_token'], 'accepted' => true, 'policy_version' => 'identity-demo-v1'])->assertStatus(201)->json('data.consent_id');
        $v = $this->send($self, $prefix.'verifications', ['context_id' => $id, 'consent_id' => $c, 'fixture_id' => 'P01_OK'])->assertStatus(201)->json('data.verification_id');

        return ['context_id' => $id, 'consent_id' => $c, 'verification_id' => $v];
    }

    protected function source(): void
    {
        $this->begin();
        $this->identity = $this->verifySelf($this->k, $this->w, $this->kiosk);
        $mask = $this->send($this->w, self::BASE.'identity/patients/resolve', $this->identity)->assertOk()->json('data.masked_profile');
        self::assertSame(['patient_id', 'name_initials', 'birth_year', 'sex'], array_keys($mask));
        self::assertSame($this->profiles[0], $mask['patient_id']);
        $this->send($this->w, self::BASE.'identity/patients/confirm', $this->identity + ['patient_id' => $mask['patient_id'], 'confirmed' => true])->assertOk();
    }

    protected function bindBody(string $id): array
    {
        return ['context_id' => $id, 'confirmed' => true];
    }

    protected function context(): void
    {
        $this->source();
        $d = $this->send($this->w, self::BASE.'screening/contexts', $this->bindBody($this->identity['context_id']))->assertOk()
            ->assertJsonPath('data.notice', Routine::NOTICE)->assertJsonPath('data.policy_version', 'screening-demo-v1')->json('data');
        $this->id = $d['context_id'];
        self::assertNotSame($this->identity['context_id'], $this->id);
        $this->decision = ['context_id' => $this->id, 'decision_ref' => $d['decision_ref'], 'accepted' => true, 'policy_version' => 'screening-demo-v1'];
    }

    protected function accept(array $extra = []): void
    {
        $this->context();
        $this->visit = $this->send($this->w, self::BASE.'visits', $this->decision + $extra)->assertStatus(201)->assertJsonPath('data.status', 'PENDING')->json('data.visit_id');
    }

    protected function endpoint(string $action): string
    {
        return self::BASE.'visits/'.$this->visit.'/'.$action;
    }

    protected function initial(): array
    {
        return ['context_id' => $this->id, 'expected_version' => 0, 'changes' => self::INITIAL];
    }

    protected function code(string $id): string
    {
        return $this->send($this->k, self::BASE."kiosk-sessions/$id/binding-codes", ['confirmed' => true])->assertStatus(201)->json('data.binding_code');
    }

    protected function withdraw(): string
    {
        return self::BASE."screening/contexts/$this->id/withdraw";
    }

    protected function revision(int $n): array
    {
        return ['context_id' => $this->id, 'expected_revision' => $n, 'answers' => ['severity' => null, 'symptoms' => ['cold_sweat' => false]]];
    }
}
