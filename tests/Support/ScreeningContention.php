<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\DB;
use Symfony\Component\Process\Process;

trait ScreeningContention
{
    /** Wait for a real blocked backend. No session data is written to argv or files. */
    private function contend(string $table, string $column, mixed $id, array $requests, ?\Closure $during = null, bool $verifyQueue = false): array
    {
        self::assertSame(0, DB::transactionLevel());
        $peer = $this->peer();
        $workers = [];
        $previous = null;
        $holder = $verifyQueue ? $peer->selectOne('select pg_backend_pid() as pid')->pid : null;
        $peer->beginTransaction();
        try {
            self::assertNotNull($peer->table($table)->where($column, $id)->lockForUpdate()->first());
            foreach ($requests as $request) {
                [$b,$uri,$body] = $request;
                $worker = new Process([PHP_BINARY, base_path('tests/Support/screening_worker.php')], base_path());
                $workers[] = $worker;
                $worker->setInput(json_encode(['cookie' => $b['cookie'] ?? null, 'csrf' => $b['csrf'] ?? null, 'bearer' => $b['bearer'] ?? null, 'uri' => self::BASE.$uri, 'body' => $body,
                    'review_database' => $this->reviewDatabase ?? null, 'at' => now()->timestamp + ($request[4] ?? 0), 'advance' => $request[3] ?? 0], JSON_THROW_ON_ERROR));
                $worker->setTimeout(15)->start();
                $deadline = hrtime(true) + 6_000_000_000;
                $blocked = false;
                while ($worker->isRunning() && hrtime(true) < $deadline) {
                    $pid = (int) $worker->getOutput();
                    if ($pid > 0 && ($verifyQueue
                        ? DB::selectOne('select ?::int = any(pg_blocking_pids(?::int)) as waiting', [$previous ?? $holder, $pid])->waiting
                        : DB::selectOne('select cardinality(pg_blocking_pids(?))>0 as waiting', [$pid])->waiting)) {
                        $blocked = true;
                        break;
                    }
                    usleep(10000);
                }
                self::assertTrue($blocked);
                $previous = $pid;
            }
            if ($during) {
                $during($peer);
            }
            $peer->commit();

            return array_map(function ($worker) {
                self::assertSame(0, $worker->wait());

                return (int) explode("\n", $worker->getOutput())[1];
            }, $workers);
        } finally {
            if ($peer->transactionLevel()) {
                $peer->rollBack();
            }
            foreach ($workers as $worker) {
                if ($worker->isRunning()) {
                    $worker->wait();
                }
            }
        }
    }
}
