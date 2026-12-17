<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Models\{User, Visit, PatientProfile, Kiosk, DoctorReview, Prescription, EwsAssessment, Referral, SynchronizationRecord};
use App\Services\Auth\ResourceScope;
use Database\Factories\{PatientProfileFactory, VisitFactory, KioskFactory, KaderAssignmentFactory, KioskSessionFactory, ConsentFactory, PatientGuardianFactory, DoctorProfileFactory, MeasurementFactory, KioskServiceDayFactory, DoctorAvailabilitySlotFactory, AppointmentFactory};
use Database\Seeders\SeedSafety;
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Support\Str;
use Tests\TestCase;

final class ResourceAuthorizationTest extends TestCase
{
    private bool $started = false;
    private const PASSWORD = 'SyntheticResourceTestPassword123';
    private User $w, $other, $k, $otherK, $d, $otherD;
    private PatientProfile $p, $otherP, $child;
    private Kiosk $kiosk, $otherKiosk;
    private Visit $v, $otherV, $childV;
    private ResourceScope $scope;

    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        foreach (['users','patient_profiles','visits','kiosk_sessions','personal_access_tokens'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), 'Nonempty isolated table: '.$table);
        }
        DB::beginTransaction(); $this->started = true;
        $this->withoutVite(); $this->withCredentials();
        $this->scope = app(ResourceScope::class);
        $this->w = $this->account('WARGA'); $this->other = $this->account('WARGA');
        $this->k = $this->account('KADER'); $this->otherK = $this->account('KADER');
        $this->d = $this->account('DOKTER'); $this->otherD = $this->account('DOKTER');
        foreach ([$this->d,$this->otherD] as $doctor) DoctorProfileFactory::new()->create(['user_id'=>$doctor->id]);
        $this->kiosk = KioskFactory::new()->create(['status'=>'ACTIVE']);
        $this->otherKiosk = KioskFactory::new()->create(['status'=>'ACTIVE']);
        KaderAssignmentFactory::new()->create(['user_id'=>$this->k->id,'kiosk_id'=>$this->kiosk->id]);
        KaderAssignmentFactory::new()->create(['user_id'=>$this->otherK->id,'kiosk_id'=>$this->otherKiosk->id]);
        $this->p = PatientProfileFactory::new()->loginEligible($this->w,PortalLoginFixture::idFor($this->w))->create();
        $this->otherP = PatientProfileFactory::new()->create(['user_id'=>$this->other->id]);
        $this->child = PatientProfileFactory::new()->child()->create();
        $this->v = VisitFactory::new()->create(['patient_profile_id'=>$this->p->id,'kiosk_id'=>$this->kiosk->id,'doctor_user_id'=>$this->d->id]);
        $this->otherV = VisitFactory::new()->create(['patient_profile_id'=>$this->otherP->id,'kiosk_id'=>$this->otherKiosk->id,'doctor_user_id'=>$this->otherD->id]);
        $this->childV = VisitFactory::new()->create(['patient_profile_id'=>$this->child->id,'kiosk_id'=>$this->kiosk->id]);
    }
    protected function tearDown(): void
    {
        try { if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    private function account(string $role): User { return User::factory()->create(['role'=>$role,'password'=>self::PASSWORD]); }
    private function login(User $u): void
    {
        $this->post(PortalLoginFixture::path($u),PortalLoginFixture::payload($u,self::PASSWORD))->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($u);
        $this->withCookie(config('session.cookie'),session()->getId());
    }
    private function allowed(User $u, string $ability, mixed $subject): bool { return Gate::forUser($u)->allows($ability,$subject); }
    private function activeSession(array $overrides = []): \App\Models\KioskSession
    {
        return KioskSessionFactory::new()->create($overrides + ['kiosk_id'=>$this->kiosk->id,'opened_by_user_id'=>$this->k->id,'patient_profile_id'=>$this->p->id,'visit_id'=>$this->v->id,'opened_at'=>now()->subMinute()->toIso8601String()]);
    }
    private function guardian(array $consentOverrides = [], array $grantOverrides = []): array
    {
        $t = now()->subMinutes(2)->toIso8601String();
        $s = $this->activeSession(['patient_profile_id'=>$this->child->id,'visit_id'=>null,'opened_at'=>$t,'closed_at'=>$t,'closed_by_user_id'=>$this->k->id,'close_reason'=>'COMPLETED']);
        $c = ConsentFactory::new()->create($consentOverrides + ['kiosk_session_id'=>$s->id,'actor_user_id'=>$this->k->id,'consenter_user_id'=>$this->w->id,'patient_profile_id'=>$this->child->id,'purpose'=>'GUARDIAN','consenter_capacity'=>'GUARDIAN','decided_at'=>$t]);
        $g = PatientGuardianFactory::new()->create($grantOverrides + ['patient_profile_id'=>$this->child->id,'guardian_user_id'=>$this->w->id,'verified_by_user_id'=>$this->k->id,'consent_id'=>$c->id,'verified_at'=>$t]);
        return [$g,$c];
    }
    private function appointment(): \App\Models\Appointment
    {
        KioskServiceDayFactory::new()->create(['kiosk_id'=>$this->kiosk->id]);
        $slot=DoctorAvailabilitySlotFactory::new()->create(['doctor_user_id'=>$this->d->id]);
        return AppointmentFactory::new()->create(['visit_id'=>$this->v->id,'patient_profile_id'=>$this->p->id,'kiosk_id'=>$this->kiosk->id,'doctor_user_id'=>$this->d->id,'availability_slot_id'=>$slot->id,'booked_by_user_id'=>$this->w->id]);
    }
    private function review(Visit $visit, User $doctor): DoctorReview
    {
        $r = new DoctorReview(); $r->forceFill(['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->id,'revision'=>1,'status'=>'PENDING'])->save(); return $r;
    }
    public function test_warga_scope_and_unowned_patient_are_denied(): void
    {
        $this->assertTrue($this->allowed($this->w,'view',$this->v));
        $this->assertFalse($this->allowed($this->w,'view',$this->otherV));
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $this->assertSame([$this->p->id],$this->scope->patients($this->w)->pluck('id')->all());
        $this->assertSame([$this->v->id],$this->scope->history($this->w)->pluck('id')->all());
        $this->assertFalse($this->allowed(User::factory()->make(['role'=>'WARGA']),'view',$this->childV));
        $this->assertFalse($this->allowed($this->w,'prescribe',$this->v));
    }
    public function test_verified_guardian_and_consent_revocation(): void
    {
        [$g,$c] = $this->guardian();
        $this->assertTrue($this->allowed($this->w,'view',$this->child));
        $this->assertTrue($this->allowed($this->w,'view',$this->childV));
        $this->assertFalse($this->allowed($this->other,'view',$this->childV));
        $this->assertCount(2,$this->scope->history($this->w)->get());
        $c->forceFill(['revoked_at'=>now()])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $c->forceFill(['revoked_at'=>null])->save();
        $g->forceFill(['revoked_at'=>now(),'revocation_reason'=>'Synthetic revocation'])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
    }
    public function test_guardian_consent_for_wrong_giver_or_unaccepted_or_wrong_subject_is_denied(): void
    {
        [$g,$c]=$this->guardian(['consenter_user_id'=>$this->other->id]);
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $c->forceFill(['consenter_user_id'=>$this->w->id,'accepted'=>false])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $c->forceFill(['accepted'=>true,'patient_profile_id'=>$this->otherP->id])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $c->forceFill(['patient_profile_id'=>$this->child->id,'purpose'=>'IDENTITY'])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
        $c->forceFill(['purpose'=>'GUARDIAN','actor_user_id'=>$this->otherK->id])->save();
        $this->assertFalse($this->allowed($this->w,'view',$this->childV));
    }
    public function test_doctor_scope_requires_current_assignment_and_active_profile(): void
    {
        $this->assertTrue($this->allowed($this->d,'review',$this->v));
        $this->assertFalse($this->allowed($this->d,'view',$this->otherV));
        $this->assertFalse($this->allowed($this->d,'view',$this->childV));
        $this->assertTrue($this->allowed($this->d,'viewForVisit',[$this->p,$this->v]));
        $this->assertFalse($this->allowed($this->d,'viewForVisit',[$this->otherP,$this->v]));
        $this->assertFalse($this->allowed($this->d,'view',$this->p));
        $this->assertSame([$this->v->id],$this->scope->history($this->d)->pluck('id')->all());
        DB::table('doctor_profiles')->where('user_id',$this->d->id)->update(['is_active'=>false]);
        $this->assertFalse($this->allowed($this->d,'review',$this->v));
        DB::table('doctor_profiles')->where('user_id',$this->d->id)->update(['is_active'=>true]);
        DB::table('visits')->where('id',$this->v->id)->update(['doctor_user_id'=>$this->otherD->id]);
        $this->assertFalse($this->allowed($this->d,'review',$this->v));
        $this->assertTrue($this->allowed($this->otherD,'review',$this->v));
    }
    public function test_kader_scope_requires_assignment_active_kiosk_and_matching_session(): void
    {
        $this->assertTrue($this->allowed($this->k,'operate',$this->kiosk));
        $this->assertFalse($this->allowed($this->k,'operate',$this->otherKiosk));
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
        $s=$this->activeSession();
        $this->assertTrue($this->allowed($this->k,'manualMeasurement',$this->v));
        $this->assertFalse($this->allowed($this->k,'view',$this->childV));
        $this->assertFalse($this->allowed($this->otherK,'view',$this->v));
        $this->assertFalse($this->allowed($this->k,'review',$this->v));
        $this->assertFalse($this->allowed($this->k,'readReview',$this->v));
        $this->assertSame(0,$this->scope->history($this->k)->count());
        $this->assertTrue($this->scope->activePatientAtKiosk($this->k,$this->p->id,$this->kiosk->id));
        DB::table('kader_assignments')->where('user_id',$this->k->id)->update(['is_active'=>false]);
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
        DB::table('kader_assignments')->where('user_id',$this->k->id)->update(['is_active'=>true]);
        DB::table('kiosks')->where('id',$this->kiosk->id)->update(['status'=>'INACTIVE']);
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
        DB::table('kiosks')->where('id',$this->kiosk->id)->update(['status'=>'ACTIVE']);
        $s->forceFill(['closed_at'=>now(),'closed_by_user_id'=>$this->k->id,'close_reason'=>'COMPLETED'])->save();
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
    }
    public function test_inconsistent_session_patient_and_future_session_do_not_grant_access(): void
    {
        $s=$this->activeSession(['patient_profile_id'=>$this->child->id]);
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
        $s->forceFill(['patient_profile_id'=>$this->p->id,'opened_at'=>now()->addHour()])->save();
        $this->assertFalse($this->allowed($this->k,'view',$this->v));
    }
    public function test_measurement_and_draft_clinical_record_policies(): void
    {
        $m=MeasurementFactory::new()->create(['visit_id'=>$this->v->id,'recorded_by_user_id'=>$this->k->id]);
        $this->assertTrue($this->allowed($this->w,'view',$m));
        $assessment = new EwsAssessment();
        $assessment->forceFill(['visit_id'=>$this->v->id,'revision'=>1,'rule_version'=>'1.0-demo','completeness'=>'INCOMPLETE','evaluation_status'=>'PARTIAL','input_snapshot'=>(object)['rule_evaluations'=>[]],'missing_data'=>['temperature'],'assessed_at'=>now()])->save();
        $sync = new SynchronizationRecord();
        $sync->forceFill(['visit_id'=>$this->v->id,'event_type'=>'measurement','payload_version'=>'1','target_type'=>'measurement','target_id'=>$m->id,'payload_hash'=>hash('sha256','synthetic authorization test'),'original_at'=>now()])->save();
        foreach ([$assessment,$sync] as $record) {
            $this->assertTrue($this->allowed($this->w,'view',$record));
            $this->assertTrue($this->allowed($this->d,'view',$record));
            $this->assertFalse($this->allowed($this->other,'view',$record));
            $this->assertFalse($this->allowed($this->k,'view',$record));
        }
        $this->assertFalse($this->allowed($this->other,'view',$m));
        $this->assertFalse($this->allowed($this->k,'view',$m));
        $this->activeSession(); $this->assertTrue($this->allowed($this->k,'view',$m));
        $r=$this->review($this->v,$this->d);
        $this->assertTrue($this->allowed($this->d,'view',$r));
        $this->assertFalse($this->allowed($this->w,'view',$r));
        $this->assertFalse($this->allowed($this->k,'view',$r));
        $t=now()->toIso8601String();
        $r->forceFill(['status'=>'COMPLETED','started_at'=>$t,'completed_at'=>$t,'instructions'=>'Synthetic test only'])->save();
        $this->assertTrue($this->allowed($this->w,'view',$r));
        $rx=new Prescription(); $rx->forceFill(['visit_id'=>$this->v->id,'doctor_review_id'=>$r->id,'doctor_user_id'=>$this->d->id,'version'=>1,'status'=>'DRAFT','simulated'=>true])->save();
        $this->assertFalse($this->allowed($this->w,'view',$rx));
        $this->assertTrue($this->allowed($this->d,'view',$rx));
        $rx->forceFill(['status'=>'ISSUED','issued_at'=>$t])->save();
        $this->assertTrue($this->allowed($this->w,'view',$rx));
        $this->assertFalse($this->allowed($this->other,'view',$rx));
        $this->assertFalse($this->allowed($this->k,'view',$rx));
        $referral = new Referral();
        $referral->forceFill(['visit_id'=>$this->v->id,'doctor_user_id'=>$this->d->id,'doctor_review_id'=>$r->id,'facility_name'=>'Synthetic facility','reason'=>'Synthetic test','referred_at'=>$t])->save();
        $this->assertTrue($this->allowed($this->w,'view',$referral));
        $this->assertFalse($this->allowed($this->other,'view',$referral));
        $this->assertFalse($this->allowed($this->k,'view',$referral));
    }
    public function test_appointment_scope_requires_both_doctor_assignment_and_patient(): void
    {
        $a=$this->appointment();
        $this->assertTrue($this->allowed($this->w,'session',$a));
        $this->assertTrue($this->allowed($this->d,'session',$a));
        $this->assertFalse($this->allowed($this->other,'session',$a));
        $this->assertFalse($this->allowed($this->otherD,'session',$a));
        $this->assertFalse($this->allowed($this->k,'session',$a));
        DB::table('visits')->where('id',$this->v->id)->update(['doctor_user_id'=>$this->otherD->id]);
        $this->assertFalse($this->allowed($this->d,'session',$a));
        $this->assertFalse($this->allowed($this->otherD,'session',$a));
    }
    public function test_warga_http_idor_and_role_spoofing(): void
    {
        $this->login($this->w);
        foreach (['measurements','ews','review','sync','validation'] as $suffix) {
            $response = $this->getJson('/api/v1/visits/'.$this->v->id.'/'.$suffix);
            if (in_array($suffix, ['measurements','validation','ews'], true)) {
                $response->assertUnauthorized()->assertJsonMissingPath('data');
            } elseif ($suffix === 'review') {
                $response->assertForbidden()->assertJsonMissingPath('data');
            } else {
                $response->assertStatus(501)->assertJsonPath('implemented',false);
            }
            $this->getJson('/api/v1/visits/'.$this->otherV->id.'/'.$suffix.'?role=DOKTER&user_id='.$this->other->id)->assertForbidden();
        }
        $this->getJson('/api/v1/visits/'.Str::uuid().'/ews')->assertForbidden();
        $this->getJson('/api/v1/visits/not-a-uuid/ews')->assertNotFound();
        $this->postJson('/api/v1/visits/'.$this->v->id.'/manual-measurements', ['role'=>'KADER'])->assertForbidden();
        $this->postJson('/api/v1/doctor/visits/'.$this->v->id.'/prescriptions', ['role'=>'DOKTER'])->assertForbidden();
        $this->postJson('/api/v1/visits',['patient_id'=>$this->p->id,'kiosk_id'=>$this->kiosk->id])->assertStatus(401);
        $this->postJson('/api/v1/visits',['patient_id'=>$this->otherP->id,'kiosk_id'=>$this->kiosk->id])->assertStatus(401);
        $this->postJson('/api/v1/appointments',['visit_id'=>$this->v->id,'slot_id'=>1])->assertStatus(409);
        $this->postJson('/api/v1/appointments',['visit_id'=>$this->otherV->id,'slot_id'=>1])->assertForbidden();
        $this->postJson('/api/v1/appointments',['visit_id'=>'bad'])->assertUnprocessable();
    }
    public function test_kader_http_scope_rechecked_after_session_close(): void
    {
        $s=$this->activeSession(); $this->login($this->k);
        $this->postJson('/api/v1/visits/'.$this->v->id.'/manual-measurements')->assertUnprocessable();
        $this->postJson('/api/v1/visits/'.$this->otherV->id.'/manual-measurements')->assertForbidden();
        $this->get('/api/v1/kiosks/'.$this->kiosk->id.'/assistance', ['Accept'=>'application/json'])->assertUnauthorized();
        $this->get('/api/v1/kiosks/'.$this->otherKiosk->id.'/assistance', ['Accept'=>'application/json'])->assertForbidden();
        $this->getJson('/api/v1/visits/'.$this->v->id.'/review')->assertForbidden();
        $s->forceFill(['closed_at'=>now(),'closed_by_user_id'=>$this->k->id,'close_reason'=>'COMPLETED'])->save();
        $this->postJson('/api/v1/visits/'.$this->v->id.'/manual-measurements')->assertForbidden();
        $this->getJson('/api/v1/visits/'.$this->v->id.'/ews')->assertForbidden();
    }
    public function test_doctor_http_scope_and_cross_visit_review_reference(): void
    {
        $r=$this->review($this->v,$this->d); $otherR=$this->review($this->otherV,$this->otherD);
        $a=$this->appointment(); $this->login($this->d);
        $this->postJson('/api/v1/doctor/visits/'.$this->v->id.'/reviews')->assertUnprocessable();
        $this->postJson('/api/v1/doctor/visits/'.$this->otherV->id.'/reviews')->assertForbidden();
        $this->postJson('/api/v1/doctor/visits/'.$this->v->id.'/prescriptions',['review_id'=>$r->id])->assertUnprocessable();
        $this->postJson('/api/v1/doctor/visits/'.$this->v->id.'/prescriptions',['review_id'=>$otherR->id])->assertForbidden();
        $this->getJson('/api/v1/appointments/'.$a->id.'/session')->assertOk()->assertJsonPath('data.appointment_id',$a->id);
        $this->getJson('/api/v1/appointments/'.Str::uuid().'/session')->assertForbidden();
        $this->getJson('/api/v1/doctor/queue')->assertOk()->assertJsonPath('data.total',0);
        $this->assertSame(0,DB::table('prescriptions')->count());
    }
    public function test_guest_and_undefined_abilities_are_denied(): void
    {
        $this->getJson('/api/v1/visits/'.$this->v->id.'/ews')->assertUnauthorized();
        $this->assertFalse($this->allowed($this->d,'delete',$this->v));
        $this->assertFalse($this->allowed($this->w,'update',$this->p));
        $this->assertFalse($this->allowed($this->d,'operate',$this->kiosk));
        $this->assertFalse($this->allowed($this->w,'review',$this->v));
        $this->assertFalse($this->allowed($this->k,'prescribe',$this->v));
    }
}
