# F1.4.4.4–6 — HTTP and session integration (candidate)

> Historical checkpoint notice: this document preserves the
> implementation scope, test results and outstanding items recorded
> at its original checkpoint. For the current local authentication
> candidate, subsequent security remediation and remaining acceptance
> gates, see `AUTHENTICATION_CONTRACT.md` and `API_CONTRACT.md`.

Baseline: local `d0eb6e8281d8a0514d0cacf68acfefa478d897d9`; accepted core 94 tests / 11992 assertions. No change to migrations, dependency locks, technical API, identity catalog, domain endpoint behavior or F2 checkpoint. No external provider or real identity data.

## Implementation

- Separate GET/POST `/warga/login` for WARGA and existing `/login` for KADER/DOKTER. `/dokter/login` reuses staff form. Single web guard. Verified credentials only; never create accounts or adopt profiles on login. Preserve Laravel optional provider rehash policy and disable remember login.
- Named `human-login` rate limiter: five attempts per minute per IP, shared by both POST routes. Existing history confirmation limiter remains independent. CSRF remains in web middleware. Success redirects to dashboard, validation/credential failure to known portal (JSON 422 for explicit JSON), generic credential message. Request validation uses body only. No flash of Warga input; staff credential failure flashes only validated email. Bootstrap excludes NIK/password from trim and sensitive fields from default exception flashing. The verifier's dummy hash is retained; timing equivalence and all infrastructure logs are not yet proven.
- Existing session lifecycle retained: pre-login context invalidated, session/CSRF rotated, no remember, active marker, history proof cleared, 900s/300s boundaries. Guest route and logout/expired role determine safe redirect. No client-controlled return URL. Human API JSON errors preserved. Minimal Blade forms/links, not final FE design.
- Exact route inventory adds two routes (69 -> 71); existing human JSON inventory 19 and technical boundaries preserved. No domain activation. Test-only fixture helper provides an eligible adult identity where login is required; existing clinical graph identities for selected tests use opt-in factory, never creates duplicate profiles. Preserve all prior test methods and meaningful security assertions. Existing CSRF patient count expectation becomes one explicit login profile, ownership checked; no API-created profile.
- Ten new HTTP test methods cover forms/redirects, NIK success, generic failure equivalence, cross-portal role rejection, staff errors, flash/format, shared throttle, CSRF, password spaces/logout and body-only credentials. Expected full count 104 (94 + 10); assertion totals to be reconciled after adaptation. Actual local testing pending.

## Boundaries

F2 registration remains deferred; accountless adults/children do not gain login rights. Synthetic catalog compatibility and pre-login onboarding require separate review. No changes to historical migrations. CI, browser design/FE integration, timing measurement, deployment and owner acceptance remain outstanding. Do not use shared Neon for tests.

## Local Runtime Acceptance — 14 December 2026

Status: PASS — isolated local HTTP and session integration.

| Test suite | Tests | Assertions | Status |
|---|---:|---:|---|
| PortalAuthenticationTest | 10 | 453 | PASS |
| AuthenticationTest | 5 | 78 | PASS |
| LoginCredentialCoreTest | 9 | 342 | PASS |
| SessionSecurityTest | 12 | 300 | PASS |
| FoundationSecurityGateTest | 13 | 2253 | PASS |
| ResourceAuthorizationTest | 12 | 194 | PASS |
| TechnicalSecurityTest | 15 | 462 | PASS |
| Targeted testing total | 76 | 4082 | PASS |
| Full regression | 104 | 12549 | PASS |

Environment:
- PHP 8.4.28
- Laravel 13.46.0
- PHPUnit 12.5.48
- PostgreSQL 16.16 (Homebrew)
- Isolated local database: sehati_test

Regression reconciliation:
- Credential core baseline: 94 tests / 11992 assertions.
- Additional HTTP coverage: 10 tests / 453 assertions.
- Net increase in existing assertions: 104.
- Actual result: 104 tests / 12549 assertions.
- Execution time: 67.131 seconds.
- Memory: 60.50 MB.
- Zero failures and errors.

Database verification:
- SeedSafety guard: PASS.
- Application tables: 32.
- Applied migrations: 8.
- Residual application rows: 0.

Route verification:
- Application routes: 71.
- Human JSON endpoints: 19.
- Authentication routes: 5.
- Shared human-login throttle: verified.

Repository verification:
- 16 modified files and 5 new files.
- No migration, dependency lock or PHPUnit changes.
- Tracked diff check: PASS.

HT-01 through HT-16 passed within local HTTP scope.
Synthetic exception canary is expected test behavior.

Browser smoke testing, final frontend integration,
timing and log-disclosure assessment, F2 compatibility,
CI acceptance and formal F0/F1 gates remain outstanding.

No shared database mutation or deployment performed.
