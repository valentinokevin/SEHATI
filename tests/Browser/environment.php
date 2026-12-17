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
$remaining = $action === 'report' ? 20 : 0;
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
        ->issue($device->id, [App\Services\Auth\DeviceTokenService::MEASURE])->plainTextToken;
        return ['password'=>$password,'kiosk'=>$kiosk->id,'staff'=>$staff->id,'citizen'=>$citizen->id,
            'device'=>$device->id,'bearer'=>$bearer];
    });
    umask(0077);
    if (file_put_contents($fixtureFile, json_encode($state, JSON_THROW_ON_ERROR)) === false) {
        throw new RuntimeException('Unable to record fixture ownership.');
    }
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
    echo json_encode(['assistance'=>$requests, 'temperature_events'=>$db->table('measurements')->where('visit_id', $visit)->where('parameter', 'temperature')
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
            'warga-browser-f42@example.test'])->exists()
        || $db->table('visits')->where('kiosk_id','<>',$state['kiosk'])->exists()) {
        throw new RuntimeException('Browser fixture ownership mismatch.');
    }
    $owned = ['ews_findings','ews_assessments','assistance_requests','measurements','measurement_retry_attempts','visit_symptoms',
        'identity_verifications','consents','audit_logs','kiosk_sessions','visits','patient_health_profiles','patient_profiles',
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
