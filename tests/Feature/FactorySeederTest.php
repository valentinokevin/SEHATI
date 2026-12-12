<?php
declare(strict_types=1);
namespace Tests\Feature;
use App\Enums\{MeasurementQuality, Role};
use App\Models\{Device, Kiosk, Measurement, PatientHealthProfile, PatientProfile, User, Visit};
use Database\Factories\{AppointmentFactory, ConsentFactory, DeviceFactory, DoctorAvailabilitySlotFactory, DoctorProfileFactory, KaderAssignmentFactory, KioskFactory, KioskServiceDayFactory, KioskSessionFactory, MeasurementFactory, PatientGuardianFactory, PatientHealthProfileFactory, PatientProfileFactory, UserFactory, VisitFactory};
use Database\Seeders\{DatabaseSeeder, ScenarioFixtureSeeder, SeedSafety};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class FactorySeederTest extends TestCase
{
    private bool $started = false;
    private const TABLES = ['users','password_reset_tokens','sessions','cache','cache_locks','personal_access_tokens','patient_profiles','identity_verifications','patient_guardians','patient_health_profiles','kiosks','kader_assignments','devices','kiosk_sessions','visits','consents','visit_symptoms','measurements','ews_assessments','ews_findings','assistance_requests','doctor_profiles','kiosk_service_days','doctor_availability_slots','appointments','consultation_records','doctor_reviews','prescriptions','prescription_items','referrals','synchronization_records','audit_logs'];
    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        foreach (self::TABLES as $table) $this->assertSame(0, DB::table($table)->count(), 'Nonempty isolated table: '.$table);
        DB::beginTransaction(); $this->started = true;
    }
    protected function tearDown(): void
    {
        try { if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    public function test_targeted_factories_persist_explicit_synthetic_graph(): void
    {
        $w = UserFactory::new()->warga()->create();
        $k = UserFactory::new()->kader()->create();
        $d = UserFactory::new()->dokter()->create();
        $this->assertSame(Role::WARGA,$w->role); $this->assertSame(Role::KADER,$k->role); $this->assertSame(Role::DOKTER,$d->role);
        foreach ([$w,$k,$d] as $u) $this->assertStringEndsWith('@example.test',$u->email);
        $doctor = DoctorProfileFactory::new()->create(['user_id'=>$d->id]);
        $kiosk = KioskFactory::new()->create();
        $assignment = KaderAssignmentFactory::new()->create(['user_id'=>$k->id,'kiosk_id'=>$kiosk->id]);
        $device = DeviceFactory::new()->create(['kiosk_id'=>$kiosk->id]);
        $patient = PatientProfileFactory::new()->create(['user_id'=>$w->id]);
        $child = PatientProfileFactory::new()->child()->create();
        $health = PatientHealthProfileFactory::new()->create(['patient_profile_id'=>$patient->id,'recorded_by_user_id'=>$k->id]);
        $visit = VisitFactory::new()->create(['patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'patient_health_profile_id'=>$health->id]);
        $session = KioskSessionFactory::new()->create(['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$k->id,'patient_profile_id'=>$child->id,'closed_at'=>'2026-10-08T01:20:00+00:00','closed_by_user_id'=>$k->id,'close_reason'=>'COMPLETED']);
        $consent = ConsentFactory::new()->create(['kiosk_session_id'=>$session->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'patient_profile_id'=>$child->id,'purpose'=>'GUARDIAN','consenter_capacity'=>'GUARDIAN']);
        $guardian = PatientGuardianFactory::new()->create(['patient_profile_id'=>$child->id,'guardian_user_id'=>$w->id,'verified_by_user_id'=>$k->id,'consent_id'=>$consent->id]);
        $measurement = MeasurementFactory::new()->create(['visit_id'=>$visit->id,'recorded_by_user_id'=>$k->id]);
        $missing = MeasurementFactory::new()->unavailable()->create(['visit_id'=>$visit->id,'recorded_by_user_id'=>$k->id,'prior_event_id'=>$measurement->id]);
        $day = KioskServiceDayFactory::new()->create(['kiosk_id'=>$kiosk->id]);
        $slot = DoctorAvailabilitySlotFactory::new()->create(['doctor_user_id'=>$doctor->user_id]);
        $appointment = AppointmentFactory::new()->create(['visit_id'=>$visit->id,'patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'availability_slot_id'=>$slot->id,'booked_by_user_id'=>$w->id]);
        foreach ([$doctor,$kiosk,$assignment,$device,$patient,$child,$health,$visit,$session,$consent,$guardian,$measurement,$missing,$day,$slot,$appointment] as $r) $this->assertNotNull($r->fresh());
        $this->assertNull($child->fresh()->user_id);
        $this->assertSame($w->id,$guardian->fresh()->guardian_user_id);
        $this->assertFalse($device->fresh()->is_authorized);
        $this->assertSame('96.0000',$measurement->fresh()->value);
        $this->assertNull($missing->fresh()->value);
        $this->assertSame(MeasurementQuality::UNAVAILABLE,$missing->fresh()->quality);
        $this->assertSame($day->id,$appointment->fresh()->serviceDayQuery()->sole()->id);
        $this->assertSame($patient->id,$appointment->fresh()->patientProfile->id);
        $this->assertSame(0,DB::table('ews_assessments')->count());
        $this->assertSame(0,DB::table('personal_access_tokens')->count());
    }
    public function test_approved_fixture_catalog_preserves_missing_values_and_expected_labels(): void
    {
        [$source,$manifest] = ScenarioFixtureSeeder::catalog();
        [$p01,$p02,$p03] = $source['fixtures'];
        $this->assertSame(['YELLOW','GREEN','RED'],array_column($source['fixtures'],'expected_level'));
        $this->assertSame('1968-05-12',$p01['birth_date']);
        $this->assertSame(118,$p02['measurements']['systolic']);
        $this->assertSame(76,$p02['measurements']['diastolic']);
        $this->assertArrayNotHasKey('birth_date',$p02);
        $this->assertArrayNotHasKey('birth_date',$p03);
        $this->assertNull($p03['measurements']['temperature']);
        $ids=[];
        foreach ($manifest['scenarios'] as $m) {
            $ids=array_merge($ids,[$m['patient_id'],$m['visit_id'],$m['session_id'],$m['consent_id']],array_values($m['events']),array_values($m['acquisitions']));
        }
        $this->assertCount(48,$ids);
        $this->assertCount(48,array_unique($ids));
        foreach ($ids as $id) $this->assertTrue(Str::isUuid($id));
    }
    public function test_account_and_scenario_seeders_are_idempotent_and_preserve_exact_inputs(): void
    {
        $password = Str::random(32);
        config(['sehati.demo_password'=>$password]);
        (new DatabaseSeeder())->run();
        $this->assertSame(3, User::count());
        $original = User::where('email','warga@example.test')->firstOrFail();
        $hash = $original->getRawOriginal('password');
        $this->assertTrue(Hash::check($password,$hash));
        (new ScenarioFixtureSeeder())->run();
        $expected=['users'=>5,'doctor_profiles'=>1,'kiosks'=>1,'kader_assignments'=>1,'devices'=>5,'kiosk_service_days'=>1,'doctor_availability_slots'=>6,'patient_profiles'=>3,'patient_health_profiles'=>3,'visits'=>3,'kiosk_sessions'=>3,'consents'=>3,'visit_symptoms'=>3,'measurements'=>21];
        foreach (self::TABLES as $t) $this->assertSame($expected[$t]??0, DB::table($t)->count(),$t);
        [$source,$manifest] = ScenarioFixtureSeeder::catalog();
        foreach ($source['fixtures'] as $f) {
            $m = $manifest['scenarios'][$f['key']];
            $patient = PatientProfile::findOrFail($m['patient_id']);
            $visit = Visit::findOrFail($m['visit_id']);
            $this->assertSame($f['name'],$patient->name);
            $this->assertSame($f['birth_date']??null,$patient->birth_date?->toDateString());
            $this->assertSame($f['sex'],$patient->sex);
            $this->assertSame($patient->id,$visit->patient_profile_id);
            $this->assertSame($f['age_years']??null,$visit->screening_plan->age_years_fixture);
            $this->assertNull($visit->patientHealthProfile->routine_medications);
            $this->assertNull($visit->patientHealthProfile->allergies);
            foreach ($f['measurements'] as $parameter=>$value) {
                $event = Measurement::findOrFail($m['events'][$parameter]);
                $this->assertSame($visit->id,$event->visit_id);
                $this->assertSame($parameter,$event->parameter);
                $this->assertSame($value===null?null:number_format((float)$value,4,'.',''),$event->value);
                $this->assertSame(ScenarioFixtureSeeder::UNITS[$parameter],$event->unit);
                $this->assertSame($value===null?MeasurementQuality::UNAVAILABLE:MeasurementQuality::VALID,$event->quality);
                $this->assertFalse($event->device->is_authorized);
            }
            $this->assertSame(0,$visit->ewsAssessments()->count());
        }
        $this->assertSame(0,DB::table('kiosk_sessions')->whereNull('closed_at')->count());
        $this->assertSame(0,DB::table('personal_access_tokens')->count());
        $this->assertSame(0,DB::table('assistance_requests')->count());
        $this->assertSame(0,DB::table('synchronization_records')->count());
        // Compare full rows (not merely counts) after a second invocation, including timestamps and passwords.
        $before=$this->snapshot();
        config(['sehati.demo_password'=>Str::random(32)]);
        (new ScenarioFixtureSeeder())->run();
        (new DatabaseSeeder())->run();
        $this->assertSame($before,$this->snapshot());
        $this->assertSame($hash,$original->fresh()->getRawOriginal('password'));
    }
    private function snapshot(): array
    {
        $out=[];
        foreach (self::TABLES as $t) {
            // Sort row JSON rather than assume any physical row order. Never print password hashes.
            $rows=DB::table($t)->get()->map(fn($r)=>json_encode($r,JSON_THROW_ON_ERROR))->all();
            sort($rows); $out[$t]=hash('sha256',json_encode($rows,JSON_THROW_ON_ERROR));
        }
        return $out;
    }
    public function test_fixture_collision_aborts_transaction_without_overwriting(): void
    {
        config(['sehati.demo_password'=>Str::random(32)]);
        $kiosk=KioskFactory::new()->create(['code'=>'SEHATI-FIXTURE-K01','name'=>'Collision sentinel']);
        try { (new ScenarioFixtureSeeder())->run(); $this->fail('Collision should be rejected'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('Synthetic fixture collision',$e->getMessage()); }
        $this->assertSame('Collision sentinel',$kiosk->fresh()->name);
        $this->assertSame(1,Kiosk::count());
        $this->assertSame(0,User::count());
        $this->assertSame(0,PatientProfile::count());
        $this->assertSame(0,Measurement::count());
    }
    public function test_seeder_and_factory_reject_unsafe_configuration_before_writes(): void
    {
        $old=config('database.default'); config(['database.default'=>'sqlite']);
        try {
            foreach ([fn()=>(new DatabaseSeeder())->run(),fn()=>(new ScenarioFixtureSeeder())->run(),fn()=>KioskFactory::new()->create()] as $operation) {
                try { $operation(); $this->fail('Unsafe configuration should be rejected'); }
                catch (RuntimeException $e) { $this->assertStringContainsString('configuration mismatch',$e->getMessage()); }
            }
        } finally { config(['database.default'=>$old]); }
        config(['sehati.demo_password'=>null]);
        try { (new DatabaseSeeder())->run(); $this->fail('Missing demo password should be rejected'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('private local demo password',$e->getMessage()); }
        $this->assertSame(0,User::count()); $this->assertSame(0,Kiosk::count());
    }
}
