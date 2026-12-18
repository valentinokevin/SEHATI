<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Http\Middleware\IdentitySerializedStartSession;
use App\Models\Device;
use App\Models\User;
use App\Services\Auth\DeviceTokenService;
use App\Services\Identity\GuardianReceipt;
use App\Services\Identity\GuardianVerificationService;
use App\Services\Identity\IdentityRateLimit;
use App\Services\Identity\RestrictedEnrollment;
use App\Services\Patient\HealthProfileService;
use App\Services\Patient\PatientServiceException;
use Database\Factories\ConsentFactory;
use Database\Factories\DeviceFactory;
use Database\Factories\KaderAssignmentFactory;
use Database\Factories\KioskFactory;
use Database\Factories\KioskServiceDayFactory;
use Database\Factories\KioskSessionFactory;
use Database\Factories\VisitFactory;
use Database\Seeders\SeedSafety;
use Database\Seeders\SyntheticLoginIdentity;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Connection;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Committed fixtures for independent database sessions. No production route registration. */
abstract class PatientScenario extends TestCase
{
    protected const VALIDATE = '/api/v1/screening/symptoms/validate';

    protected const COMMAND = '/__test_patient_command';

    protected array $users = [];

    protected array $profiles = [];

    protected array $sessions = [];

    protected array $kiosks = [];

    protected array $graphs = [];

    protected array $pairs = [];

    protected User $guardian;

    protected User $other;

    protected User $kader;

    protected User $doctor;

    protected int $kiosk;

    protected string $password;

    protected string $bearer;

    private bool $safe = false;

    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        foreach (DB::select("SELECT tablename FROM pg_catalog.pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $row) {
            if (DB::table($row->tablename)->exists()) {
                throw new \RuntimeException('Isolated database not empty.');
            }
        }
        $this->safe = true;
        $this->travelTo(Carbon::parse('2026-12-14T08:30:00+07:00'));
        $this->password = bin2hex(random_bytes(16));
        foreach (['kader' => ['KADER', 'kader'], 'guardian' => ['WARGA', 'warga'], 'other' => ['WARGA', 'warga-p02'], 'doctor' => ['DOKTER', 'doctor']] as $key => [$role,$alias]) {
            $this->$key = User::factory()->create(['role' => $role, 'email' => $alias.'@example.test', 'name' => 'Demo '.($key === 'other' ? 'P02' : $role), 'password' => $this->password]);
            $this->users[] = $this->$key->id;
        }
        foreach ([[$this->guardian, 'P01'], [$this->other, 'P02']] as [$user,$ref]) {
            $this->profiles[] = DB::transaction(fn () => SyntheticLoginIdentity::ensureProfile($user, $ref))->id;
        }
        $this->kiosk = $this->makeKiosk();
        $device = DeviceFactory::new()->create(['kiosk_id' => $this->kiosk, 'status' => 'READY', 'is_authorized' => true]);
        $this->bearer = app(DeviceTokenService::class)->issue($device->id, [DeviceTokenService::MEASURE])->plainTextToken;
        $this->fixtures();
        $this->withoutVite();
        $this->withCredentials();
        self::durable();
    }

    protected function fixtures(): void {}

    protected function makeKiosk(?User $issuer = null): int
    {
        $id = KioskFactory::new()->create(['status' => 'ACTIVE'])->id;
        $this->kiosks[] = $id;
        KaderAssignmentFactory::new()->create(['user_id' => ($issuer ?? $this->kader)->id, 'kiosk_id' => $id]);
        KioskServiceDayFactory::new()->create(['kiosk_id' => $id, 'service_date' => '2026-12-14', 'screening_enabled' => true]);

        return $id;
    }

    protected function screening(int $i, int $kiosk, ?User $issuer = null): void
    {
        $issuer ??= $this->kader;
        $patient = $this->profiles[$i];
        $now = now()->toIso8601String();
        $visit = VisitFactory::new()->create(['patient_profile_id' => $patient, 'kiosk_id' => $kiosk, 'status' => 'IN_PROGRESS', 'started_at' => $now]);
        $session = KioskSessionFactory::new()->create(['kiosk_id' => $kiosk, 'opened_by_user_id' => $issuer->id,
            'patient_profile_id' => $patient, 'visit_id' => $visit->id, 'opened_at' => $now]);
        $consent = ConsentFactory::new()->create(['kiosk_session_id' => $session->id, 'actor_user_id' => $issuer->id,
            'consenter_user_id' => $this->users[$i + 1], 'patient_profile_id' => $patient, 'visit_id' => $visit->id,
            'policy_version' => 'synthetic-fixture-v1', 'decided_at' => $now]);
        $this->graphs[$i] = [$patient, $session->id, $consent->id];
    }

