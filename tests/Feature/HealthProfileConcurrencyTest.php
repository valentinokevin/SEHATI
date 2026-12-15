<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;
use Tests\Support\PatientScenario;

final class HealthProfileConcurrencyTest extends PatientScenario
{
    protected function fixtures(): void
    {
        if ($this->name() !== 'test_guardian_revocation_after_locator_blocks_child_read') {
            $this->screening(0, $this->kiosk);
            $issuer = User::factory()->create(['role' => 'KADER']);
            $this->users[] = $issuer->id;
            $this->screening(1, $this->makeKiosk($issuer), $issuer);
        }
    }

    private function mutation(int $index = 0, int $version = 0, bool $value = true): array
    {
        return [...$this->graphs[$index], json_encode(['expected_version' => $version, 'changes' => ['is_postpartum' => $value]], JSON_THROW_ON_ERROR)];
    }

    // The worker sends only a status. Neither cookie nor CSRF appears in argv or files.
    private function overlap(array $browser, array $body, \Closure $during, string $phase = 'after'): int
    {
        self::assertSame(0, DB::transactionLevel());
        $dir = sys_get_temp_dir().'/sehati-f23-'.bin2hex(random_bytes(16));
        self::assertTrue(mkdir($dir, 0700));
        $worker = new Process([PHP_BINARY, base_path('tests/Support/patient_worker.php')], base_path());
        try {
            $worker->setInput(json_encode(['cookie' => $browser['cookie'], 'csrf' => $browser['csrf'], 'at' => now()->timestamp,
                'dir' => $dir, 'phase' => $phase, 'body' => $body], JSON_THROW_ON_ERROR));
            $worker->setTimeout(20)->start();
            $deadline = hrtime(true) + 10_000_000_000;
            while (! is_file($dir.'/entered') && $worker->isRunning() && hrtime(true) < $deadline) {
                usleep(10000);
            }
            self::assertFileExists($dir.'/entered');
            $during();
            touch($dir.'/release');
            self::assertSame(0, $worker->wait());

            return (int) $worker->getOutput();
        } finally {
            if ($worker->isRunning()) {
                touch($dir.'/release');
                $worker->wait();
            }
            foreach (['entered', 'release'] as $name) {
                if (is_file($dir.'/'.$name)) {
                    unlink($dir.'/'.$name);
                }
            }
            rmdir($dir);
        }
    }

    private function noMutation(): void
    {
        self::assertSame(0, DB::table('patient_health_profiles')->count());
        self::assertSame(0, DB::table('audit_logs')->where('resource_type', 'patient_health_profile')->count());
    }

    public function test_contending_creations_and_revisions_preserve_winner(): void
    {
        $a = $this->confirm($this->login($this->guardian));
        $b = $this->confirm($this->login($this->guardian));
        foreach ([0, 1] as $expected) {
            $status = $this->overlap($a, $this->mutation(0, $expected, $expected === 1), function () use ($b, $expected) {
                $this->send($b, self::COMMAND, $this->mutation(0, $expected, $expected === 0))->assertOk()->assertJsonPath('version', $expected + 1);
            });
            self::assertSame(409, $status);
            self::assertSame($expected + 1, DB::table('audit_logs')->where('resource_type', 'patient_health_profile')->count());
        }
        self::assertSame([1 => true, 2 => false], DB::table('patient_health_profiles')->orderBy('version')->pluck('is_postpartum', 'version')->all());
    }

    public function test_different_patients_both_commit(): void
    {
        $a = $this->confirm($this->login($this->guardian));
        $b = $this->confirm($this->login($this->other));
        self::assertSame(200, $this->overlap($a, $this->mutation(), function () use ($b) {
            $this->send($b, self::COMMAND, $this->mutation(1, 0, false))->assertOk();
        }, 'parent'));
        foreach ([0, 1] as $i) {
            $profile = DB::table('patient_health_profiles')->where('patient_profile_id', $this->profiles[$i])->sole();
            self::assertSame(1, $profile->version);
            self::assertSame($i === 0, $profile->is_postpartum);
            self::assertSame($this->users[$i + 1], $profile->recorded_by_user_id);
        }
        self::assertSame(2, DB::table('audit_logs')->where('resource_type', 'patient_health_profile')->count());
    }

    public function test_effective_withdrawal_assignment_and_role_loss(): void
    {
        $a = $this->confirm($this->login($this->guardian));
        $b = $this->confirm($this->login($this->other));
        self::assertSame(403, $this->overlap($a, $this->mutation(), function () {
            self::assertSame(1, $this->peer()->table('consents')->where('id', $this->graphs[0][2])->update(['revoked_at' => now()->toIso8601String()]));
        }));
        self::assertSame(403, $this->overlap($b, $this->mutation(1), function () {
            self::assertSame(1, $this->peer()->table('kader_assignments')->where('kiosk_id', $this->kiosks[1])->update(['is_active' => false]));
        }));
        self::assertSame(1, $this->peer()->table('kader_assignments')->where('kiosk_id', $this->kiosks[1])->update(['is_active' => true]));
        self::assertSame(403, $this->overlap($b, $this->mutation(1), function () {
            self::assertSame(1, $this->peer()->table('users')->where('id', $this->other->id)->update(['role' => 'DOKTER']));
        }));
        $this->noMutation();
    }

    public function test_deleted_row_is_never_recreated(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        self::assertSame(503, $this->overlap($b, $this->mutation(), function () use ($b) {
            self::assertSame(1, $this->peer()->table('sessions')->where('id', $b['sid'])->delete());
        }, 'before'));
        self::assertFalse(DB::table('sessions')->where('id', $b['sid'])->exists());
        $this->noMutation();
    }

    public function test_logout_and_history_rotation_serialize_then_invalidate(): void
    {
        $b = $this->confirm($this->login($this->guardian));
        self::assertSame(200, $this->overlap($b, $this->mutation(), function () use ($b) {
            $this->send($b, '/logout', [])->assertStatus(409);
            $this->send($b, '/warga/history/verify', ['password' => $this->password], ['HTTP_ACCEPT' => 'application/json'])->assertStatus(409);
        }));
        $new = $this->confirm($b);
        $this->send($b, $this->path())->assertUnauthorized();
        $this->send($new, $this->path())->assertOk()->assertJsonPath('data.health_profile.version', 1);
        $this->send($new, '/logout', [])->assertRedirect();
        $this->send($new, $this->path())->assertUnauthorized();
        self::assertSame(1, DB::table('patient_health_profiles')->count());
        self::assertSame(1, DB::table('audit_logs')->where('resource_type', 'patient_health_profile')->count());
    }

    public function test_guardian_revocation_after_locator_blocks_child_read(): void
    {
        [$a,$child,$revoke] = $this->grant();
        $b = $this->login($this->guardian);
        $this->send($a, $this->path($child))->assertOk();
        self::assertSame(403,$this->overlap($a,[],function () use ($b,$revoke) {
            $this->send($b,$revoke,['reason' => 'WITHDRAWN'])->assertOk();
        },'locator'));
        $this->send($a,$this->path($child))->assertForbidden();
        $this->noMutation();
    }
}
