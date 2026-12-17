<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Database\Factories\DoctorProfileFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Support\{ScreeningContention, ScreeningScenario};

final class DoctorWorkflowTest extends ScreeningScenario
{
    use ScreeningContention;

    private User $otherDoctor;

    protected function fixtures(): void
    {
        $this->otherDoctor = User::factory()->create(['role'=>'DOKTER','email'=>'other-doctor@example.test','password'=>$this->password]);
        $this->users[] = $this->otherDoctor->id;
        foreach ([$this->doctor, $this->otherDoctor] as $doctor) {
            DoctorProfileFactory::new()->create(['user_id'=>$doctor->id]);
        }
    }

    private function clinicalVisit(): array
    {
        $this->accept(['answers'=>['danger_signs'=>['unresponsive'=>true]]]);
        DB::table('visits')->where('id',$this->visit)->update(['doctor_user_id'=>$this->doctor->id]);
        return $this->login($this->doctor);
    }

    private function action(array $browser, string $kind, array $body): TestResponse
    {
        return $this->send($browser,self::BASE."doctor/visits/$this->visit/$kind",$body + ['request_id'=>(string)Str::uuid()]);
    }

    private function manual(): array
    {
        return ['assessment'=>'Synthetic assessment','instructions'=>'Synthetic instructions','follow_up'=>'Synthetic follow-up','disposition'=>'DIRECT_ASSESSMENT'];
    }

    public function test_scoped_red_queue_and_review_revisions_leave_ews_untouched(): void
    {
        $doctor = $this->clinicalVisit();
        $initial = DB::table('ews_assessments')->where('visit_id',$this->visit)->get()->toJson();
        $this->send($doctor,self::BASE.'doctor/queue')->assertOk()->assertJsonPath('data.visits.0.level','RED');
        $other = $this->login($this->otherDoctor);
        $read = $this->endpoint('review');
        $this->send($other,$read)->assertForbidden();
        $this->send($other,self::BASE.'doctor/queue')->assertOk()->assertJsonCount(0,'data.visits');
        $this->action($other,'reviews',['action'=>'START','expected_revision'=>0])->assertForbidden();
        $this->action($doctor,'reviews',['action'=>'START','expected_revision'=>0])->assertOk();
        $this->action($doctor,'reviews',['action'=>'SAVE','expected_revision'=>1] + $this->manual())->assertOk();
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.review',null);
        $this->action($doctor,'reviews',['action'=>'FINALIZE','expected_revision'=>1] + $this->manual())->assertStatus(409);
        $command = ['action'=>'FINALIZE','expected_revision'=>2,'request_id'=>(string)Str::uuid()] + $this->manual();
        $id = $this->action($doctor,'reviews',$command)->assertOk()->json('data.id');
        $this->action($doctor,'reviews',$command)->assertOk()->assertJsonPath('data.id',$id);
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.review.instructions','Synthetic instructions')
            ->assertJsonPath('data.prescription',null)->assertDontSee('Synthetic assessment');
        $this->action($doctor,'reviews',['action'=>'CORRECT','expected_revision'=>3,'revision_reason'=>'Synthetic clarification',
            'instructions'=>'Corrected instructions'] + $this->manual())->assertOk()->assertJsonPath('data.revision',4);
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.review.instructions','Corrected instructions');
        self::assertSame('Synthetic instructions',DB::table('doctor_reviews')->where('id',$id)->value('instructions'));
        self::assertSame($initial,DB::table('ews_assessments')->where('visit_id',$this->visit)->get()->toJson());
        self::assertSame(1,DB::table('audit_logs')->where('action','F6_REVIEW_FINALIZE')->count());
        DB::table('consents')->where('visit_id',$this->visit)->where('purpose','SCREENING')
            ->update(['revoked_at'=>now()->toIso8601String()]);
        $this->send($doctor,$read)->assertForbidden();
        $this->send($this->w,$read)->assertForbidden();
        $this->send($doctor,self::BASE.'doctor/queue')->assertOk()->assertJsonCount(0,'data.visits');
    }