    public static function durable(): void
    {
        if (PHP_SAPI !== 'cli' || ! app()->environment('testing')) {
            throw new \LogicException;
        }
        SeedSafety::testing();
        config(['session.driver' => 'database', 'session.connection' => null, 'session.table' => 'sessions', 'session.lottery' => [0, 100],
            'cache.default' => 'database', 'cache.limiter' => 'array', 'cache.stores.database.connection' => 'pgsql', 'cache.stores.database.table' => 'cache']);
        app()->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        // CLI-only adapter exercises the same serialized, encrypted browser session for internal commands.
        Route::post(self::COMMAND, function (Request $r) {
            [$patient,$session,$consent,$raw] = $r->json()->all();
            try {
                $result = app(HealthProfileService::class)->append($r, $patient, $session, $consent, $raw);
                if ($r->header('X-Test-Fail-Response') === 'yes') {
                    throw new \RuntimeException('Test post-commit failure');
                }

                return response()->json($result);
            } catch (PatientServiceException $e) {
                return response()->json([], $e->status);
            } catch (\Throwable) {
                return response()->json([], 500);
            }
        })->middleware(['web', 'auth']);
    }

    protected function tearDown(): void
    {
        try {
            DB::purge('patient_peer');
            DB::purge(IdentitySerializedStartSession::CONNECTION);
            config(['session.driver' => 'array', 'session.connection' => null, 'session.table' => 'sessions', 'cache.default' => 'array']);
            if ($this->safe) {
                SeedSafety::testing();
                $limiter = new RateLimiter(Cache::store('database'));
                $limiter->clear('sehati:technical:ip:'.hash('sha256', '127.0.0.1'));
                foreach (DB::table('devices')->whereIn('kiosk_id', $this->kiosks)->pluck('id') as $device) {
                    $limiter->clear('sehati:technical:device:'.$device);
                }
                foreach (['ip:', 'enrollment:ip:', 'f23:ip:', 'f31:ip:', 'f31:recovery-ip:', 'f31:context-ip:', 'f31:assistance-ip:', 'f31:assistance-read-ip:', 'f31:measurement-ip:'] as $scope) {
                    $limiter->clear(IdentityRateLimit::PREFIX.$scope.hash('sha256', inet_pton('127.0.0.1')));
                }
                foreach ($this->users as $uid) {
                    foreach (['reserve', 'verify', 'guardian:consent', 'guardian:complete', 'guardian:withdraw', 'guardian:cancel', 'guardian:revoke', 'f31:read', 'f31:binding', 'f31:kiosk', 'f31:visit', 'f31:recovery', 'f31:symptoms', 'f42:confirmation', 'f23:read', 'f23:validate', 'enrollment:actor'] as $op) {
                        $limiter->clear(IdentityRateLimit::PREFIX.$op.':'.$uid);
                    }
                }
                foreach ($this->sessions as $id) {
                    $limiter->clear(IdentityRateLimit::PREFIX.'enrollment:session:'.hash('sha256', $id));
                }
                foreach ($this->pairs as $id) {
                    $limiter->clear(IdentityRateLimit::PREFIX.'enrollment:context:'.hash('sha256', $id));
                }
                DB::transaction(function () {
                    $ids = DB::table('kiosk_sessions')->whereIn('kiosk_id', $this->kiosks)->pluck('id')->all();
                    $contexts = array_unique(array_merge($ids, $this->pairs));
                    foreach ($contexts as $id) {
                        DB::table('cache')->whereIn('key', [\App\Services\Screening\Binding::PREFIX.$id, GuardianReceipt::PREFIX.$id, RestrictedEnrollment::PREFIX.$id])->delete();
                    }
                    $consents = DB::table('consents')->whereIn('kiosk_session_id', $ids)->pluck('id');
                    DB::table('patient_guardians')->whereIn('consent_id', $consents)->delete();
                    DB::table('identity_verifications')->whereIn('kiosk_session_id', $ids)->delete();
                    DB::table('consents')->whereIn('id', $consents)->delete();
                    DB::table('audit_logs')->whereIn('correlation_id', $contexts)->delete();
                    DB::table('assistance_requests')->whereIn('kiosk_session_id', $ids)->delete();
                    DB::table('kiosk_sessions')->whereIn('id', $ids)->delete();
                    $owned = DB::table('visits')->whereIn('kiosk_id', $this->kiosks)->whereIn('patient_profile_id', $this->profiles)->pluck('id');
                    DB::table('audit_logs')->whereIn('actor_user_id', $this->users)->where('action', 'like', 'HISTORY_%')->delete();
                    DB::table('audit_logs')->whereIn('correlation_id', $owned)->whereIn('action', [
                        'SYNC_ACKNOWLEDGED', 'MOCK_RME_ACCEPTED', 'MOCK_RME_FAILED',
                    ])->delete();
                    DB::table('synchronization_records')->whereIn('visit_id', $owned)->delete();
                    $rx = DB::table('prescriptions')->whereIn('visit_id', $owned)->pluck('id');
                    DB::table('prescription_items')->whereIn('prescription_id', $rx)->delete();
                    DB::table('referrals')->whereIn('visit_id', $owned)->delete();
                    DB::table('prescriptions')->whereIn('id', $rx)->delete();
                    DB::table('doctor_reviews')->whereIn('visit_id', $owned)->delete();
                    DB::table('audit_logs')->whereIn('actor_user_id', $this->users)->where('action', 'like', 'F6_%')->delete();
                    $appointments = DB::table('appointments')->whereIn('visit_id', $owned)->pluck('id');
                    DB::table('audit_logs')->where('resource_type', 'appointment')->whereIn('resource_id', $appointments)
                        ->whereIn('actor_user_id', $this->users)->delete();
                    DB::table('consultation_records')->whereIn('appointment_id', $appointments)->delete();
                    DB::table('appointments')->whereIn('id', $appointments)->delete();
                    DB::table('doctor_availability_slots')->whereIn('doctor_user_id', $this->users)->delete();
                    $assessments = DB::table('ews_assessments')->whereIn('visit_id', $owned)->pluck('id');
                    DB::table('ews_findings')->whereIn('ews_assessment_id', $assessments)->delete();
                    DB::table('ews_assessments')->whereIn('id', $assessments)->delete();
                    DB::table('measurements')->whereIn('visit_id', $owned)->delete();
                    DB::table('measurement_retry_attempts')->whereIn('visit_id', $owned)->delete();
                    DB::table('visit_symptoms')->whereIn('visit_id', $owned)->whereIn('recorded_by_user_id', $this->users)->delete();
                    DB::table('audit_logs')->where('resource_type', 'kiosk')->whereIn('resource_id', array_map('strval', $this->kiosks))->whereIn('actor_user_id', $this->users)->delete();
                    DB::table('visits')->whereIn('kiosk_id', $this->kiosks)->whereIn('patient_profile_id', $this->profiles)->delete();
                    $devices = DB::table('devices')->whereIn('kiosk_id', $this->kiosks)->pluck('id');
                    DB::table('audit_logs')->whereIn('actor_device_id', $devices)->delete();
                    DB::table('personal_access_tokens')->whereIn('tokenable_id', $devices)->where('tokenable_type', Device::class)->delete();
                    DB::table('devices')->whereIn('id', $devices)->delete();
                    DB::table('doctor_profiles')->whereIn('user_id', $this->users)->delete();
                    foreach (['kiosk_service_days', 'kader_assignments'] as $table) {
                        DB::table($table)->whereIn('kiosk_id', $this->kiosks)->delete();
                    }
                    DB::table('kiosks')->whereIn('id', $this->kiosks)->delete();
                    DB::table('sessions')->whereIn('id', array_unique($this->sessions))->where(fn ($q) => $q->whereNull('user_id')->orWhereIn('user_id', $this->users))->delete();
                    $patients = [...$this->profiles, GuardianVerificationService::CHILD_ID];
                    DB::table('patient_health_profiles')->whereIn('patient_profile_id', $patients)->whereIn('recorded_by_user_id', $this->users)->delete();
                    DB::table('patient_profiles')->whereIn('id', $patients)->delete();
                    DB::table('users')->whereIn('id', $this->users)->delete();
                });
            }
        } finally {
            $this->travelBack();
            parent::tearDown();
        }
    }

