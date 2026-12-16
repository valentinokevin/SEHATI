<?php

declare(strict_types=1);
namespace Tests\Feature;

use App\Models\{Device, Kiosk, KioskSession, User, Visit};
use App\Services\Auth\DeviceTokenService as Tokens;
use Database\Factories\{DeviceFactory, KioskFactory, KioskSessionFactory, PatientProfileFactory, VisitFactory};
use Database\Seeders\SeedSafety;
use Illuminate\Support\Facades\{Auth, DB};
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\NewAccessToken;
use Tests\TestCase;

final class TechnicalSecurityTest extends TestCase
{
    private bool $started=false;
    private Kiosk $kiosk, $otherKiosk;
    private Device $sensor, $gateway, $otherDevice;
    private Visit $visit, $otherVisit, $historical;
    private KioskSession $screen;
    private User $warga;
    private Tokens $tokens;
    private const PASSWORD='SyntheticTechnicalPassword123';
    private const MEASURE='/api/v1/iot/measurements';
    private const SYNC='/api/v1/sync/events';

    protected function setUp(): void
    {
        parent::setUp(); SeedSafety::testing();
        foreach (['users','kiosks','devices','visits','kiosk_sessions','personal_access_tokens','measurements','synchronization_records'] as $table) {
            $this->assertSame(0, DB::table($table)->count(), 'Nonempty isolated table: '.$table);
        }
        DB::beginTransaction(); $this->started=true;
        $this->withoutVite(); $this->withCredentials(); $this->tokens=app(Tokens::class);
        $this->warga=User::factory()->create(['role'=>'WARGA','password'=>self::PASSWORD]);
        $other=User::factory()->create(['role'=>'WARGA']);
        $p=PatientProfileFactory::new()->loginEligible($this->warga,PortalLoginFixture::idFor($this->warga))->create();
        $q=PatientProfileFactory::new()->create(['user_id'=>$other->id]);
        $this->kiosk=KioskFactory::new()->create(['status'=>'ACTIVE']);
        $this->otherKiosk=KioskFactory::new()->create(['status'=>'ACTIVE']);
        $start=now()->subMinutes(5)->toIso8601String();
        $this->visit=VisitFactory::new()->create(['patient_profile_id'=>$p->id,'kiosk_id'=>$this->kiosk->id,'status'=>'IN_PROGRESS','started_at'=>$start]);
        $this->otherVisit=VisitFactory::new()->create(['patient_profile_id'=>$q->id,'kiosk_id'=>$this->otherKiosk->id,'status'=>'IN_PROGRESS','started_at'=>$start]);
        $this->historical=VisitFactory::new()->create(['patient_profile_id'=>$p->id,'kiosk_id'=>$this->kiosk->id,'status'=>'COMPLETED','started_at'=>now()->subDay()->toIso8601String(),'completed_at'=>now()->subDay()->addMinutes(10)->toIso8601String()]);
        $this->screen=KioskSessionFactory::new()->create(['kiosk_id'=>$this->kiosk->id,'opened_by_user_id'=>$this->warga->id,'patient_profile_id'=>$p->id,'visit_id'=>$this->visit->id,'opened_at'=>$start]);
        KioskSessionFactory::new()->create(['kiosk_id'=>$this->otherKiosk->id,'opened_by_user_id'=>$other->id,'patient_profile_id'=>$q->id,'visit_id'=>$this->otherVisit->id,'opened_at'=>$start]);
        $this->sensor=$this->device($this->kiosk,'PULSE_OXIMETER');
        $this->gateway=$this->device($this->kiosk,'GATEWAY');
        $this->otherDevice=$this->device($this->otherKiosk,'PULSE_OXIMETER');
    }
    protected function tearDown(): void
    {
        try { if ($this->started) DB::rollBack(); } finally { parent::tearDown(); }
    }
    private function device(Kiosk $kiosk, string $type): Device
    {
        return DeviceFactory::new()->create(['kiosk_id'=>$kiosk->id,'device_type'=>$type,'status'=>'READY','is_authorized'=>true]);
    }
    private function issue(Device $device, array $abilities=[Tokens::MEASURE], int $minutes=60): NewAccessToken
    {
        return $this->tokens->issue($device->id,$abilities,$minutes);
    }
    private function measurement(array $changes=[]): array
    {
        if (($changes['parameter'] ?? '') !== 'weight') $changes += ['acquisition_id'=>(string)Str::uuid()];
        return $changes + ['event_id'=>(string)Str::uuid(),'visit_id'=>$this->visit->id,'device_id'=>$this->sensor->id,
            'parameter'=>'spo2','value'=>98,'unit'=>'%','measured_at'=>now()->subSecond()->toIso8601String(),'quality'=>'VALID'];
    }
    private function sync(array $changes=[]): array
    {
        return $changes + ['event_id'=>(string)Str::uuid(),'visit_id'=>$this->visit->id,'version'=>'1','payload'=>['synthetic'=>true],'original_at'=>now()->subSecond()->toIso8601String()];
    }
    private function send(string $path, array $body, ?NewAccessToken $token=null): TestResponse
    {
        return $this->postJson($path,$body,$token ? ['Authorization'=>'Bearer '.$token->plainTextToken] : []);
    }
    // This legacy graph has no F3.1 transfer or effective consent.
    private function denied(TestResponse $response): void
    {
        $response->assertForbidden()->assertJsonStructure(['message'])->assertJsonMissingPath('data');
        $this->assertSame(0, DB::table('measurements')->count());
    }
    private function placeholder(TestResponse $response): void
    {
        // Report only a fixed server message classification, never a bearer or raw body.
        $message = $response->json('message');
        $known = ['Resource tidak diizinkan.','Akses perangkat tidak diizinkan.','Kredensial teknis tidak diizinkan.','Modul belum diimplementasikan.'];
        $this->assertSame(501,$response->getStatusCode(),in_array($message,$known,true)?$message:'Unexpected placeholder response status.');
        $response->assertJsonPath('implemented',false)->assertJsonPath('simulated',true);
    }
    private function rejectIssue(callable $f, string $class): void
    {
        try { $f(); } catch (\Throwable $e) { $this->assertInstanceOf($class,$e); return; }
        $this->fail('Invalid provisioning unexpectedly succeeded.');
    }
    public function test_missing_malformed_and_invalid_bearers_fail_closed(): void
    {
        $this->assertSame([], config('sanctum.guard'));
        foreach ([self::MEASURE,self::SYNC] as $path) {
            $this->postJson($path,[])->assertUnauthorized()->assertHeader('WWW-Authenticate','Bearer');
            $this->post($path,[])->assertUnauthorized(); // even without Accept JSON
        }
        foreach (['not-a-token','9223372036854775808|invalid','1|invalid'] as $bad) {
            $this->postJson(self::MEASURE,$this->measurement(),['Authorization'=>'Bearer '.$bad])->assertUnauthorized();
        }
    }
    public function test_human_session_and_human_tokens_cannot_access_technical_endpoints(): void
    {
        $this->post('/warga/login',PortalLoginFixture::payload($this->warga,self::PASSWORD))->assertRedirect('/dashboard');
        $this->withCookie(config('session.cookie'),session()->getId());
        $this->assertAuthenticatedAs($this->warga);
        $this->send(self::MEASURE,$this->measurement())->assertUnauthorized();
        $this->send(self::SYNC,$this->sync())->assertUnauthorized();
        $human=$this->warga->createToken('synthetic-human',[Tokens::MEASURE,Tokens::SYNC],now()->addHour());
        $this->send(self::MEASURE,$this->measurement(),$human)->assertForbidden();
        $this->send(self::SYNC,$this->sync(),$human)->assertForbidden();
        $this->get('/warga/identity/choose')->assertOk();
    }
    public function test_valid_scoped_bearers_reach_only_placeholder_without_clinical_writes(): void
    {
        $sensor=$this->issue($this->sensor); $gateway=$this->issue($this->gateway,[Tokens::MEASURE,Tokens::SYNC]);
        $this->denied($this->send(self::MEASURE,$this->measurement(),$sensor));
        $this->denied($this->send(self::MEASURE,$this->measurement(['device_id'=>$this->gateway->id,'parameter'=>'systolic','unit'=>'mmHg','value'=>148]),$gateway));
        $this->placeholder($this->send(self::SYNC,$this->sync(),$gateway));
        $this->placeholder($this->send(self::SYNC,$this->sync(['visit_id'=>$this->historical->id,'original_at'=>now()->subDay()->toIso8601String()]),$gateway));
        foreach (['measurements','synchronization_records','ews_assessments','audit_logs'] as $table) $this->assertSame(0,DB::table($table)->count());
        $this->assertNotNull($sensor->accessToken->fresh()->last_used_at);
        $this->assertSame('IN_PROGRESS',$this->visit->fresh()->status->value);
    }
    public function test_device_token_cannot_authenticate_human_routes(): void
    {
        $token=$this->issue($this->sensor);
        $this->denied($this->send(self::MEASURE,$this->measurement(),$token));
        Auth::forgetGuards(); Auth::shouldUse('web');
        $this->getJson('/api/v1/doctor/queue',['Authorization'=>'Bearer '.$token->plainTextToken])->assertUnauthorized();
        $this->get('/warga/identity/choose',['Authorization'=>'Bearer '.$token->plainTextToken])->assertRedirect('/warga/login');
        $this->assertGuest('web');
    }
    public function test_expired_missing_and_overlong_expiry_are_rejected(): void
    {
        $name=Tokens::tokenName($this->sensor);
        foreach ([now()->subSecond(),null,now()->addDays(2)] as $expiry) {
            $token=$this->sensor->createToken($name,[Tokens::MEASURE],$expiry);
            $this->send(self::MEASURE,$this->measurement(),$token)->assertUnauthorized();
        }
        $token=$this->issue($this->sensor,[Tokens::MEASURE],1);
        $this->travel(60)->seconds();
        try { $this->send(self::MEASURE,$this->measurement(),$token)->assertUnauthorized(); }
        finally { $this->travelBack(); }
    }
    public function test_provisioning_is_restricted_and_stores_only_hashed_secret(): void
    {
        $token=$this->issue($this->sensor,[Tokens::MEASURE],30); $record=$token->accessToken->fresh();
        $this->assertSame($this->sensor->id,$record->tokenable_id);
        $this->assertSame(Tokens::tokenName($this->sensor),$record->name);
        $this->assertSame([Tokens::MEASURE],$record->abilities);
        $this->assertTrue(hash_equals(hash('sha256',explode('|',$token->plainTextToken,2)[1]),$record->token));
        $this->assertNotNull($record->expires_at);
        foreach ([[],['*'],[Tokens::SYNC],[Tokens::MEASURE,Tokens::MEASURE],['unknown']] as $abilities) {
            $this->rejectIssue(fn()=>$this->issue($this->sensor,$abilities),\InvalidArgumentException::class);
        }
        foreach ([0,1441] as $ttl) $this->rejectIssue(fn()=>$this->issue($this->sensor,[Tokens::MEASURE],$ttl),\InvalidArgumentException::class);
        $this->sensor->forceFill(['is_authorized'=>false])->save();
        $this->rejectIssue(fn()=>$this->issue($this->sensor),\RuntimeException::class);
        $this->assertSame(1,DB::table('personal_access_tokens')->count());
        $old=config('database.connections.pgsql.database'); config(['database.connections.pgsql.database'=>'sehati_dev']);
        try { $this->rejectIssue(fn()=>$this->issue($this->gateway),\RuntimeException::class); }
        finally { config(['database.connections.pgsql.database'=>$old]); }
        $this->assertSame(1,DB::table('personal_access_tokens')->count());
    }
    public function test_revocation_is_device_scoped_and_replay_is_rejected(): void
    {
        $token=$this->issue($this->sensor); $other=$this->issue($this->otherDevice);
        $this->denied($this->send(self::MEASURE,$this->measurement(),$token));
        $this->assertFalse($this->tokens->revoke($this->otherDevice->id,$token->accessToken->id));
        $this->assertTrue($this->tokens->revoke($this->sensor->id,$token->accessToken->id));
        $this->assertFalse($this->tokens->revoke($this->sensor->id,$token->accessToken->id));
        $this->send(self::MEASURE,$this->measurement(),$token)->assertUnauthorized();
        $this->denied($this->send(self::MEASURE,$this->measurement(['device_id'=>$this->otherDevice->id,'visit_id'=>$this->otherVisit->id]),$other));
    }
    public function test_ability_whitelist_and_gateway_only_sync(): void
    {
        $measure=$this->issue($this->gateway,[Tokens::MEASURE]); $sync=$this->issue($this->gateway,[Tokens::SYNC]);
        $this->send(self::SYNC,$this->sync(),$measure)->assertForbidden();
        $this->send(self::MEASURE,$this->measurement(['device_id'=>$this->gateway->id]),$sync)->assertForbidden();
        foreach ([['*'],[Tokens::MEASURE,'unapproved'],[]] as $abilities) {
            $bad=$this->gateway->createToken(Tokens::tokenName($this->gateway),$abilities,now()->addHour());
            $this->send(self::SYNC,$this->sync(),$bad)->assertForbidden();
        }
        $bad=$this->sensor->createToken(Tokens::tokenName($this->sensor),[Tokens::SYNC],now()->addHour());
        $this->send(self::SYNC,$this->sync(),$bad)->assertForbidden();
        $unbound=$this->sensor->createToken('unbound',[Tokens::MEASURE],now()->addHour());
        $this->send(self::MEASURE,$this->measurement(),$unbound)->assertForbidden();
    }
    public function test_device_status_kiosk_status_and_reassignment_are_rechecked(): void
    {
        $token=$this->issue($this->sensor);
        foreach (['DISCONNECTED','ERROR'] as $state) {
            $this->sensor->forceFill(['status'=>$state])->save();
            $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
        }
        $this->sensor->forceFill(['status'=>'READY','is_authorized'=>false])->save();
        $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
        $this->sensor->forceFill(['is_authorized'=>true])->save();
        $this->kiosk->forceFill(['status'=>'INACTIVE'])->save();
        $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
        $this->kiosk->forceFill(['status'=>'ACTIVE'])->save();
        $this->sensor->forceFill(['kiosk_id'=>$this->otherKiosk->id])->save();
        $body=$this->measurement(['visit_id'=>$this->otherVisit->id]);
        $this->send(self::MEASURE,$body,$token)->assertForbidden();
        $this->denied($this->send(self::MEASURE,$body,$this->issue($this->sensor)));
    }
    public function test_cross_resource_and_closed_screening_session_are_denied(): void
    {
        $token=$this->issue($this->sensor); $sync=$this->issue($this->gateway,[Tokens::SYNC]);
        $this->denied($this->send(self::MEASURE,$this->measurement(),$token));
        foreach ([['visit_id'=>$this->otherVisit->id],['visit_id'=>(string)Str::uuid()],['device_id'=>$this->otherDevice->id],['kiosk_id'=>$this->otherKiosk->id],['visit_id'=>$this->historical->id],['parameter'=>'weight','unit'=>'kg']] as $change) {
            $this->send(self::MEASURE,$this->measurement($change),$token)->assertForbidden();
        }
        $this->send(self::SYNC,$this->sync(['visit_id'=>$this->otherVisit->id]),$sync)->assertForbidden();
        $this->send(self::SYNC,$this->sync(['device_id'=>$this->sensor->id]),$sync)->assertForbidden();
        $this->screen->forceFill(['closed_at'=>now(),'closed_by_user_id'=>$this->warga->id,'close_reason'=>'COMPLETED'])->save();
        $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
    }
    public function test_measurement_envelope_validates_body_units_time_and_quality(): void
    {
        $token=$this->issue($this->sensor);
        foreach ([['event_id'=>'not-a-uuid'],['visit_id'=>'bad'],['device_id'=>0],['parameter'=>'glucose'],['unit'=>'kg'],['quality'=>'UNKNOWN'],['value'=>null],['quality'=>'UNAVAILABLE','value'=>98],['measured_at'=>'2026-10-08'],['measured_at'=>now()->addHour()->toIso8601String()]] as $change) {
            $this->send(self::MEASURE,$this->measurement($change),$token)->assertUnprocessable();
        }
        $missing=$this->measurement(); unset($missing['visit_id']);
        $this->send(self::MEASURE.'?visit_id='.$this->visit->id,$missing,$token)->assertUnprocessable();
        $this->send(self::MEASURE,$this->measurement(['quality'=>'UNAVAILABLE','value'=>null]),$token)->assertUnprocessable();
    }
    public function test_sync_envelope_is_validated_without_processing_nested_payload(): void
    {
        $token=$this->issue($this->gateway,[Tokens::SYNC]);
        foreach ([['payload'=>'invalid'],['payload'=>['list']],['version'=>''],['original_at'=>'bad'],['event_id'=>'bad']] as $change) {
            $this->send(self::SYNC,$this->sync($change),$token)->assertUnprocessable();
        }
        $this->placeholder($this->send(self::SYNC,$this->sync(),$token));
        $this->assertSame(0,DB::table('synchronization_records')->count());
    }
    public function test_rate_limit_is_shared_per_device_not_per_token(): void
    {
        $a=$this->issue($this->sensor); $b=$this->issue($this->sensor); $other=$this->issue($this->otherDevice);
        for ($i=0;$i<60;$i++) $this->send(self::MEASURE,$this->measurement(),$i%2===0?$a:$b)->assertForbidden();
        $this->send(self::MEASURE,$this->measurement(),$b)->assertStatus(429)->assertHeader('Retry-After');
        $this->denied($this->send(self::MEASURE,$this->measurement(['device_id'=>$this->otherDevice->id,'visit_id'=>$this->otherVisit->id]),$other));
    }
    public function test_measurement_scope_uses_absolute_time_across_database_timezones(): void
    {
        $token=$this->issue($this->sensor);
        $originalZone=DB::selectOne("SELECT current_setting('TimeZone') AS zone")->zone;
        $opened=$this->screen->fresh()->opened_at->toIso8601String();
        $started=$this->visit->fresh()->started_at->toIso8601String();
        try {
            foreach (['UTC','Asia/Jakarta','Pacific/Honolulu'] as $zone) {
                // Transaction-local setting; never ALTER DATABASE or change global configuration.
                DB::selectOne("SELECT set_config('TimeZone', ?, true) AS zone",[$zone]);
                $this->assertSame($zone,DB::selectOne("SELECT current_setting('TimeZone') AS zone")->zone);
                $this->denied($this->send(self::MEASURE,$this->measurement(),$token));
                $this->screen->forceFill(['opened_at'=>now()->addMinute()->toIso8601String()])->save();
                $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
                $this->screen->forceFill(['opened_at'=>$opened])->save();
                $this->visit->forceFill(['started_at'=>now()->addMinute()->toIso8601String()])->save();
                $this->send(self::MEASURE,$this->measurement(),$token)->assertForbidden();
                $this->visit->forceFill(['started_at'=>$started])->save();
                $this->denied($this->send(self::MEASURE,$this->measurement(),$token));
            }
        } finally {
            DB::selectOne("SELECT set_config('TimeZone', ?, true) AS zone",[$originalZone]);
        }
    }
    public function test_unauthenticated_requests_are_also_rate_limited(): void
    {
        for ($i=0;$i<120;$i++) $this->postJson($i%2===0?self::MEASURE:self::SYNC,[])->assertUnauthorized();
        $this->postJson(self::SYNC,[])->assertStatus(429)->assertHeader('Retry-After');
        $this->getJson('/api/v1/health')->assertOk();
    }
}