    public function test_prescription_confirmation_correction_cancellation_and_referral_audit(): void
    {
        $doctor = $this->clinicalVisit();
        $read = $this->endpoint('review');
        $this->action($doctor,'reviews',['action'=>'START','expected_revision'=>0])->assertOk();
        $review = $this->action($doctor,'reviews',['action'=>'FINALIZE','expected_revision'=>1] + $this->manual())->assertOk()->json('data.id');
        $manual = ['review_id'=>$review,'items'=>[['medication_name'=>'Synthetic item','dosage_text'=>'Synthetic dose','frequency_text'=>'Synthetic frequency']]];
        $draft = $this->action($doctor,'prescriptions',['action'=>'DRAFT'] + $manual)->assertOk()->json('data.id');
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.prescription',null);
        $issue = ['action'=>'ISSUE','prescription_id'=>$draft,'review_id'=>$review,'request_id'=>(string)Str::uuid()];
        $this->action($doctor,'prescriptions',$issue + ['confirmed'=>false])->assertUnprocessable();
        $this->action($this->w,'prescriptions',$issue + ['confirmed'=>true])->assertForbidden();
        $this->action($doctor,'prescriptions',$issue + ['confirmed'=>true])->assertOk();
        $this->action($doctor,'prescriptions',$issue + ['confirmed'=>true])->assertOk();
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.prescription.items.0.medication_name','Synthetic item');
        $next = $this->action($doctor,'prescriptions',['action'=>'CORRECT','prescription_id'=>$draft,'reason'=>'Synthetic correction'] + $manual)
            ->assertOk()->assertJsonPath('data.version',2)->json('data.id');
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.prescription.id',$draft);
        $this->action($doctor,'prescriptions',['action'=>'ISSUE','prescription_id'=>$next,'review_id'=>$review,'confirmed'=>true])->assertOk();
        self::assertSame($draft, DB::table('prescriptions')->where('id',$next)->value('prior_prescription_id'));
        $this->action($doctor,'prescriptions',['action'=>'CANCEL','prescription_id'=>$next,'review_id'=>$review,'reason'=>'Synthetic cancellation'])->assertOk();
        $this->send($this->w,$read)->assertOk()->assertJsonPath('data.prescription',null);
        $referral = ['action'=>'RECORD','reason'=>'Synthetic reason','facility_name'=>'Synthetic facility','request_id'=>(string)Str::uuid()];
        $this->action($this->w,'referrals',$referral)->assertForbidden();
        $ref = $this->action($doctor,'referrals',$referral)->assertOk()->json('data.id');
        $this->action($doctor,'referrals',$referral)->assertOk()->assertJsonPath('data.id',$ref);
        $this->action($doctor,'referrals',['action'=>'RESOLVE','referral_id'=>$ref,'reason'=>'Synthetic resolution'])
            ->assertOk()->assertJsonPath('data.status','RESOLVED');
        self::assertSame(2,DB::table('audit_logs')->where('action','F6_PRESCRIPTION_ISSUE')->count());
        self::assertSame(1,DB::table('audit_logs')->where('action','F6_REFERRAL_RECORD')->count());
    }

    public function test_review_correction_makes_old_draft_stale_without_rebinding(): void
    {
        $doctor = $this->clinicalVisit();
        $this->action($doctor,'reviews',['action'=>'START','expected_revision'=>0])->assertOk();
        $first = $this->action($doctor,'reviews',['action'=>'FINALIZE','expected_revision'=>1] + $this->manual())->assertOk()->json('data.id');
        $items = ['items'=>[['medication_name'=>'Synthetic item','dosage_text'=>'Synthetic dose','frequency_text'=>'Synthetic frequency']]];
        $draft = $this->action($doctor,'prescriptions',['action'=>'DRAFT','review_id'=>$first] + $items)->assertOk()->json('data.id');
        $latest = $this->action($doctor,'reviews',['action'=>'CORRECT','expected_revision'=>2,'revision_reason'=>'Synthetic revision'] + $this->manual())->assertOk()->json('data.id');
        foreach ([$first, $latest] as $review) {
            $this->action($doctor,'prescriptions',['action'=>'ISSUE','prescription_id'=>$draft,
                'review_id'=>$review,'confirmed'=>true])->assertStatus(409);
        }
        self::assertSame($first, DB::table('prescriptions')->where('id',$draft)->value('doctor_review_id'));
        $this->action($doctor,'prescriptions',['action'=>'CANCEL','prescription_id'=>$draft,'review_id'=>$first,
            'reason'=>'Synthetic stale draft cancelled'])->assertOk();
        $this->action($doctor,'prescriptions',['action'=>'DRAFT','review_id'=>$first] + $items)->assertStatus(409);
        $replacement = $this->action($doctor,'prescriptions',['action'=>'DRAFT','review_id'=>$latest] + $items)->assertOk()->json('data.id');
        $this->action($doctor,'prescriptions',['action'=>'ISSUE','prescription_id'=>$replacement,
            'review_id'=>$latest,'confirmed'=>true])->assertOk();
        $third = $this->action($doctor,'reviews',['action'=>'CORRECT','expected_revision'=>3,'revision_reason'=>'Synthetic second revision'] + $this->manual())->assertOk()->json('data.id');
        $this->action($doctor,'prescriptions',['action'=>'CORRECT','prescription_id'=>$replacement,
            'review_id'=>$latest,'reason'=>'Synthetic correction'] + $items)->assertStatus(409);
        $correction = $this->action($doctor,'prescriptions',['action'=>'CORRECT','prescription_id'=>$replacement,
            'review_id'=>$third,'reason'=>'Synthetic correction'] + $items)->assertOk()->json('data.id');
        $this->action($doctor,'prescriptions',['action'=>'CANCEL','prescription_id'=>$correction,'review_id'=>$third,
            'reason'=>'Synthetic correction cancelled'])->assertOk();
        $this->action($doctor,'prescriptions',['action'=>'CANCEL','prescription_id'=>$replacement,'review_id'=>$latest,
            'reason'=>'Synthetic historical issue cancelled'])->assertOk();
        self::assertSame($latest, DB::table('prescriptions')->where('id',$replacement)->value('doctor_review_id'));
        self::assertSame(1, DB::table('audit_logs')->where('action','F6_PRESCRIPTION_ISSUE')->count());
    }

