<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Device;
use App\Services\Auth\DeviceTokenService as Tokens;
use App\Services\Measurement\{Catalog, Ingestion};
use App\Services\Screening\VisitCare;
use Database\Seeders\SeedSafety;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB, Http};
use Illuminate\Support\Str;
use Ramsey\Uuid\Uuid;
use Symfony\Component\Process\Process;

final class SimulateMeasurements extends Command
{
    protected $signature = 'sehati:measure {visit} {gateway} {scenario} {run}';
    protected $description = 'Deliver a deterministic synthetic measurement scenario on isolated testing loopback';

    public function handle(Tokens $tokens): int
    {
        $server = $issued = null;
        $success = false;
        try {
            if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing' || !Str::isUuid($this->argument('visit'))
                || !preg_match('/^[1-9][0-9]{0,17}$/D', $this->argument('gateway'))
                || !preg_match('/^[a-zA-Z0-9_-]{1,48}$/D', $this->argument('run'))) {
                throw new \LogicException();
            }
            $device = (int) $this->argument('gateway');
            $visit = strtolower($this->argument('visit'));
            SeedSafety::testing();
            $socket = stream_socket_server('tcp://127.0.0.1:0');
            $host = stream_socket_get_name($socket, false);
            fclose($socket);
            $nonce = bin2hex(random_bytes(24));
            $server = new Process([PHP_BINARY, '-S', $host, app_path('Services/Measurement/server.php')], base_path(),
                ['SEHATI_RUN' => $nonce, 'PHP_CLI_SERVER_WORKERS' => false]);
            $server->disableOutput()->start();
            $client = Http::withOptions(['allow_redirects' => false, 'proxy' => ''])->timeout(6)->connectTimeout(1);
            $deadline = hrtime(true) + 5_000_000_000;
            do {
                try {
                    $check = $client->get("http://$host/__ready");
                    if (!$check->ok() || !hash_equals(hash('sha256', $nonce), $check->body())) {
                        throw new \LogicException();
                    }
                    break;
                } catch (\Illuminate\Http\Client\ConnectionException) {
                    if (!$server->isRunning() || hrtime(true) >= $deadline) {
                        throw new \LogicException();
                    }
                    usleep(25000);
                }
            } while (true);
            [$events, $issued] = DB::transaction(function () use ($visit, $device, $tokens) {
                DB::statement("SET LOCAL lock_timeout = '3s'");
                $gateway = Device::query()->lockForUpdate()->findOrFail($device);
                if ($gateway->device_type->value !== 'GATEWAY') {
                    throw new \LogicException();
                }
                $graph = Ingestion::eligible($visit, $gateway);
                VisitCare::operationalPlan($graph);
                $events = $this->events($visit, $device, gmdate('c', strtotime($graph->visit->started_at)));

                return [$events, $tokens->issue($device, [Tokens::MEASURE], 2)];
            });
            $client->withToken($issued->plainTextToken)->withHeaders(['X-Sehati-Run' => $nonce]);
            foreach ($events as [$event, $expected]) {
                if (!$server->isRunning()) {
                    throw new \LogicException();
                }
                $response = $client->post("http://$host/api/v1/iot/measurements", $event);
                $this->line($event['parameter'].' HTTP '.$response->status());
                $replay = $expected === 201 && $response->ok() && $response->json('data.status') === 'duplicate';
                if ((!$replay && $response->status() !== $expected) || ($expected < 300 && $response->json('data.event_id') !== $event['event_id'])) {
                    throw new \LogicException();
                }
            }
            $success = true;
        } catch (\Throwable) {
            $this->error('Simulation refused or incomplete.');
        } finally {
            try {
                if ($issued && !$tokens->revoke($device, $issued->accessToken->id)) {
                    throw new \LogicException();
                }
            } catch (\Throwable) {
                $this->error('Credential cleanup unconfirmed.');
                $success = false;
            } finally {
                $server?->stop(1);
            }
        }

        return $success ? self::SUCCESS : self::FAILURE;
    }

    private function events(string $visit, int $device, string $start): array
    {
        $scenario = $this->argument('scenario');
        $prefix = implode('/', ['sehati-v1', $visit, $device, $scenario, $this->argument('run')]);
        $id = fn ($key) => Uuid::uuid5(Uuid::NAMESPACE_URL, "$prefix/$key")->toString();
        $all = ['systolic' => 120, 'diastolic' => 80, 'spo2' => 98, 'pulse' => 70,
            'temperature' => 36.5, 'weight' => 64, 'height' => 170];
        $samples = match ($scenario) {
            'complete' => $all,
            'abnormal' => ['systolic' => 210, 'spo2' => 82] + $all,
            'missing' => array_diff_key($all, ['weight' => true]),
            'missing-height' => array_diff_key($all, ['height' => true]),
            'partial' => ['diastolic' => 80],
            'failure' => ['temperature' => null],
            'invalid' => ['spo2' => 101],
            'duplicate', 'conflict' => ['temperature' => 36.5],
            default => throw new \LogicException(),
        };
        $events = [];
        foreach ($samples as $p => $value) {
            [$family, $unit] = Catalog::PARAMETERS[$p];
            $body = ['event_id' => $id($p), 'device_id' => $device, 'visit_id' => $visit, 'parameter' => $p,
                'measured_at' => $start, 'value' => $value, 'unit' => $unit, 'quality' => $value === null ? 'RETRY_REQUIRED' : 'VALID'];
            if ($value === null) {
                $body['error_code'] = 'DEVICE_ERROR';
            }
            if (Catalog::pair($p)) {
                $body['acquisition_id'] = $id($family);
            }
            $events[] = [$body, $scenario === 'invalid' ? 422 : 201];
            if ($scenario === 'duplicate') {
                $events[] = [$body, 200];
            } elseif ($scenario === 'conflict') {
                $events[] = [['value' => 37] + $body, 409];
            }
        }

        return $events;
    }
}
