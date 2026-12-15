<?php
declare(strict_types=1);
namespace Tests\Feature;

use App\Http\Requests\WargaLoginRequest;
use App\Models\User;
use App\Services\Auth\{LoginCredentialVerifier,SyntheticNik};
use Database\Factories\{PatientProfileFactory,UserFactory};
use Database\Seeders\{DatabaseSeeder,SeedSafety,SyntheticLoginIdentity};
use Illuminate\Support\Facades\{DB,Hash,Validator};
use Tests\TestCase;

final class LoginCredentialCoreTest extends TestCase
{
    private bool $started = false;
    private const PASSWORD = 'SyntheticCredentialTest123';
    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        foreach (DB::select("SELECT tablename FROM pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $t) {
            $this->assertSame(0, DB::table($t->tablename)->count(), 'Isolated database must be empty.');
        }
        DB::beginTransaction(); $this->started = true;
    }
    protected function tearDown(): void
    {
        try { if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    private function service(): LoginCredentialVerifier { return app(LoginCredentialVerifier::class); }
    private function account(string $role = 'WARGA', string $password = self::PASSWORD): User
    {
        return UserFactory::new()->create(['role'=>$role,'password'=>$password]);
    }
    public function test_request_rules_preserve_exact_ascii_string(): void
    {
        $rules = (new WargaLoginRequest())->rules();
        $valid = ['nik'=>'0000000000000001','password'=>self::PASSWORD];
        $this->assertSame($valid, Validator::make($valid,$rules)->validate());
        foreach ([' 0000000000000001','0000000000000001 ','000000000000001','00000000000000001','SEHATI-FIXTURE-P01','０００００００００００００００１',1,[],null] as $bad) {
            $this->assertTrue(Validator::make(['nik'=>$bad,'password'=>self::PASSWORD],$rules)->fails());
        }
        $this->assertTrue(Validator::make(['nik'=>$valid['nik'],'password'=>str_repeat('a',256)],$rules)->fails());
    }
    public function test_catalog_is_shared_and_factory_range_is_testing_only(): void
    {
        $this->assertSame(SyntheticLoginIdentity::SCENARIOS,SyntheticNik::SCENARIOS);
        foreach (SyntheticNik::SCENARIOS as $nik) $this->assertTrue(SyntheticNik::isEligible($nik,false));
        $this->assertTrue(SyntheticNik::isEligible('0000009000000001',true));
        $this->assertFalse(SyntheticNik::isEligible('0000009000000001',false));
        foreach (['0000000000000101','0000000000000201','0000000000000099','SEHATI-FIXTURE-P01','1234567890123456'] as $nik) {
            $this->assertFalse(SyntheticNik::isEligible($nik,true));
        }
    }
    public function test_base_seeded_warga_verifies_without_session_or_password_write(): void
    {
        config(['sehati.demo_password'=>self::PASSWORD]);
        (new DatabaseSeeder())->run();
        $u = User::where('email','warga@example.test')->sole();
        $before = $u->getRawOriginal('password');
        $this->assertSame($u->id,$this->service()->verifyWarga('0000000000000001',self::PASSWORD)?->id);
        $this->assertSame($before,$u->fresh()->getRawOriginal('password'));
        $this->assertGuest();
        $this->assertSame(0,DB::table('sessions')->count());
        $this->assertSame(0,DB::table('visits')->count());
    }
    public function test_factory_login_and_wrong_password(): void
    {
        $u = $this->account();
        PatientProfileFactory::new()->loginEligible($u,'0000009000000001')->create();
        $this->assertSame($u->id,$this->service()->verifyWarga('0000009000000001',self::PASSWORD)?->id);
        $this->assertNull($this->service()->verifyWarga('0000009000000001','WrongSyntheticPassword'));
        $this->assertGuest();
    }
    public function test_absent_account_and_accountless_profile_are_rejected(): void
    {
        $this->account();
        PatientProfileFactory::new()->create(['user_id'=>null,'synthetic_identity'=>'0000000000000002']);
        $this->assertNull($this->service()->verifyWarga('0000000000000001',self::PASSWORD));
        $this->assertNull($this->service()->verifyWarga('0000000000000002',self::PASSWORD));
        $this->assertGuest();
    }
    public function test_staff_link_and_non_catalog_profile_are_rejected(): void
    {
        $staff = $this->account('KADER'); $warga = $this->account();
        PatientProfileFactory::new()->create(['user_id'=>$staff->id,'synthetic_identity'=>'0000000000000001']);
        PatientProfileFactory::new()->create(['user_id'=>$warga->id,'synthetic_identity'=>'0000000000000099']);
        foreach (['0000000000000001','0000000000000099','SEHATI-FIXTURE-P01','0000000000000101'] as $nik) {
            $this->assertNull($this->service()->verifyWarga($nik,self::PASSWORD));
        }
        $this->assertGuest();
    }
    public function test_staff_verification_is_role_scoped(): void
    {
        foreach (['KADER','DOKTER'] as $role) {
            $u = $this->account($role);
            $this->assertSame($u->id,$this->service()->verifyStaff($u->email,self::PASSWORD)?->id);
            $this->assertNull($this->service()->verifyStaff($u->email,'WrongSyntheticPassword'));
        }
        $u = $this->account();
        $this->assertNull($this->service()->verifyStaff($u->email,self::PASSWORD));
        $this->assertNull($this->service()->verifyStaff('missing@example.test',self::PASSWORD));
        $this->assertGuest();
    }
    public function test_password_bytes_are_not_trimmed_or_truncated(): void
    {
        $u = $this->account('KADER',' '.self::PASSWORD.' ');
        $this->assertSame($u->id,$this->service()->verifyStaff($u->email,' '.self::PASSWORD.' ')?->id);
        $this->assertNull($this->service()->verifyStaff($u->email,self::PASSWORD));
        $v = $this->account('DOKTER',str_repeat('a',72));
        $this->assertSame($v->id,$this->service()->verifyStaff($v->email,str_repeat('a',72))?->id);
        $this->assertNull($this->service()->verifyStaff($v->email,str_repeat('a',72).'b'));
        $this->assertNull($this->service()->verifyStaff($v->email,"\0"));
    }
    public function test_dummy_hash_matches_effective_bcrypt_configuration(): void
    {
        $reflection = new \ReflectionClass(
            LoginCredentialVerifier::class
        );

        $dummy = $reflection->getConstant('DUMMY_HASH');

        $this->assertIsString($dummy);

        $info = password_get_info($dummy);

        $this->assertSame(
            'bcrypt',
            config('hashing.driver')
        );

        $this->assertSame(
            'bcrypt',
            $info['algoName']
        );

        $this->assertSame(
            (int) config('hashing.bcrypt.rounds'),
            $info['options']['cost']
        );

        $this->assertTrue(
            config('hashing.bcrypt.verify')
        );

        $this->assertFalse(
            Hash::needsRehash($dummy)
        );

        $this->assertGuest();
    }

    public function test_missing_and_ineligible_users_execute_dummy_hash_check(): void
    {
        Hash::shouldReceive('check')->twice()->withArgs(function ($password,$hash) {
            return $password === self::PASSWORD && str_starts_with($hash,'$2y$12$');
        })->andReturn(true);
        $this->assertNull($this->service()->verifyWarga('0000000000000099',self::PASSWORD));
        $this->assertNull($this->service()->verifyStaff('missing@example.test',self::PASSWORD));
        $this->assertGuest();
    }
}
