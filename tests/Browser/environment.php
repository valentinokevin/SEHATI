<?php

declare(strict_types=1);

use Database\Seeders\SeedSafety;
use Illuminate\Contracts\Console\Kernel;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
$root = dirname(__DIR__, 2);
require $root.'/vendor/autoload.php';
foreach (simplexml_load_file($root.'/phpunit.xml')->php->env as $entry) {
    $name = (string) $entry['name'];
    $value = (string) $entry['value'];
    putenv("$name=$value");
    $_ENV[$name] = $_SERVER[$name] = $value;
}
$app = require $root.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$db = SeedSafety::testing();
$action = $argv[1] ?? null;
$remaining = in_array($action, ['report', 'availability','doctor-fixture','doctor-report','f7-history'], true) ? 20 : 0;
while ($db->selectOne('SELECT count(*) AS n FROM pg_stat_activity WHERE datname=current_database() AND pid<>pg_backend_pid()')->n !== 0) {
    if ($remaining-- <= 0) throw new RuntimeException('Test database already in use.');
    usleep(25000);
}
$tables = $db->select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname='public' AND tablename <> 'migrations'");
if ($action === 'check') {
    foreach ($tables as $table) {
        if ($db->table($table->tablename)->exists()) {
            throw new RuntimeException('Browser setup requires an empty isolated test database.');
        }
    }
    exit;
}
if (!str_starts_with(basename($root), 'sehati-f42-browser-') || fileperms($root) & 0077) {
    exit(1);
}
$fixtureFile = $root.'/browser-state.json';
if ($action === 'seed') {
    foreach ($tables as $table) {
        if ($db->table($table->tablename)->exists()) throw new RuntimeException('Nonempty database');
    }
    Illuminate\Support\Carbon::setTestNow(Illuminate\Support\Carbon::parse('2026-12-14T08:30:00+07:00'));
    $password = bin2hex(random_bytes(16));
    $state = $db->transaction(static function () use ($password, $db) {
        $staff = App\Models\User::factory()->create(['role'=>'KADER','email'=>'kader@example.test','password'=>$password]);
    $citizen = App\Models\User::factory()->create(['role'=>'WARGA','email'=>'warga@example.test','name'=>'Demo WARGA','password'=>$password]);
    $db->transaction(fn () => Database\Seeders\SyntheticLoginIdentity::ensureProfile($citizen, 'P01'));
    $kiosk = Database\Factories\KioskFactory::new()->create(['status'=>'ACTIVE']);
    Database\Factories\KaderAssignmentFactory::new()->create(['kiosk_id'=>$kiosk->id,'user_id'=>$staff->id]);
    Database\Factories\KioskServiceDayFactory::new()->create(['kiosk_id'=>$kiosk->id,'service_date'=>'2026-12-14','screening_enabled'=>true]);
    $device = Database\Factories\DeviceFactory::new()->create(['kiosk_id'=>$kiosk->id,'status'=>'READY','device_type'=>'GATEWAY','is_authorized'=>true]);
    $bearer = app(App\Services\Auth\DeviceTokenService::class)
        ->issue($device->id, [App\Services\Auth\DeviceTokenService::MEASURE, App\Services\Auth\DeviceTokenService::SYNC])->plainTextToken;
        return ['password'=>$password,'kiosk'=>$kiosk->id,'staff'=>$staff->id,'citizen'=>$citizen->id,
            'device'=>$device->id,'bearer'=>$bearer];
    });
    umask(0077);
    if (file_put_contents($fixtureFile, json_encode($state, JSON_THROW_ON_ERROR)) === false) {
        throw new RuntimeException('Unable to record fixture ownership.');
    }
    exit;
}
if (in_array($action, ['doctor-fixture','doctor-report'], true) && is_file($fixtureFile)) {
    $state = json_decode(file_get_contents($fixtureFile), true, 4, JSON_THROW_ON_ERROR);
    $visit = $db->table('visits')->where('id', $argv[2] ?? '')->where('kiosk_id', $state['kiosk'])->first();
    if (!$visit) exit(1);
    if ($action === 'doctor-report') {
        $ews = $db->table('ews_assessments')->where('visit_id',$visit->id)->orderByDesc('revision')->first();
        echo json_encode(['level'=>$ews->level,'ews_hash'=>hash('sha256',json_encode($ews,JSON_THROW_ON_ERROR)),
            'status'=>$visit->status,
            'reviews'=>$db->table('doctor_reviews')->where('visit_id',$visit->id)->orderBy('revision')->pluck('status'),
            'prescriptions'=>$db->table('prescriptions')->where('visit_id',$visit->id)->pluck('status'),
            'referrals'=>$db->table('referrals')->where('visit_id',$visit->id)->pluck('status')], JSON_THROW_ON_ERROR);
        exit;
    }
    if ($visit->doctor_user_id !== null) exit(1);
    $yellow = $db->transaction(function () use ($db,$state,$visit) {
        $doctor = App\Models\User::factory()->create(['role'=>'DOKTER','email'=>'workflow-doctor@example.test','password'=>$state['password']]);
        Database\Factories\DoctorProfileFactory::new()->create(['user_id'=>$doctor->id]);
        $db->table('visits')->where('id',$visit->id)->update(['doctor_user_id'=>$doctor->id]);
        $id = (string) Illuminate\Support\Str::uuid();
        $start = '2026-12-14T08:30:00+07:00';
        $db->table('visits')->insert(['id'=>$id,'patient_profile_id'=>$visit->patient_profile_id,'kiosk_id'=>$visit->kiosk_id,
            'doctor_user_id'=>$doctor->id,'status'=>'IN_PROGRESS','started_at'=>$start]);
        $context = (string) Illuminate\Support\Str::uuid();
        $db->table('kiosk_sessions')->insert(['id'=>$context,'kiosk_id'=>$visit->kiosk_id,'opened_by_user_id'=>$state['staff'],
            'closed_by_user_id'=>$state['staff'],'patient_profile_id'=>$visit->patient_profile_id,'visit_id'=>$id,
            'kind'=>'SCREENING','opened_at'=>$start,'closed_at'=>$start,'close_reason'=>'COMPLETED']);
        $db->table('consents')->insert(['id'=>(string) Illuminate\Support\Str::uuid(),'kiosk_session_id'=>$context,
            'actor_user_id'=>$state['citizen'],'consenter_user_id'=>$state['citizen'],'consenter_capacity'=>'SELF',
            'patient_profile_id'=>$visit->patient_profile_id,'visit_id'=>$id,
            'purpose'=>'SCREENING','policy_version'=>'screening-demo-v1','accepted'=>true,'decided_at'=>$start]);
        $db->table('ews_assessments')->insert(['id'=>(string) Illuminate\Support\Str::uuid(),'visit_id'=>$id,'revision'=>1,
            'rule_version'=>'ews-demo-2','level'=>'YELLOW','evaluation_status'=>'PARTIAL','assessed_at'=>$start,
            'input_snapshot'=>'{}']);
        return $id;
    });
    echo json_encode(['yellow'=>$yellow],JSON_THROW_ON_ERROR);
    exit;
}
if ($action === 'f7-history' && is_file($fixtureFile)) {
    $state = json_decode(file_get_contents($fixtureFile), true, 4, JSON_THROW_ON_ERROR);
    $visit = $db->table('visits')->where('id', $argv[2] ?? '')->where('kiosk_id', $state['kiosk'])->first();
    $old = $db->table('visits')->where('id', $argv[3] ?? '')->where('kiosk_id', $state['kiosk'])->first();
    if (!$visit || !$old || $visit->id === $old->id || !$visit->doctor_user_id || $visit->doctor_user_id !== $old->doctor_user_id) exit(1);
    $db->transaction(function () use ($db, $state, $visit, $old) {
        $stamp = '2026-12-14T08:30:02+07:00';
        $historical = '2026-12-14T08:29:00+07:00';
        $db->table('kiosk_sessions')->where('visit_id', $visit->id)->whereNull('closed_at')
            ->update(['closed_at'=>$stamp,'closed_by_user_id'=>$state['citizen'],'close_reason'=>'COMPLETED']);
        $db->table('visits')->where('id',$visit->id)->update(['status'=>'COMPLETED','completed_at'=>$stamp]);
        $db->table('visits')->where('id',$old->id)->update(['status'=>'COMPLETED','started_at'=>$historical,'completed_at'=>$stamp]);
        $review = (string) Illuminate\Support\Str::uuid();
        $db->table('doctor_reviews')->insert(['id'=>$review,'visit_id'=>$old->id,'doctor_user_id'=>$old->doctor_user_id,
            'revision'=>1,'status'=>'COMPLETED','started_at'=>$historical,'completed_at'=>$stamp,
            'instructions'=>'Synthetic historical finalized instruction','follow_up'=>'Synthetic historical follow-up']);
        $rx = (string) Illuminate\Support\Str::uuid();
        $db->table('prescriptions')->insert(['id'=>$rx,'visit_id'=>$old->id,'doctor_review_id'=>$review,
            'doctor_user_id'=>$old->doctor_user_id,'version'=>1,'status'=>'ISSUED','issued_at'=>$stamp,
            'instructions'=>'Synthetic historical issued prescription']);
        $db->table('measurements')->insert(['id'=>(string) Illuminate\Support\Str::uuid(),'visit_id'=>$old->id,
            'parameter'=>'temperature','unit'=>'°C','value'=>37.1,'quality'=>'VALID','source'=>'SIMULATED',
            'method'=>'SIMULATED_GATEWAY','device_id'=>$state['device'],'payload_hash'=>str_repeat('a',64),
            'measured_at'=>$historical,'received_at'=>$stamp]);
    });
    exit;
}
if ($action === 'availability' && is_file($fixtureFile)) {
    $state = json_decode(file_get_contents($fixtureFile), true, 4, JSON_THROW_ON_ERROR);
    $visit = $db->table('visits')->where('id', $argv[2] ?? '')->where('kiosk_id', $state['kiosk'])->first();
    if (!$visit || $visit->doctor_user_id !== null) exit(1);
    $db->transaction(function () use ($db, $state, $visit) {
        $doctor = App\Models\User::factory()->create(['role'=>'DOKTER','email'=>'availability-doctor@example.test','password'=>$state['password']]);
        $other = App\Models\User::factory()->create(['role'=>'DOKTER','email'=>'availability-other@example.test','password'=>$state['password']]);
        foreach ([$doctor, $other] as $account) {
            Database\Factories\DoctorProfileFactory::new()->create(['user_id'=>$account->id]);
        }
        $db->table('visits')->where('id',$visit->id)->update(['doctor_user_id'=>$doctor->id]);
        foreach (['2026-12-14', '2026-12-15', '2026-12-16'] as $date) {
            $db->table('kiosk_service_days')->updateOrInsert(['kiosk_id'=>$visit->kiosk_id,'service_date'=>$date], ['consultation_enabled'=>true]);
            foreach ((new App\Services\Appointment\SlotSchedule())->candidates($date) as $index => $interval) {
                $own = $db->table('doctor_availability_slots')->insertGetId($interval + [
                    'doctor_user_id'=>$doctor->id,'is_available'=>!($date === '2026-12-16' && $index === 2)]);
                if ($date !== '2026-12-16' || $index > 1) continue;
                $provider = $index === 0 ? $doctor : $other;
                $slot = $index === 0 ? $own : $db->table('doctor_availability_slots')->insertGetId($interval + [
                    'doctor_user_id'=>$other->id,'is_available'=>true]);
                $db->table('appointments')->insert($interval + ['id'=>(string) Illuminate\Support\Str::uuid(),
                    'visit_id'=>$visit->id,'patient_profile_id'=>$visit->patient_profile_id,'kiosk_id'=>$visit->kiosk_id,
                    'doctor_user_id'=>$provider->id,'availability_slot_id'=>$slot,'service_date'=>$date,
                    'booked_by_user_id'=>$state['citizen'],'booked_at'=>'2026-12-14T08:30:00+07:00']);
            }
        }
    });
    exit;
}
if ($action === 'timeout' && str_starts_with(basename($root), 'sehati-f42-browser-') && is_file($fixtureFile)) {
    $clockFile = $root.'/browser-clock';
    $offset = is_file($clockFile) ? (int) file_get_contents($clockFile) : 0;
    $offset += (int) config('measurement_retry.timeout_seconds') + 1;
    Illuminate\Support\Carbon::setTestNow(Illuminate\Support\Carbon::parse('2026-12-14T08:30:00+07:00')->addSeconds($offset));
    if (Illuminate\Support\Facades\Artisan::call('sehati:measurement-timeouts') !== 0) exit(1);
    if (file_put_contents($clockFile, (string) $offset) === false) exit(1);
    exit;
}
if ($action === 'report') {
    $visit = $argv[2] ?? '';
    if (!Illuminate\Support\Str::isUuid($visit)) exit(1);
    $record = $db->table('visits')->where('id',$visit)->first();
    $patient = $db->table('patient_profiles')->where('id',$record->patient_profile_id)->first();
    $assessment = $db->table('ews_assessments')->where('visit_id',$visit)->orderByDesc('revision')->first();
    $requests = $db->table('assistance_requests')->where('visit_id', $visit)->get(['id', 'reason', 'status']);
    $bookings = $db->table('appointments')->where('visit_id', $visit)->where('service_date', '2026-12-14');
    echo json_encode(['appointment_states'=>$bookings->pluck('status'),
        'consultation_records'=>$db->table('consultation_records')->whereIn('appointment_id', $bookings->pluck('id'))->count(),
        'consultation_open'=>$db->table('kiosk_sessions')->where('visit_id', $visit)->where('kind', 'CONSULTATION')->whereNull('closed_at')->count(),
        'assistance'=>$requests, 'temperature_events'=>$db->table('measurements')->where('visit_id', $visit)->where('parameter', 'temperature')
        ->get(['id', 'prior_event_id', 'source', 'quality']),
        'temperature_attempts'=>$db->table('measurement_retry_attempts')->where('visit_id', $visit)
            ->where('measurement_group', 'temperature')->orderBy('attempt_number')->pluck('status'),
        'request_audits'=>$db->table('audit_logs')->where('action', 'ASSISTANCE_REQUESTED')
        ->whereIn('resource_id', $requests->pluck('id'))->count(), 'dob'=>$patient->birth_date,'status'=>$record->status,'plan'=>$record->screening_plan !== null,
        'level'=>$assessment?->level,'revision'=>$assessment?->revision,
        'findings'=>$assessment ? $db->table('ews_findings')->where('ews_assessment_id',$assessment->id)->pluck('rule_code') : []],
        JSON_THROW_ON_ERROR);
    exit;
}
if ($action !== 'clean' || !is_file($fixtureFile)) exit(1);
$state = json_decode(file_get_contents($fixtureFile), true, 4, JSON_THROW_ON_ERROR);
$db->transaction(function () use ($db, $state, $tables) {
    if ($db->table('kiosks')->pluck('id')->all() !== [$state['kiosk']]
        || $db->table('users')->whereNotIn('email',['kader@example.test','warga@example.test','warga-p02@example.test',
            'warga-browser-f42@example.test','availability-doctor@example.test','availability-other@example.test','workflow-doctor@example.test'])->exists()
        || $db->table('visits')->where('kiosk_id','<>',$state['kiosk'])->exists()) {
        throw new RuntimeException('Browser fixture ownership mismatch.');
    }
    $owned = ['ews_findings','ews_assessments','assistance_requests','measurements','measurement_retry_attempts','visit_symptoms',
        'identity_verifications','consents','audit_logs','synchronization_records','kiosk_sessions','consultation_records','appointments','referrals','prescription_items','prescriptions','doctor_reviews','visits','doctor_availability_slots','doctor_profiles','patient_health_profiles','patient_profiles',
        'personal_access_tokens','devices','kader_assignments','kiosk_service_days','kiosks','sessions','cache','cache_locks','users'];
    foreach ($tables as $table) {
        if (!in_array($table->tablename,$owned,true) && $db->table($table->tablename)->exists()) {
            throw new RuntimeException('Unexpected application rows.');
        }
    }
    foreach ($owned as $table) $db->table($table)->delete();
});
unlink($fixtureFile);
echo "Browser fixture cleanup verified.\n";