    public static function completionCases(): iterable
    {
        yield 'no prescription intended' => ['none'];
        yield 'draft resolved by cancellation' => ['cancel'];
        yield 'draft resolved by issuance' => ['issue'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('completionCases')]
    public function test_visit_completion_requires_resolving_a_draft_only_when_one_exists(string $resolution): void
    {
        $doctor = $this->clinicalVisit();
        $before = DB::table('ews_assessments')->where('visit_id',$this->visit)->get()->toJson();
        $stamp = now()->toIso8601String();
        DB::table('kiosk_sessions')->where('id',$this->id)->update([
            'closed_at'=>$stamp,'closed_by_user_id'=>$this->kader->id,'close_reason'=>'COMPLETED',
        ]);
        DB::table('visits')->where('id',$this->visit)->update(['status'=>'IN_PROGRESS','started_at'=>$stamp]);
        $this->action($doctor,'reviews',['action'=>'START','expected_revision'=>0])->assertOk();
        $review = $this->action($doctor,'reviews',['action'=>'FINALIZE','expected_revision'=>1] + $this->manual())->assertOk()->json('data.id');
        $items = ['items'=>[['medication_name'=>'Synthetic item','dosage_text'=>'Synthetic dose','frequency_text'=>'Synthetic frequency']]];
        $complete = ['action'=>'COMPLETE_VISIT','expected_revision'=>2];
        if ($resolution !== 'none') {
            $draft = $this->action($doctor,'prescriptions',['action'=>'DRAFT','review_id'=>$review] + $items)->assertOk()->json('data.id');
            $this->action($doctor,'reviews',$complete)->assertStatus(409);
            $command = ['prescription_id'=>$draft,'review_id'=>$review];
            $this->action($doctor,'prescriptions',$command + ($resolution === 'cancel'
                ? ['action'=>'CANCEL','reason'=>'Synthetic cancellation']
                : ['action'=>'ISSUE','confirmed'=>true]))->assertOk();
        }
        $this->action($doctor,'reviews',$complete)->assertOk()->assertJsonPath('data.status','COMPLETED');
        $display = $this->send($this->w,$this->endpoint('review'))->assertOk();
        if ($resolution === 'issue') $display->assertJsonPath('data.prescription.id',$draft);
        else $display->assertJsonPath('data.prescription',null);
        self::assertSame($before, DB::table('ews_assessments')->where('visit_id',$this->visit)->get()->toJson());
    }

    public function test_parallel_review_start_creates_one_revision(): void
    {
        $doctor = $this->clinicalVisit();
        $otherSession = $this->login($this->doctor);
        $uri = "doctor/visits/$this->visit/reviews";
        $body = ['action'=>'START','expected_revision'=>0];
        self::assertSame([200,409], $this->contend('users','id',$this->doctor->id,[
            [$doctor,$uri,$body + ['request_id'=>(string)Str::uuid()]],
            [$otherSession,$uri,$body + ['request_id'=>(string)Str::uuid()]],
        ], verifyQueue:true));
        self::assertSame(1,DB::table('doctor_reviews')->count());
        self::assertSame(1,DB::table('audit_logs')->where('action','F6_REVIEW_START')->count());
    }
}
