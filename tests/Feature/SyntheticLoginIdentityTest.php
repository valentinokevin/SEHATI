<?php
declare(strict_types=1);
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\{PatientProfile,User};
use Database\Factories\{PatientProfileFactory,UserFactory};
use Database\Seeders\{DatabaseSeeder,ScenarioFixtureSeeder,SeedSafety,SyntheticLoginIdentity};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

final class SyntheticLoginIdentityTest extends TestCase
{
    private bool $started = false;
    protected function setUp(): void
    {
        parent::setUp();
        SeedSafety::testing();
        // Refuse existing application records; never reset shared data.
        foreach (DB::select("SELECT tablename FROM pg_tables WHERE schemaname='public' AND tablename <> 'migrations'") as $t) {
            $this->assertSame(0,DB::table($t->tablename)->count(),'Isolated database must be empty.');
        }
        DB::beginTransaction(); $this->started = true;
        config(['sehati.demo_password'=>Str::random(32)]);
    }
    protected function tearDown(): void
    {
        try { if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    private function p01(): PatientProfile
    {
        [, $manifest] = ScenarioFixtureSeeder::catalog();
        return PatientProfile::findOrFail($manifest['scenarios']['P01']['patient_id']);
    }
    public function test_base_seed_links_exact_p01_without_clinical_records(): void
    {
        $password = config('sehati.demo_password');
        (new DatabaseSeeder())->run();
        $p = $this->p01();
        $this->assertSame(3,User::count());
        $this->assertSame(1,PatientProfile::count());
        $this->assertSame('0000000000000001',$p->synthetic_identity);
        $this->assertSame(Role::WARGA,$p->user->role);
        $this->assertTrue(Hash::check($password,$p->user->getRawOriginal('password')));
        $this->assertArrayNotHasKey('synthetic_identity',$p->toArray());
        foreach (['visits','consents','measurements','ews_assessments','kiosk_sessions'] as $t) $this->assertSame(0,DB::table($t)->count());
    }
    public function test_scenario_replay_preserves_catalog_ids_and_passwords(): void
    {
        (new DatabaseSeeder())->run();
        $hash = $this->p01()->user->getRawOriginal('password');
        (new ScenarioFixtureSeeder())->run();
        [, $manifest] = ScenarioFixtureSeeder::catalog();
        foreach (SyntheticLoginIdentity::SCENARIOS as $key=>$nik) {
            $p = PatientProfile::findOrFail($manifest['scenarios'][$key]['patient_id']);
            $this->assertSame($nik,$p->synthetic_identity);
            $this->assertSame($manifest['scenarios'][$key]['email'],$p->user->email);
            $this->assertSame(Role::WARGA,$p->user->role);
        }
        $before = DB::table('patient_profiles')->orderBy('id')->get()->toJson();
        config(['sehati.demo_password'=>Str::random(32)]);
        (new ScenarioFixtureSeeder())->run();
        (new DatabaseSeeder())->run();
        $this->assertSame($before,DB::table('patient_profiles')->orderBy('id')->get()->toJson());
        $this->assertSame($hash,$this->p01()->user->getRawOriginal('password'));
        $this->assertSame(3,PatientProfile::count());
        $this->assertSame(21,DB::table('measurements')->count());
    }
    public function test_exact_legacy_profile_conversion_preserves_all_other_fields(): void
    {
        (new ScenarioFixtureSeeder())->run();
        [, $manifest] = ScenarioFixtureSeeder::catalog();
        foreach (SyntheticLoginIdentity::SCENARIOS as $key=>$nik) {
            DB::table('patient_profiles')->where('id',$manifest['scenarios'][$key]['patient_id'])->update(['synthetic_identity'=>'SEHATI-FIXTURE-'.$key]);
        }
        $before = DB::table('patient_profiles')->orderBy('id')->get()->map(function ($r) { unset($r->synthetic_identity); return $r; })->toJson();
        $visits = DB::table('visits')->orderBy('id')->get()->toJson();
        $measurements = DB::table('measurements')->orderBy('id')->get()->toJson();
        $hash = $this->p01()->user->getRawOriginal('password');
        (new ScenarioFixtureSeeder())->run();
        $this->assertSame($before,DB::table('patient_profiles')->orderBy('id')->get()->map(function ($r) { unset($r->synthetic_identity); return $r; })->toJson());
        $this->assertSame($visits,DB::table('visits')->orderBy('id')->get()->toJson());
        $this->assertSame($measurements,DB::table('measurements')->orderBy('id')->get()->toJson());
        $this->assertSame($hash,$this->p01()->user->getRawOriginal('password'));
        foreach (SyntheticLoginIdentity::SCENARIOS as $key=>$nik) $this->assertSame($nik,PatientProfile::findOrFail($manifest['scenarios'][$key]['patient_id'])->synthetic_identity);
    }
    public function test_collision_aborts_without_adopting_unrelated_profile(): void
    {
        $other = UserFactory::new()->warga()->create();
        $p = PatientProfileFactory::new()->create(['user_id'=>$other->id,'synthetic_identity'=>SyntheticLoginIdentity::scenarioNik('P01')]);
        try { (new DatabaseSeeder())->run(); $this->fail('Expected collision.'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('Synthetic fixture collision',$e->getMessage()); }
        $this->assertSame(1,User::count());
        $this->assertSame(1,PatientProfile::count());
        $this->assertSame($other->id,$p->fresh()->user_id);
        $this->assertSame(SyntheticLoginIdentity::scenarioNik('P01'),$p->fresh()->synthetic_identity);
    }
    public function test_edited_legacy_profile_fails_closed(): void
    {
        (new DatabaseSeeder())->run();
        $p = $this->p01();
        DB::table('patient_profiles')->where('id',$p->id)->update(['synthetic_identity'=>'SEHATI-FIXTURE-P01','name'=>'Edited synthetic profile']);
        try { (new DatabaseSeeder())->run(); $this->fail('Expected collision.'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('Synthetic fixture collision',$e->getMessage()); }
        $this->assertSame('SEHATI-FIXTURE-P01',$p->fresh()->synthetic_identity);
        $this->assertSame('Edited synthetic profile',$p->fresh()->name);
    }
    public function test_factory_opt_in_preserves_default_and_rejects_staff(): void
    {
        $u = UserFactory::new()->warga()->create();
        $p = PatientProfileFactory::new()->loginEligible($u,'0000009000000001')->create();
        $this->assertSame('0000009000000001',$p->synthetic_identity);
        $this->assertSame($u->id,$p->user_id);
        $child = PatientProfileFactory::new()->child()->create();
        $this->assertNull($child->user_id);
        $this->assertStringStartsWith('FACTORY-',$child->synthetic_identity);
        $staff = UserFactory::new()->dokter()->create();
        try { PatientProfileFactory::new()->loginEligible($staff,'0000009000000002')->create(); $this->fail('Staff must be rejected.'); }
        catch (RuntimeException $e) { $this->assertStringContainsString('login fixture',$e->getMessage()); }
        $this->assertSame(2,PatientProfile::count());
    }
}
