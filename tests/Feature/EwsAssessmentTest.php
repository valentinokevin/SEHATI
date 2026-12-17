<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\Support\{MeasurementScenario, ScreeningContention};

final class EwsAssessmentTest extends MeasurementScenario
{
    use ScreeningContention;

    private const NORMAL = [
        'danger_signs' => ['reported_danger_signs'=>false, 'unresponsive'=>false, 'severe_breathing_difficulty'=>false,
            'central_cyanosis'=>false, 'active_seizure'=>false, 'heavy_bleeding'=>false, 'acute_chest_pain'=>false,
            'acute_abdominal_pain'=>false, 'persistent_severe_headache'=>false, 'vision_changes'=>false],
        'symptoms' => ['unexplained_complaint'=>false, 'unaddressed_control'=>false, 'no_individual_oxygen_target_reported'=>true],
        'condition_change' => 'UNCHANGED',
    ];

    public function test_early_red_and_cf12_are_immutable_across_later_evidence(): void
    {
        $this->accept(['answers' => ['danger_signs' => ['unresponsive' => true]]]);
        $early = $this->send($this->w, $this->endpoint('ews'))->assertOk()
            ->assertJsonPath('data.level','RED')->assertJsonPath('data.evaluation_status','PARTIAL')->json('data');
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $attempt = $this->open('BLOOD_PRESSURE');
        $pair = ['acquisition_id'=>$attempt,'retry_attempt_id'=>$attempt];
        $this->submit($this->sample('systolic', ['value'=>148] + $pair))->assertCreated();
        $this->send($this->w, $this->endpoint('ews'))->assertOk()->assertJsonPath('data.data_quality.SBP','invalid');
        $this->submit($this->sample('diastolic', ['value'=>95] + $pair))->assertCreated();
        $latest = $this->send($this->w, $this->endpoint('ews'))->assertOk()->assertJsonPath('data.level','RED')->json('data');
        $findings = array_column($latest['findings'], null, 'rule_id');
        self::assertTrue($findings['EWS-36-02']['local_match']);
        self::assertFalse($findings['EWS-36-02']['eligible']);
        self::assertFalse($findings['EWS-36-02']['guard_satisfied']);
        $count = DB::table('ews_assessments')->count();
        $this->send($this->w, $this->endpoint('ews').'?revision='.$early['revision'])->assertOk()
            ->assertJsonPath('data.assessment_id',$early['assessment_id'])->assertJsonPath('data.is_current',false);
        self::assertSame($count, DB::table('ews_assessments')->count());
    }

    public function test_legacy_invalid_pair_suppresses_a_red_component(): void
    {
        $this->ready();
        $sys = $this->sample('systolic', ['value'=>190]);
        $this->submit($sys)->assertCreated();
        $this->send($this->w, $this->endpoint('ews'))->assertOk()->assertJsonPath('data.level',null)
            ->assertJsonPath('data.data_quality.SBP','incomplete_acquisition');
        $n = DB::table('ews_assessments')->count();
        $this->submit($sys)->assertOk();
        self::assertSame($n, DB::table('ews_assessments')->count());
        $this->submit($this->sample('diastolic', ['value'=>76,'acquisition_id'=>$sys['acquisition_id']]))->assertCreated();
        $this->send($this->w, $this->endpoint('ews'))->assertOk()->assertJsonPath('data.level','RED');
    }

