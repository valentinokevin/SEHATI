# F1.4.4.2–3 — Credential Core (implementation candidate)

> Historical checkpoint notice: this document preserves the
> implementation scope, test results and outstanding items recorded
> at its original checkpoint. For the current local authentication
> candidate, subsequent security remediation and remaining acceptance
> gates, see `AUTHENTICATION_CONTRACT.md` and `API_CONTRACT.md`.

Baseline: owner-local commit `a2139cd4826dee8ae249ca14b1efa9c8e60ebb99`; accepted F1.4.3 runtime evidence: 85 tests / 11,650 assertions. Target contract: `docs/AUTHENTICATION_CONTRACT.md`, still draft for owner acceptance.

## Scope

- `SyntheticNik` centralizes the three existing scenario identifiers and the test-only factory range. Existing seeder public constant and method delegate to it; fixture data, conversion logic, UUIDs and manifest remain unchanged.
- `WargaLoginRequest` validates exact ASCII string format and the existing password request limit. No HTTP route binds this request yet. Catalog eligibility is checked in the verifier, not in the syntax rule.
- `LoginCredentialVerifier` reads persisted WARGA with exact linked profile identifier, or persisted KADER/DOKTER with exact email. It verifies Laravel hashes and executes a dummy bcrypt check for missing/ineligible accounts. No account/profile creation, authentication, session changes, or password updates. Existing login remains unchanged until integration.
- Passwords exceeding 72 bytes or containing NUL are rejected generically to avoid bcrypt truncation ambiguity; the HTTP character limit remains 255. This additional implementation detail requires owner acceptance. Default bcrypt cost 12 is assumed for the dummy hash; timing equivalence for other costs/algorithms is not established. A dummy match is never accepted. Do not use the verifier without rate limiting and appropriate error handling at the HTTP boundary.
- A01/C01 identifiers and pre-login account registration are deferred to F2 compatibility design. No real identity, migration, shared DB mutation, or external provider.

## Local validation target

`LoginCredentialCoreTest`: nine new cases. Each uses the existing testing guard and a rollback transaction; requires empty isolated PostgreSQL 16 `sehati_test` with accepted schema. Tests cover exact format, shared catalog, seeded P01, factory login, accountless/unknown profiles, role restrictions, staff verification, password bytes, and dummy hash call. Runtime results pending. Re-run `SyntheticLoginIdentityTest` (6) and `FactorySeederTest` (5) to verify the small seeder delegation. Expected full count 94 if no other changes; assertions not preclaimed.

## Integration gates (not implemented here)

Wire portal-specific controllers/routes, protect NIK from TrimStrings and exception flashing, use verified credential result with framework password rehash policy and one web guard, preserve session rotation/CSRF/history/role checks, implement shared IP throttle and safe portal redirects, update Blade and route manifest, adapt old regression login helpers without reducing coverage, then test HTTP and privacy. Check effective hashing configuration and error/log handling. CI, browser smoke, F2 compatibility and formal gates remain open. This candidate must not be pushed or treated as a complete authentication implementation.

## Local Runtime Acceptance — 14 December 2026

Status: PASS — isolated local credential core validation.

| Test suite | Tests | Assertions | Status |
|---|---:|---:|---|
| LoginCredentialCoreTest | 9 | 342 | PASS |
| SyntheticLoginIdentityTest | 6 | 237 | PASS |
| FactorySeederTest | 5 | 451 | PASS |
| Full regression | 94 | 11992 | PASS |

Environment:
- PHP 8.4.28
- Laravel 13.46.0
- PHPUnit 12.5.48
- PostgreSQL 16.16 (Homebrew)
- Isolated local database: sehati_test

Regression reconciliation:
- Accepted baseline: 85 tests / 11650 assertions.
- Additional coverage: 9 tests / 342 assertions.
- Actual result: 94 tests / 11992 assertions.
- Execution time: 60.742 seconds.
- Memory: 60.50 MB.
- Zero failures and errors.

Database verification:
- SeedSafety guard: PASS.
- Application tables: 32.
- Applied migrations: 8.
- Residual application rows: 0.

Repository verification:
- One modified file and five new files.
- No migration or dependency changes.
- No changes to active routes, bootstrap or frontend.
- Tracked diff check: PASS.

CC-01 through CC-13 passed within the local credential
core scope. Synthetic exception canary is expected test
behavior.

HTTP integration, shared login throttling, session lifecycle,
sensitive input protection, frontend integration, F2
compatibility and CI acceptance remain outstanding.
No shared database mutation or deployment performed.
