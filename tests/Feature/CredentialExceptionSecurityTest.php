<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Auth\SessionSecurity;
use Database\Seeders\SeedSafety;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\{DB, Log};
use Illuminate\Testing\TestResponse;
use Monolog\Formatter\{FormatterInterface, LineFormatter, NormalizerFormatter};
use Monolog\Handler\{FormattableHandlerInterface, TestHandler};
use Monolog\Logger;
use PDOException;
use RuntimeException;
use Tests\TestCase;

/**
 * Exercise actual credential HTTP boundaries and capture logs in memory.
 * All fault-injection inputs are synthetic and transaction-scoped.
 */
final class CredentialExceptionSecurityTest extends TestCase
{
    private const PASSWORD = 'SyntheticLogProbePassword123';
    private const TRACE_CANARY = 'SYNTHETIC_TRACE_ARGUMENT_CANARY';
    private const SQL_CANARY = 'SYNTHETIC_SQL_EXCEPTION_CANARY';
    private const DRIVER_CANARY = 'SYNTHETIC_DRIVER_EXCEPTION_CANARY';
    private const ALIAS_CANARY = 'SYNTHETIC_REQUEST_ALIAS_CANARY';

    private bool $started = false;

    private ?Logger $logger = null;

    private ?TestHandler $capture = null;

    private ?FormatterInterface $originalFormatter = null;

    private array $originalHandlers = [];