    protected function browser(?string $id = null): void
    {
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        Auth::forgetGuards();
        $this->app->forgetInstance('auth.driver');
        $this->app->forgetInstance('session.store');
        $this->app['session']->forgetDrivers();
        if ($id !== null) {
            $this->withCookie(config('session.cookie'), $id);
        }
    }

    protected function state(TestResponse $response): array
    {
        $id = session()->getId();
        $this->sessions[] = $id;
        $cookie = null;
        foreach ($response->baseResponse->headers->getCookies() as $c) {
            if ($c->getName() === config('session.cookie')) {
                $cookie = $c->getValue();
            }
        }

        return ['sid' => $id, 'csrf' => session()->token(), 'cookie' => $cookie];
    }

    protected function guest(): array
    {
        $this->browser();

        return $this->state($this->get('/warga/login')->assertOk());
    }

    protected function login(User $user): array
    {
        $this->browser();
        $staff = $user->role->value !== 'WARGA';
        $path = $staff ? '/login' : '/warga/login';
        $this->state($this->get($path)->assertOk());
        $body = $staff ? ['email' => $user->email] : ['nik' => $user->patientProfile()->value('synthetic_identity')];
        $response = $this->post($path, $body + ['password' => $this->password, '_token' => session()->token()]);
        $browser = $this->state($response);
        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        return $browser;
    }

