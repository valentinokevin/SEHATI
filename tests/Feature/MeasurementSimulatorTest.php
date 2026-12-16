<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\Support\MeasurementScenario;

final class MeasurementSimulatorTest extends MeasurementScenario
{
    public static function demos(): iterable
    {
        foreach (['complete' => 7, 'abnormal' => 7, 'missing' => 6, 'missing-height' => 6, 'partial' => 1,
            'failure' => 1, 'invalid' => 0, 'duplicate' => 1, 'conflict' => 1] as $scenario => $count) {
            yield $scenario => [$scenario, $count];
        }
    }

    private function execute(string $scenario, string $run, int $exit, int $last): void
    {
        $tokens = DB::table('personal_access_tokens')->orderBy('id')->pluck('id')->all();
        $process = new Process([PHP_BINARY, 'artisan', 'sehati:measure', $this->visit, (string) $this->gateway, $scenario, $run], base_path());
        $process->setTimeout(40)->run();
        self::assertSame($exit, $process->getExitCode());
        self::assertSame($tokens, DB::table('personal_access_tokens')->orderBy('id')->pluck('id')->all());
        self::assertSame('', $process->getErrorOutput());
        self::assertMatchesRegularExpression('/^(?:[a-z0-9]+ HTTP [0-9]{3}\s+)+(?:Simulation refused or incomplete\.\s*)?$/D', trim($process->getOutput())."\n");
        self::assertStringContainsString("HTTP $last", $process->getOutput());
    }

    #[DataProvider('demos')]
    public function test_loopback(string $scenario, int $count): void
    {
        $this->ready();
        $this->execute($scenario, 'demo', 0, match ($scenario) {
            'invalid' => 422, 'duplicate' => 200, 'conflict' => 409, default => 201,
        });
        $this->counts($count);
        $this->send($this->w, $this->endpoint('validation'))->assertOk()
            ->assertJsonPath('data.measurement_complete', $count === 7);
        if ($scenario === 'duplicate') {
            $this->execute($scenario, 'demo', 0, 200);
            $this->execute($scenario, 'other', 1, 409);
            $this->counts(1);
        } elseif ($scenario === 'failure') {
            self::assertSame('DEVICE_ERROR', DB::table('measurements')->value('error_reason'));
        }
    }

    public function test_router_exception(): void
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $host = stream_socket_get_name($socket, false);
        fclose($socket);
        $tokens = DB::table('personal_access_tokens')->orderBy('id')->pluck('id')->all();
        // Child-only unsafe debug configuration must be rejected by actual SeedSafety.
        $server = new Process([PHP_BINARY, '-S', $host, app_path('Services/Measurement/server.php')], base_path(),
            ['APP_DEBUG' => 'true', 'SEHATI_RUN' => 'CANARY', 'PHP_CLI_SERVER_WORKERS' => false]);
        $server->disableOutput()->start();
        try {
            $deadline = hrtime(true) + 5_000_000_000;
            do {
                try {
                    $response = \Illuminate\Support\Facades\Http::withOptions(['allow_redirects' => false, 'proxy' => ''])
                        ->timeout(2)->get("http://$host/__ready");
                    break;
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    self::assertTrue($server->isRunning() && hrtime(true) < $deadline);
                    usleep(25000);
                }
            } while (true);
            self::assertSame(503, $response->status());
            self::assertSame('', $response->body());
            self::assertSame($tokens, DB::table('personal_access_tokens')->orderBy('id')->pluck('id')->all());
        } finally {
            $server->stop(1);
        }
        self::assertFalse($server->isRunning());
    }
}