    protected function setUp(): void
    {
        parent::setUp();

        SeedSafety::testing();

        foreach (DB::select("
            SELECT tablename
            FROM pg_tables
            WHERE schemaname = 'public'
              AND tablename <> 'migrations'
        ") as $table) {
            $this->assertSame(
                0,
                DB::table($table->tablename)->count(),
                'Isolated database must be empty.'
            );
        }

        DB::beginTransaction();

        $this->started = true;

        $this->withoutVite();
        $this->withCredentials();
    }

    protected function tearDown(): void
    {
        try {
            if ($this->logger !== null) {
                $this->logger->setHandlers(
                    $this->originalHandlers
                );
            }

            $this->capture?->clear();

            if ($this->started) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function captureApplicationLogs(): void
    {
        $logger = Log::channel()->getLogger();

        $this->assertInstanceOf(Logger::class, $logger);

        $this->logger = $logger;

        $this->originalHandlers = $logger->getHandlers();

        foreach ($this->originalHandlers as $handler) {
            if ($handler instanceof FormattableHandlerInterface) {
                $this->originalFormatter = $handler->getFormatter();
                break;
            }
        }

        $this->capture = new TestHandler();

        // Preserve actual Laravel reporting, but replace log destinations
        // with an in-memory handler for this test only.
        $logger->setHandlers([$this->capture]);
    }

    private function account(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'password' => self::PASSWORD,
        ]);
    }

    private function assertNoCanaries(
        string $output,
        array $canaries
    ): void {
        foreach ($canaries as $canary) {
            $this->assertFalse(
                str_contains($output, $canary),
                'Sensitive synthetic value appeared in output.'
            );
        }
    }

    private function assertSanitizedReport(
        string $expectedMessage,
        array $additionalCanaries = []
    ): void {
        $this->assertNotNull($this->capture);

        $records = $this->capture->getRecords();

        $this->assertNotEmpty(
            $records,
            'Exception reporting must remain functional.'
        );

        $canaries = array_merge([
            self::PASSWORD,
            self::TRACE_CANARY,
            self::SQL_CANARY,
            self::DRIVER_CANARY,
            self::ALIAS_CANARY,
        ], $additionalCanaries);

        $normalizer = new NormalizerFormatter();

        $formatter = new LineFormatter(
            null,
            null,
            true,
            true
        );

        $formatter->includeStacktraces(true);

        $matched = 0;

        foreach ($records as $record) {
            $this->assertNoCanaries(
                $record->message,
                $canaries
            );

            $this->assertNoCanaries(
                json_encode(
                    $normalizer->format($record),
                    JSON_THROW_ON_ERROR
                ),
                $canaries
            );

            $this->assertNoCanaries(
                $formatter->format($record),
                $canaries
            );

            // Also exercise the configured logger's original formatter
            // where the handler exposes one.
            if ($this->originalFormatter !== null) {
                $formatted = $this->originalFormatter->format($record);

                $this->assertNoCanaries(
                    is_string($formatted)
                        ? $formatted
                        : json_encode($formatted, JSON_THROW_ON_ERROR),
                    $canaries
                );
            }

            if ($record->message !== $expectedMessage) {
                continue;
            }

            $matched++;

            $exception = $record->context['exception'] ?? null;

            $this->assertInstanceOf(
                RuntimeException::class,
                $exception
            );

            $this->assertSame(
                RuntimeException::class,
                get_class($exception)
            );

            $this->assertNull(
                $exception->getPrevious(),
                'Original sensitive exception must not be chained.'
            );

            $this->assertTraceArgumentProtection($exception);

            $this->assertNoCanaries(
                (string) $exception,
                $canaries
            );
        }

        $this->assertSame(
            1,
            $matched,
            'Expected sanitized exception must be reported exactly once.'
        );
    }

    private function assertGenericFailure(
        TestResponse $response,
        array $canaries
    ): void {
        $response->assertStatus(500)
            ->assertExactJson([
                'message' => 'Terjadi kesalahan pada server.',
            ]);

        $this->assertStringContainsString(
            'no-store',
            (string) $response->headers->get('Cache-Control')
        );

        $this->assertNoCanaries(
            $response->getContent(),
            $canaries
        );

        $this->assertGuest();

        $this->assertNull(
            session()->get(SessionSecurity::ACTIVE)
        );

        $this->assertNull(
            session()->get(SessionSecurity::HISTORY)
        );
    }

    /**
     * PHP can retain file inclusion metadata even when ordinary
     * exception arguments are suppressed.
     *
     * Only the known PHPUnit runner files may appear in those frames.
     */
    private function assertTraceArgumentProtection(
        \Throwable $exception
    ): void {
        $this->assertTrue(
            (bool) ini_get('zend.exception_ignore_args')
        );

        $allowedFiles = array_filter([
            realpath(base_path('vendor/bin/phpunit')),
            realpath(base_path('vendor/phpunit/phpunit/phpunit')),
        ]);

        $this->assertNotEmpty($allowedFiles);

        foreach ($exception->getTrace() as $frame) {
            if (!array_key_exists('args', $frame)) {
                $this->assertArrayNotHasKey('args', $frame);
                continue;
            }

            $function = $frame['function'] ?? '';

            $this->assertTrue(
                in_array(
                    $function,
                    ['include', 'include_once', 'require', 'require_once'],
                    true
                ) && !isset($frame['class']),
                'Unexpected ordinary function arguments in exception trace.'
            );

            $args = $frame['args'];

            $this->assertTrue(
                is_array($args)
                && array_is_list($args)
                && count($args) === 1
                && is_string($args[0]),
                'Unexpected file inclusion argument structure.'
            );

            $this->assertTrue(
                in_array(
                    realpath($args[0]),
                    $allowedFiles,
                    true
                ),
                'Unexpected file inclusion target in exception trace.'
            );

            $this->assertNoCanaries(
                $args[0],
                [
                    self::PASSWORD,
                    self::TRACE_CANARY,
                    self::SQL_CANARY,
                    self::DRIVER_CANARY,
                    self::ALIAS_CANARY,
                ]
            );

            fwrite(
                STDERR,
                "TRACE CHECK: Known PHPUnit inclusion metadata verified.\n"
            );
        }
    }

    private function raiseOrdinaryException(string $argument): void
    {
        throw new RuntimeException(
            'Synthetic ordinary exception probe.'
        );
    }

    public function test_bootstrap_suppresses_arguments_and_preserves_reporting(): void
    {
        $this->assertTrue(
            (bool) ini_get('zend.exception_ignore_args')
        );

        $this->captureApplicationLogs();

        try {
            $this->raiseOrdinaryException(
                self::TRACE_CANARY
            );
        } catch (RuntimeException $exception) {
            $this->assertNotEmpty(
                $exception->getTrace()
            );

            $this->assertTraceArgumentProtection($exception);

            report($exception);
        }

        $this->assertSanitizedReport(
            'Synthetic ordinary exception probe.'
        );
    }

    private function exerciseLookupFailure(string $role): void
    {
        $user = $this->account($role);

        $payload = PortalLoginFixture::payload(
            $user,
            self::PASSWORD
        );

        $field = $role === 'WARGA' ? 'nik' : 'email';

        $identity = $payload[$field];

        $before = $user->fresh()->getRawOriginal('password');

        $this->captureApplicationLogs();

        $injected = false;

        DB::connection()->beforeExecuting(
            function (
                string $sql,
                array $bindings
            ) use (&$injected, $identity): void {
                if (
                    $injected
                    || !str_starts_with(
                        strtolower(ltrim($sql)),
                        'select '
                    )
                    || !str_contains($sql, '"users"')
                    || !in_array($identity, $bindings, true)
                ) {
                    return;
                }

                $injected = true;

                // Simulate a driver failure at the actual credential query.
                // The query itself is not executed.
                $exception = new QueryException(
                    'pgsql',
                    $sql.' /* '.self::SQL_CANARY.' */',
                    $bindings,
                    new PDOException(self::DRIVER_CANARY)
                );

                $this->assertTrue(
                    str_contains(
                        $exception->getMessage(),
                        $identity
                    ),
                    'Fault injection must contain the sensitive binding.'
                );

                throw $exception;
            }
        );

        $response = $this->postJson(
            PortalLoginFixture::path($user),
            $payload + [
                'credential_alias' => self::ALIAS_CANARY,
            ]
        );

        $this->assertTrue(
            $injected,
            'Credential lookup fault must be reached.'
        );

        $this->assertGenericFailure(
            $response,
            [$identity, self::PASSWORD, $before]
        );

        $this->assertSanitizedReport(
            'Credential lookup unavailable.',
            [$identity, $before]
        );

        $this->assertTrue(
            hash_equals(
                $before,
                $user->fresh()->getRawOriginal('password')
            )
        );
    }

    public function test_warga_lookup_exception_is_sanitized(): void
    {
        $this->exerciseLookupFailure('WARGA');
    }

    public function test_staff_lookup_exception_is_sanitized(): void
    {
        $this->exerciseLookupFailure('DOKTER');
    }

    private function exerciseMaintenanceFailure(string $role): void
    {
        config([
            'hashing.rehash_on_login' => true,
        ]);

        $user = $this->account($role);

        $payload = PortalLoginFixture::payload(
            $user,
            self::PASSWORD
        );

        $field = $role === 'WARGA' ? 'nik' : 'email';

        $identity = $payload[$field];

        // Install a legacy hash only on this synthetic test account.
        $legacy = password_hash(
            self::PASSWORD,
            PASSWORD_BCRYPT,
            ['cost' => 10]
        );

        $this->assertIsString($legacy);

        $this->assertSame(
            1,
            DB::table('users')
                ->where('id', $user->id)
                ->update(['password' => $legacy])
        );

        $this->captureApplicationLogs();

        $injected = false;
        $attemptedHash = null;

        DB::connection()->beforeExecuting(
            function (
                string $sql,
                array $bindings
            ) use (&$injected, &$attemptedHash): void {
                if (
                    $injected
                    || !str_starts_with(
                        strtolower(ltrim($sql)),
                        'update '
                    )
                    || !str_contains($sql, '"users"')
                    || !str_contains($sql, '"password"')
                ) {
                    return;
                }

                foreach ($bindings as $binding) {
                    if (
                        is_string($binding)
                        && str_starts_with($binding, '$2y$')
                    ) {
                        $attemptedHash = $binding;
                        break;
                    }
                }

                $this->assertIsString(
                    $attemptedHash
                );

                $injected = true;

                $exception = new QueryException(
                    'pgsql',
                    $sql.' /* '.self::SQL_CANARY.' */',
                    $bindings,
                    new PDOException(self::DRIVER_CANARY)
                );

                $this->assertTrue(
                    str_contains(
                        $exception->getMessage(),
                        $attemptedHash
                    ),
                    'Fault injection must contain the attempted hash.'
                );

                throw $exception;
            }
        );

        $response = $this->postJson(
            PortalLoginFixture::path($user),
            $payload + [
                'credential_alias' => self::ALIAS_CANARY,
            ]
        );

        $this->assertTrue(
            $injected,
            'Password maintenance fault must be reached.'
        );

        $this->assertIsString(
            $attemptedHash
        );

        $this->assertGenericFailure(
            $response,
            [
                $identity,
                self::PASSWORD,
                $legacy,
                $attemptedHash,
            ]
        );

        $this->assertSanitizedReport(
            'Credential maintenance unavailable.',
            [
                $identity,
                $legacy,
                $attemptedHash,
            ]
        );

        $this->assertTrue(
            hash_equals(
                $legacy,
                $user->fresh()->getRawOriginal('password')
            ),
            'Failed maintenance must preserve the existing hash.'
        );
    }

    public function test_warga_password_maintenance_exception_is_sanitized(): void
    {
        $this->exerciseMaintenanceFailure('WARGA');
    }

    public function test_staff_password_maintenance_exception_is_sanitized(): void
    {
        $this->exerciseMaintenanceFailure('KADER');
    }
}