    protected function confirm(array $b): array
    {
        $response = $this->send($b, '/warga/history/verify', ['password' => $this->password], ['HTTP_ACCEPT' => 'application/json']);
        $response->assertOk()->assertJsonPath('data.reauthenticated', true);

        return $this->state($response);
    }

    protected function send(array $b, string $uri, array|string|null $body = null, array $headers = []): TestResponse
    {
        $this->browser($b['sid']);
        $server = $headers + ['REMOTE_ADDR' => '127.0.0.1', 'CONTENT_TYPE' => 'application/json', 'HTTP_X_CSRF_TOKEN' => $b['csrf']];
        $raw = is_array($body) ? json_encode($body, JSON_THROW_ON_ERROR) : $body;
        $response = $this->call($body === null ? 'GET' : 'POST', $uri, [], $this->prepareCookiesForRequest(), [], $server, $raw);
        if ($response->baseResponse->headers->getCookies()) {
            $this->state($response);
        }
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $response->assertHeader('Pragma', 'no-cache');

        return $response;
    }

    protected function path(?string $id = null): string
    {
        return '/api/v1/patients/'.($id ?? $this->profiles[0]).'/health-profile';
    }

    protected function grant(): array
    {
        $k = $this->login($this->kader);
        $g = $this->login($this->guardian);
        $prefix = '/api/v1/identity/guardian/';
        $m = $this->send($k, $prefix.'contexts', ['kiosk_id' => $this->kiosk, 'subject_ref' => 'C01'])->assertStatus(201)->json('data');
        $id = $m['context_id'];
        $this->send($g, $prefix.'consents', ['context_id' => $id, 'handoff_token' => $m['handoff_token'], 'accepted' => true, 'policy_version' => 'guardian-demo-v1'])->assertStatus(201);
        $this->send($k, $prefix.'verifications', ['context_id' => $id, 'fixture_id' => 'C01_GUARDIAN', 'relationship_confirmed' => true, 'recorded_decision' => true])->assertStatus(201);
        $grant = $this->send($g, $prefix.'grants', ['context_id' => $id, 'confirmed' => true])->assertStatus(201)->json('data');

        return [$this->confirm($g), $grant['patient_id'], $prefix.'consents/'.$grant['consent_id'].'/revoke'];
    }

    protected function peer(): Connection
    {
        config(['database.connections.patient_peer' => config('database.connections.pgsql')]);

        return DB::connection('patient_peer');
    }
}
