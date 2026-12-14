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


## Current F1 local regression baseline — 12 December 2026

Supersedes the older 12-test target. F1.3.4 Revision 1: PHP 8.4.28, PHPUnit 12.5.48, 79 tests / 11,413 assertions PASS (49.066 s, 58.50 MB on owner laptop); targeted FoundationSecurityGateTest 13 / 2,149 PASS. Before and after: PostgreSQL 16 `sehati_test`, role `postgres`, loopback 5432, public schema, 32 application tables / 354 columns / 195 new named constraints / 73 explicit new indexes, zero application rows. Eight migrations total. Use the approved isolated database guard and do not run on development, Preview or Production. No reset or migrate:fresh is necessary to reproduce the accepted local baseline.

The external F1.2.1 migration verifier and F1.3.4 Revision 1 installer/audit scripts were used to establish evidence; they are not repository runtime dependencies. Fresh CI provisions a disposable postgres:16 service, resolves its internal address into SEHATI_CI_DB_SERVER_ADDR, verifies configuration and identity, migrates all eight files, then runs the full suite. The current workflow is unchanged; cumulative CI has not yet run. `SeedSafety::testing()` checks actual PostgreSQL identity/version/schema and permits the CI address only in GitHub Actions. Some isolated tests use database-backed sessions within a transaction. The intentional synthetic exception canary may emit a stack trace in test logs; successful assertions establish HTTP response privacy, not log redaction. Never include real credentials or patient data in logs. P01–P09 full workflows and clinical validation remain outstanding.

## F1.4.2 — Authentication Refinement (14 December 2026, draft)

F1.4.6: retain previous regression/security coverage; adapt role-specific login helpers and exact route inventory; add AUTH-T01–08 from AUTHENTICATION_CONTRACT.md including shared cross-route throttling, privacy, fixture replay, staff regression, session and browser smoke. No isolated test environment change; never use Neon/shared DB for destructive tests. Record actual counts after execution.
