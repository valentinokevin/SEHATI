<?php
declare(strict_types=1);
namespace Database\Seeders;
use App\Enums\Role;
use App\Models\{Consent, Device, DoctorAvailabilitySlot, DoctorProfile, KaderAssignment, Kiosk, KioskServiceDay, KioskSession, Measurement, PatientHealthProfile, PatientProfile, User, Visit, VisitSymptom};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Historical synthetic scenario inputs; deliberately NOT a clinical workflow simulation. */
final class ScenarioFixtureSeeder extends Seeder
{
    public const SOURCE_BLOB = '607905d3b221e2dead221ebe948c478aaf575d9e';
    public const UNITS = ['systolic'=>'mmHg','diastolic'=>'mmHg','spo2'=>'%','pulse'=>'bpm','temperature'=>'°C','weight'=>'kg','height'=>'cm'];
    private const TYPES = ['systolic'=>'BLOOD_PRESSURE','diastolic'=>'BLOOD_PRESSURE','spo2'=>'PULSE_OXIMETER','pulse'=>'PULSE_OXIMETER','temperature'=>'THERMOMETER','weight'=>'SCALE','height'=>'HEIGHT'];

    public static function catalog(): array
    {
        $raw = file_get_contents(database_path('fixtures/scenarios.json'));
        if ($raw === false || sha1('blob '.strlen($raw)."\0".$raw) !== self::SOURCE_BLOB) throw new RuntimeException('Scenario source differs from the approved baseline.');
        $source = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $manifest = json_decode(file_get_contents(database_path('fixtures/scenario_seed_manifest.json')), true, 512, JSON_THROW_ON_ERROR);
        if ($source['simulated'] !== true || $source['rule_version'] !== '1.0-demo' || $manifest['simulated'] !== true
            || array_column($source['fixtures'],'key') !== ['P01','P02','P03']
            || array_keys($manifest['scenarios']) !== ['P01','P02','P03']) throw new RuntimeException('Unexpected scenario catalog.');
        foreach ($source['fixtures'] as $f) {
            if (array_keys($f['measurements']) !== array_keys(self::UNITS)) throw new RuntimeException('Unexpected parameter inventory.');
        }
        return [$source,$manifest];
    }
    public function run(): void
    {
        $db = SeedSafety::testing();
        [$source,$manifest] = self::catalog();
        $password = DatabaseSeeder::demoPassword();
        $db->transaction(function () use ($db,$source,$manifest,$password): void {
            $lock = $db->selectOne('SELECT pg_try_advisory_xact_lock(613120261223) AS acquired');
            if (!$lock->acquired) throw new RuntimeException('Another scenario seed is active.');
            (new DatabaseSeeder())->run();
            $kader = User::where('email','kader@example.test')->firstOrFail();
            $doctor = User::where('email','dokter@example.test')->firstOrFail();
            self::ensure(DoctorProfile::class,['user_id'=>$doctor->id],['professional_title'=>'Dokter Demo','facility_name'=>'Fasilitas Sintetis','is_active'=>true]);
            $kiosk = self::ensure(Kiosk::class,['code'=>'SEHATI-FIXTURE-K01'],['name'=>'Kios SEHATI — Simulasi','location'=>'Lokasi sintetis','status'=>'INACTIVE','connectivity'=>'UNKNOWN','connectivity_observed_at'=>null]);
            self::ensure(KaderAssignment::class,['user_id'=>$kader->id,'kiosk_id'=>$kiosk->id],['is_active'=>true]);
            $devices = [];
            foreach (array_unique(self::TYPES) as $type) {
                $devices[$type] = self::ensure(Device::class,['code'=>'SEHATI-FIXTURE-'.$type],['kiosk_id'=>$kiosk->id,'device_type'=>$type,'status'=>'DISCONNECTED','is_authorized'=>false,'simulated'=>true,'last_seen_at'=>null]);
            }
            // Historical calendar fixture, not present-day availability; no appointments automatically booked.
            self::ensure(KioskServiceDay::class,['kiosk_id'=>$kiosk->id,'service_date'=>$manifest['reference_date']],['screening_enabled'=>true,'consultation_enabled'=>true,'closure_reason'=>null]);
            for ($i=0; $i<6; $i++) {
                $start = new \DateTimeImmutable($manifest['reference_date'].'T06:00:00+00:00');
                $start = $start->modify('+'.($i*30).' minutes');
                self::ensure(DoctorAvailabilitySlot::class,['doctor_user_id'=>$doctor->id,'start_at'=>$start->format(DATE_ATOM)],['end_at'=>$start->modify('+30 minutes')->format(DATE_ATOM),'is_available'=>true,'unavailability_reason'=>null]);
            }
            foreach ($source['fixtures'] as $f) {
                $key = $f['key']; $m = $manifest['scenarios'][$key];
                $user = $key === 'P01' ? User::where('email',$m['email'])->firstOrFail()
                    : DatabaseSeeder::ensureAccount($m['email'],'Demo '.$key,Role::WARGA,$password);
                $patient = self::ensure(PatientProfile::class,['id'=>$m['patient_id']],['user_id'=>$user->id,'name'=>$f['name'],'birth_date'=>$f['birth_date']??null,'sex'=>$f['sex'],'synthetic_identity'=>'SEHATI-FIXTURE-'.$key]);
                $health = self::ensure(PatientHealthProfile::class,['patient_profile_id'=>$patient->id,'version'=>1],['recorded_by_user_id'=>$kader->id,'conditions'=>$key==='P01'?['hypertension']:null,'routine_medications'=>null,'allergies'=>null,'special_conditions'=>null,'is_pregnant'=>$key==='P02'?false:null,'is_postpartum'=>$key==='P02'?false:null,'context_notes'=>'Synthetic input; '.$f['note'],'recorded_at'=>$m['start_at']]);
                $plan = (object)['fixture_key'=>$key,'fixture_version'=>$manifest['fixture_version'],'parameters'=>array_keys(self::UNITS),'age_years_fixture'=>$f['age_years']??null,'reference_date'=>$f['reference_date']??$manifest['reference_date']];
                $visit = self::ensure(Visit::class,['id'=>$m['visit_id']],['patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->id,'patient_health_profile_id'=>$health->id,'screening_plan'=>$plan,'status'=>'IN_PROGRESS','started_at'=>$m['start_at'],'completed_at'=>null,'cancelled_at'=>null,'cancellation_reason'=>null]);
                $session = self::ensure(KioskSession::class,['id'=>$m['session_id']],['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$kader->id,'closed_by_user_id'=>$kader->id,'patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'kind'=>'SCREENING','opened_at'=>$m['start_at'],'closed_at'=>$m['closed_at'],'close_reason'=>'HANDOVER','handover_note'=>'Historical synthetic fixture; no live session or clinical result.']);
                self::ensure(Consent::class,['id'=>$m['consent_id']],['kiosk_session_id'=>$session->id,'actor_user_id'=>$kader->id,'consenter_user_id'=>$user->id,'consenter_capacity'=>'SELF','patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'purpose'=>'SCREENING','policy_version'=>'synthetic-fixture-v1','accepted'=>true,'decided_at'=>$m['start_at'],'revoked_at'=>null]);
                // Do not infer absence of symptoms outside the explicit P02 demo condition.
                self::ensure(VisitSymptom::class,['visit_id'=>$visit->id,'revision'=>1],['recorded_by_user_id'=>$kader->id,'chief_complaint'=>$key==='P03'?'Nyeri dada akut menjalar':null,'symptoms'=>$key==='P03'?(object)['cold_sweat'=>true,'shortness_of_breath'=>true]:null,'danger_signs'=>$key==='P03'?(object)['acute_radiating_chest_pain'=>true,'cold_sweat'=>true,'shortness_of_breath'=>true]:($key==='P02'?(object)['reported_danger_signs'=>false]:null),'observed_at'=>$m['start_at']]);
                foreach ($f['measurements'] as $parameter=>$value) {
                    $type = self::TYPES[$parameter];
                    $id = $m['events'][$parameter];
                    $decimal = $value===null ? null : number_format((float)$value,4,'.','');
                    $fingerprint = hash('sha256',json_encode(['fixture_version'=>$manifest['fixture_version'],'id'=>$id,'visit_id'=>$visit->id,'parameter'=>$parameter,'value'=>$decimal,'unit'=>self::UNITS[$parameter],'measured_at'=>$m['measurement_at']], JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
                    self::ensure(Measurement::class,['id'=>$id],['visit_id'=>$visit->id,'device_id'=>$devices[$type]->id,'recorded_by_user_id'=>$kader->id,'prior_event_id'=>null,'acquisition_id'=>$m['acquisitions'][$type],'parameter'=>$parameter,'value'=>$decimal,'unit'=>self::UNITS[$parameter],'source'=>'SIMULATED','method'=>'fixture-import-v1','quality'=>$value===null?'UNAVAILABLE':'VALID','error_reason'=>$value===null?'Not available in approved synthetic fixture':null,'measured_at'=>$m['measurement_at'],'received_at'=>$m['measurement_at'],'payload_hash'=>$fingerprint]);
                }
            }
        });
    }
    /** No update/upsert of fixture rows. A collision or edited fixture aborts the transaction. */
    private static function ensure(string $class,array $key,array $attrs): Model
    {
        $row = $class::query()->where($key)->first();
        if ($row === null) {
            $row = new $class(); $row->forceFill($key+$attrs)->saveOrFail(); return $row->refresh();
        }
        $candidate = clone $row; $candidate->forceFill($key+$attrs);
        foreach ($key+$attrs as $field=>$ignored) {
            if (self::normalized($row->getAttribute($field)) !== self::normalized($candidate->getAttribute($field))) {
                throw new RuntimeException('Synthetic fixture collision: '.$row->getTable().'.'.$field);
            }
        }
        return $row;
    }
    private static function normalized(mixed $v): mixed
    {
        if ($v instanceof \BackedEnum) return $v->value;
        if ($v instanceof \DateTimeInterface) return $v->getTimestamp();
        if (is_object($v)) { $a = get_object_vars($v); ksort($a); return ['object',array_map([self::class,'normalized'],$a)]; }
        if (is_array($v)) return ['array',array_map([self::class,'normalized'],$v)];
        return $v;
    }
}