    public static function boundaries(): iterable
    {
        yield '118-76 with scoped evidence' => [118, 'GREEN'];
        yield '120-80 boundary' => [120, 'YELLOW'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('boundaries')]
    public function test_adult_green_requires_scoped_confirmations_and_boundary_is_yellow(int $systolic, string $expected): void
    {
        $this->accept(['answers'=>self::NORMAL]);
        $this->send($this->w, $this->endpoint('start'), $this->initial())->assertOk();
        $this->acquire('BLOOD_PRESSURE',['systolic'=>$systolic,'diastolic'=>$systolic === 118 ? 76 : 80]);
        $this->acquire('PULSE_OXIMETER',['spo2'=>98,'pulse'=>78]);
        $this->acquire('temperature',['temperature'=>36.5]);
        $this->acquire('weight',['weight'=>55]);
        $this->acquire('height',['height'=>158]);
        $data = $this->send($this->k, $this->endpoint('ews'))->assertOk()->json('data');
        $observations = [];
        foreach ($data['confirmation_scopes'] as $name => $scope) {
            $observations[$name] = ['scope'=>$scope,'value'=>!in_array($name,['staff_concern','urgent_observation'],true)];
        }
        self::assertNotSame('GREEN',$data['level']);
        $body = ['expected_revision'=>$data['revision'],'observations'=>$observations];
        $post = $this->endpoint('ews/confirmations');
        $this->send($this->w,$post,$body)->assertForbidden();
        $this->send($this->k,$post,$body)->assertOk()->assertJsonPath('data.level',$expected);
        $this->send($this->k,$post,$body)->assertStatus(409);
        $result = $this->send($this->w,$this->endpoint('ews'))->assertOk()->assertJsonPath('data.level',$expected)->json('data');
        self::assertArrayNotHasKey('confirmation_scopes',$result);
        if ($expected === 'YELLOW') {
            self::assertContains('EWS-36-02',array_column($result['findings'],'rule_id'));
            return;
        }
        $revision = $this->revision(1);
        $revision['answers'] = self::NORMAL;
        $revision['answers']['symptoms']['cold_sweat'] = true;
        $revision['answers']['danger_signs']['cold_sweat'] = false;
        $this->send($this->w,$this->endpoint('symptoms'),$revision)->assertCreated();
        $this->send($this->w,$this->endpoint('ews'))->assertOk()->assertJsonPath('data.level',null);
        $new = $this->send($this->k,$this->endpoint('ews'))->assertOk()->json('data');
        self::assertSame($data['confirmation_scopes']['suitable_probe'],$new['confirmation_scopes']['suitable_probe']);
        self::assertNotSame($data['confirmation_scopes']['suitable_oxygen_profile'],$new['confirmation_scopes']['suitable_oxygen_profile']);
        $this->send($this->k,$post,['expected_revision'=>$new['revision'],
            'observations'=>['suitable_oxygen_profile'=>$observations['suitable_oxygen_profile']]])->assertStatus(409);
        foreach ($observations as $name => &$observation) {
            $observation['scope'] = $new['confirmation_scopes'][$name];
        }
        unset($observation);
        $this->send($this->k,$post,['expected_revision'=>$new['revision'],'observations'=>$observations])->assertOk()
            ->assertJsonPath('data.level',null)->assertJsonPath('data.completeness','INCOMPLETE')
            ->assertJsonFragment(['fact'=>'cold_sweat','reason'=>'conflicting_danger_evidence']);
    }

    public static function dangerEvidence(): iterable
    {
        yield 'chest positive symptom, negative danger' => ['acute_chest_pain', true, false, true, true];
        yield 'abdominal negative symptom, positive danger' => ['acute_abdominal_pain', false, true, true, true];
        yield 'positive symptom, unknown danger' => ['acute_chest_pain', true, null, true, false];
        yield 'unknown symptom, positive danger' => ['acute_abdominal_pain', null, true, true, false];
        yield 'negative symptom, unknown danger' => ['acute_chest_pain', false, null, null, false];
        yield 'both positive' => ['acute_chest_pain', true, true, true, false];
        yield 'both negative' => ['acute_abdominal_pain', false, false, false, false];
        yield 'both unknown' => ['acute_abdominal_pain', null, null, null, false];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('dangerEvidence')]
    public function test_over_fifty_danger_answers_survive_conflicts_before_measurement(
        string $field, ?bool $symptom, ?bool $danger, ?bool $resolved, bool $conflict
    ): void {
        $other = $field === 'acute_chest_pain' ? 'acute_abdominal_pain' : 'acute_chest_pain';
        $this->accept(['answers' => [
            'symptoms' => [$field => $symptom, $other => false],
            'danger_signs' => [$field => $danger, $other => false],
        ]]);
        $record = DB::table('ews_assessments')->where('visit_id',$this->visit)->sole();
        $snapshot = json_decode($record->input_snapshot, true, 32, JSON_THROW_ON_ERROR);
        self::assertSame($resolved, $snapshot['reported_facts'][$field]);
        self::assertSame($conflict ? ['symptoms'=>$symptom,'danger_signs'=>$danger] : null,
            $snapshot['danger_conflicts'][$field] ?? null);
        self::assertSame($resolved === true ? 'match' : ($resolved === null ? 'not_evaluable' : 'no_match'),
            $snapshot['rules']['EWS-37-05']['outcome']);
        $this->send($this->w,$this->endpoint('ews'))->assertOk()
            ->assertJsonPath('data.level', $resolved === true ? 'RED' : null)
            ->assertJsonPath('data.completeness','INCOMPLETE');
    }

    public function test_existing_contradictory_symptom_row_is_preserved_on_start(): void
    {
        $this->accept();
        $stamp = now()->toIso8601String();
        DB::table('visit_symptoms')->insert([
            'visit_id'=>$this->visit,'revision'=>1,'recorded_by_user_id'=>$this->guardian->id,
            'symptoms'=>'{"acute_abdominal_pain":true}','danger_signs'=>'{"acute_abdominal_pain":false}',
            'observed_at'=>$stamp,'created_at'=>$stamp,
        ]);
        $this->send($this->w,$this->endpoint('start'),$this->initial())->assertOk();
        $this->send($this->w,$this->endpoint('ews'))->assertOk()->assertJsonPath('data.level','RED')
            ->assertJsonFragment(['fact'=>'acute_abdominal_pain','reason'=>'conflicting_danger_evidence']);
    }

    public function test_concurrent_pair_creates_one_red_revision_and_preserves_uniqueness(): void
    {
        $this->ready(true);
        $id = $this->open('BLOOD_PRESSURE');
        $pair = ['acquisition_id'=>$id, 'retry_attempt_id'=>$id];
        $first = $this->sample('systolic', ['value'=>180] + $pair);
        $second = $this->sample('diastolic', ['value'=>76] + $pair);
        $device = ['bearer'=>$this->secondKey];
        $statuses = $this->contend('kiosks','id',$this->kiosk, [
            [$device,'iot/measurements',$first],
            [$device,'iot/measurements',$second],
        ]);
        self::assertSame([201,201],$statuses);
        self::assertSame(1,DB::table('ews_assessments')->where('visit_id',$this->visit)->where('level','RED')->count());
        self::assertSame([1,2,3], DB::table('ews_assessments')->where('visit_id',$this->visit)->orderBy('revision')->pluck('revision')->all());
    }

    public function test_assessment_write_failure_rolls_back_routine_mutation_but_assistance_remains_available(): void
    {
        $this->accept();
        DB::listen(static function ($query): void {
            if (str_starts_with($query->sql, 'insert into "audit_logs"')
                && in_array('EWS_ASSESSMENT_RECORDED', $query->bindings, true)) {
                throw new \RuntimeException('Synthetic assessment audit failure');
            }
        });
        $command = ['context_id'=>$this->id,'expected_revision'=>0,'answers'=>['danger_signs'=>['unresponsive'=>true]]];
        $this->send($this->w,$this->endpoint('symptoms'),$command)->assertStatus(503);
        self::assertSame(0,DB::table('visit_symptoms')->where('visit_id',$this->visit)->count());
        self::assertSame(0,DB::table('ews_assessments')->where('visit_id',$this->visit)->count());
        self::assertSame(0,DB::table('ews_findings')->count());
        self::assertSame(0,DB::table('audit_logs')->where('action','EWS_ASSESSMENT_RECORDED')->count());
        $this->send($this->w,$this->endpoint('assistance'),[
            'request_id'=>(string) Str::uuid(),'reason'=>'REQUEST_KADER',
        ])->assertOk();
        self::assertSame(1,DB::table('assistance_requests')->where('visit_id',$this->visit)->count());
    }

    public function test_exhaustion_assistance_survives_assessment_failure_and_hides_stale_result(): void
    {
        $this->ready(true);
        $last = 'temperature';
        config(['measurement_retry.max_attempts'=>1]);
        $attempt = $this->open($last);
        DB::listen(static function ($query): void {
            if (str_starts_with($query->sql, 'insert into "ews_assessments"')) {
                throw new \RuntimeException('Synthetic assessment persistence failure');
            }
        });
        $this->submit($this->sample('temperature', [
            'retry_attempt_id'=>$attempt, 'quality'=>'RETRY_REQUIRED', 'value'=>null, 'error_code'=>'DEVICE_ERROR',
        ]))->assertCreated();
        self::assertSame('UNAVAILABLE',DB::table('measurements')->where('visit_id',$this->visit)->where('quality','UNAVAILABLE')->value('quality'));
        self::assertSame(1,DB::table('assistance_requests')->where('visit_id',$this->visit)->count());
        $this->send($this->w,$this->endpoint('ews'))->assertOk()->assertJsonPath('data.level',null)
            ->assertJsonPath('data.missing_data.0.reason','assessment_unavailable');
    }

    private function open(string $group): string
    {
        return $this->send($this->w,$this->endpoint('measurement-attempts'), [
            'request_id'=>(string) Str::uuid(),'group'=>$group,'device_id'=>$this->gateway,
        ])->assertOk()->json('data.attempt_id');
    }

    private function acquire(string $group, array $values): void
    {
        $attempt = $this->open($group);
        foreach ($values as $parameter => $value) {
            $pair = count($values) === 2 ? ['acquisition_id'=>$attempt] : [];
            $this->submit($this->sample($parameter, ['value'=>$value,'retry_attempt_id'=>$attempt] + $pair))->assertCreated();
        }
    }
}
