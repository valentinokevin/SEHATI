# Tests — isolated local PostgreSQL

Use PHP 8.4 and locked dependencies. PHPUnit configuration deliberately forces the testing database, not the active Neon development database. Use a dedicated local PostgreSQL 16 instance at `127.0.0.1:5432`, database `sehati_test`, role `postgres` and the synthetic test-only password configured in `phpunit.xml` (also used by the CI PostgreSQL service). Never reuse this password for development, Preview or Production. Do not run tests against shared or real data.

Before running tests:

1. Verify `phpunit.xml` forces APP_ENV=testing, DB_CONNECTION=pgsql, DB_HOST=127.0.0.1, DB_PORT=5432, DB_DATABASE=sehati_test, DB_USERNAME=postgres, DB_URL empty, DB_SSLMODE=disable, SESSION_DRIVER=array, CACHE_STORE=array, QUEUE_CONNECTION=sync, APP_DEBUG=false, and the dedicated testing password. Verify no conflicting `.env.local`, unexpected `.env.testing` or cached config.
2. Bootstrap Laravel with the verified PHPUnit environment applied and check actual database identity with `SELECT current_database(), current_user, host(inet_server_addr()), inet_server_port()`; require `sehati_test`, `postgres`, `127.0.0.1`, `5432`. Check zero users (if users table exists). Stop if any value differs. Do not run a destructive command to repair a mismatch.
3. Run tests using the verified isolated environment. Tests may create/migrate/reset test tables, so the test database must be disposable.

```bash
php vendor/bin/phpunit --testsuite Unit
php vendor/bin/phpunit tests/Feature/FoundationTest.php
php vendor/bin/phpunit tests/Feature/AuthenticationTest.php
php vendor/bin/phpunit --testdox
```

Expected final foundation baseline: 2 unit tests / 4 assertions, 5 foundation tests / 8 assertions, 5 authentication tests / 78 assertions; full suite 12 / 90. Check actual database identity and zero residual users again; verify `.env` and `phpunit.xml` unchanged. If counts or test outcomes change, review before acceptance.

Latest local execution (11 December 2026): PHPUnit 12.5.48, PHP 8.4.28, 12 tests / 90 assertions PASS, 2.774 seconds, 48.50 MB, isolation 13/13 and environment preservation 6/6. The hardened CI definition (`.github/workflows/ci.yml`, C.2.2) explicitly sets the isolated testing environment for all job steps and verifies Laravel configuration and the actual database name, role and server port before migration. The PostgreSQL 16 service is disposable; no Neon secrets are needed. The workflow uses pinned actions, read-only contents permission, no persisted checkout credentials and a 15-minute job timeout. Actual GitHub Actions execution remains pending C.4. Do not run CI migration against the local development database or assume PHPUnit overrides apply to a separate Artisan command.

P01–P09, EWS, concurrency, complete domain workflows and clinical validation remain planned, not passed. See master §37 and `docs/VALIDATION.md`.
