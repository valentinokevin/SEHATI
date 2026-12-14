# SEHATI — Authentication Contract (F1.4)

**Status:** F1.4 authentication implementation merged through PR #5 on 14 December 2026; full local and remote regression passed. Owner acceptance and the limited peer-review exception are recorded in master §50.3–50.4. **Date:** 14 December 2026 WIB. **Source:** `main` at `c56e5642d658baaf1bcd45bcf59150d81421cbad`, PD-21 v1.2; F1.4.1 read-only audit. Academic synthetic data only.

## 1. Decision and scope

| Principal | Identifier | Credential | Guard |
|---|---|---|---|
| WARGA | 16 ASCII digits, synthetic NIK | Existing Laravel hashed password | web |
| KADER / DOKTER | Synthetic email | Existing Laravel hashed password | web |
| Device | Existing technical identity | Scoped Sanctum bearer | Existing technical guard |

AR-01–03 and AR-08–09 reflect the owner's agreed design. AR-04–07 and AR-10–12 describe technical refinements implemented within the corrective branch and were accepted by the owner on 14 December 2026 for local academic demonstration. No PIN, second human guard, real KTP, clinical data, or authentication using OCR alone. Existing sessions, policies, role enum, primary keys and foreign keys remain. Passwords are not reset merely to change login identifier.

## 2. Data and fixtures

- Reuse the existing nullable unique `patient_profiles.synthetic_identity`
  and nullable unique `user_id` foreign key. A login-eligible profile must
  have an approved exact synthetic NIK and a linked persisted WARGA user.
  Null identities, absent accounts, staff links and non-catalog identities
  cannot authenticate. Login never creates or adopts a patient profile.
- `users.email` remains unique and NOT NULL. Warga internal synthetic email
  under `example.test` is neither a login alternative nor a recovery
  or email delivery address. Staff retain email authentication.
- `SyntheticNik` centralizes the implemented scenario catalog:

  | Scenario | Synthetic NIK |
  |---|---|
  | P01 | `0000000000000001` |
  | P02 | `0000000000000002` |
  | P03 | `0000000000000003` |

- The reserved factory range is `0000009` followed by nine ASCII digits
  and is eligible only in the testing environment. Other synthetic
  factory identities may remain valid for non-authentication tests.
- Preserve leading zeros and exact strings. No real population identifiers,
  integer conversion, arbitrary separator normalization or profile adoption.
- Legacy fixture reconciliation is restricted to reviewed identities and
  exact ownership/manifest checks. Preserve existing IDs, unrelated
  attributes, relationships and hashes during fixture conversion.
  Credential rehash after successful login is a separate operation.
- Base synthetic account seeding provisions the P01 login profile.
  Accountless patients and child profiles do not automatically acquire
  login accounts.
- The accepted local schema has 32 application tables and eight migrations.
  No migration or DDL changes are introduced by F1.4.
  Shared database migration and seeding are not authorized.

## 3. Web routes — implemented locally

| Method | URI | Named route | Actor/guard | Payload / effect |
|---|---|---|---|---|
| GET | `/warga/login` | `warga.login` | guest | Warga form, no-store |
| POST | `/warga/login` | `warga.login.store` | guest + CSRF + login throttle | `nik`, `password`; success redirects `/dashboard` |
| GET | `/login` | `login` | guest | Staff login form; link to Warga login |
| POST | `/login` | `login.store` | guest + CSRF + login throttle | `email`, `password`; only KADER/DOKTER persisted roles; existing redirect |
| GET | `/dokter/login` | `dokter.login` | guest | Existing staff form reuse |
| GET | `/dashboard` | `dashboard` | auth | Existing role redirect |
| POST | `/logout` | `logout` | auth + CSRF | Invalidate session; fresh CSRF; safe portal-aware redirect |
| GET | `/warga/history/verify` | `warga.history.verify` | auth WARGA | Password confirmation form |
| POST | `/warga/history/verify` | `warga.history.confirm` | auth WARGA + CSRF + existing throttle | `password`; fixed 300s proof, existing JSON behavior |

Warga home CTA links to `warga.login`; generic guest redirect from `/warga/*` protected routes returns to `warga.login`, staff to `login`. Determine return target using server-known route/role; never arbitrary user redirect or stale session proof. Preserve JSON 401/403/419/422/429 and no-store behavior. Existing domain route contracts are unchanged until F2. The local HTTP route inventory contains 71 application routes and 19 human JSON endpoints; final regression must revalidate it. No new Figma frame is mandated; FE-A coordinates W02/W03 existing layouts and route links.

## 4. Request/response and security contract

### 4.1 Credential input

- Warga `nik` is a required string matching `\A[0-9]{16}\z`.
  Syntax validation and synthetic catalog eligibility are separate.
- Staff `email` is required, validated as email, and limited to 255 characters.
  Staff lookup permits only persisted KADER and DOKTER roles.
- Login and history confirmation accept a required password string with
  the existing HTTP limit of 255 characters. Shared `PasswordInputPolicy`
  additionally requires a nonempty value of at most 72 bytes and rejects
  embedded NUL bytes before actual password verification.
- Never trim, truncate or silently transform passwords. Spaces are preserved.
- Credentials are validated only from the submitted form or JSON body.
  Query parameters cannot supply missing credentials or override body values.
  Forms and frontend consumers must never place credentials in URLs.
- Request-supplied role, remember, user ID, kiosk ID or redirect parameters
  do not grant authorization or determine the authenticated destination.

### 4.2 Authentication responses and password storage

- POST forms use CSRF. Successful login redirects to `/dashboard`.
  Format validation fails with a fixed portal redirect or JSON 422.
  Invalid credentials use the generic message
  `Identitas atau kata sandi tidak sesuai.`
- Warga input is never intentionally flashed. Staff credential failure may
  flash only validated email; password and unrelated submitted fields are
  excluded. Format validation does not flash the submitted payload.
- Missing and ineligible identities execute a dummy bcrypt verification.
  Effective local/testing bcrypt configuration and dummy cost 12 have
  been verified. A dummy match cannot authenticate any account.
- Dummy hashing mitigates timing differences but does not prove equivalent
  response times. Database lookup, stored legacy costs and runtime
  conditions can vary. No constant-time or timing-equivalence claim is made.
- Laravel provider rehash runs after successful credential verification
  when `hashing.rehash_on_login` is enabled. Failed verification or disabled
  rehash preserves the stored hash. Failed tested maintenance operations
  do not create an authenticated session.
- Never store plaintext or reversible passwords. F2 account creation must
  separately align new-password validation and the existing bcrypt limit.

### 4.3 Sessions, throttling and history

- A single Laravel web guard serves all human roles. Login uses the
  shared `human-login` five-attempt-per-minute IP bucket across both portals.
- Successful login invalidates prior pre-login context, rotates session ID
  and CSRF token, creates the server-owned active marker, and clears
  previous history proof. Remember-me is disabled.
- Authenticated request inactivity expires at 900 seconds. The activity
  marker tracks accepted requests, not physical human presence.
- Warga history confirmation is separately throttled and uses the current
  account password. A new confirmation attempt reaching the controller
  clears previous proof before validation or verification.
- Invalid history confirmation redirects to the fixed verify route or
  returns JSON 422 with `Kata sandi tidak sesuai.` No submitted input
  is flashed. Success rotates session/CSRF and creates a non-sliding,
  identity-bound 300-second proof.
- History JSON success is
  `{"data":{"reauthenticated":true,"expires_in":300}}`.
  Missing/expired history proof requires confirmation again.
  Session expiry is independent and uses the existing `SESSION_EXPIRED`
  behavior for JSON requests.
- Logout invalidates the session, rotates CSRF and redirects to the
  appropriate portal. Protected page restoration is additionally mitigated
  by the shared browser lifecycle guard, locally verified in Safari.
- No login or history proof grants automatic patient/visit ownership,
  kiosk assignment, consent, EWS or visit creation. Existing role and
  resource policies remain authoritative.

### 4.4 Exception and privacy protection

- Application bootstrap enables `zend.exception_ignore_args` and fails
  closed if the required setting is unavailable.
- Credential lookup and password maintenance QueryExceptions are replaced
  by generic RuntimeExceptions without chaining the original exception.
  Existing SensitiveParameter attributes remain in place.
- Generic JSON 5xx exception responses omit diagnostic details.
  Exception responses and protected web responses retain no-store handling.
- Local fault-injection tests verified absence of synthetic identifiers,
  passwords, stored/attempted hashes and SQL canaries in captured
  credential exception logs and HTTP responses.
- These tests do not certify all application or infrastructure logs.
  PHP startup, reverse proxy logs, external monitoring, deployment
  configuration and malicious query-string logging remain outside the
  verified scope.
- Session cookies use HttpOnly and SameSite=Lax. Secure cookies are
  required outside local/testing. Actual HTTPS deployment acceptance
  remains pending.

### 4.5 Human and technical separation

Technical device credentials are not accepted for human login.
Human web sessions are not technical bearer credentials.
See `API_CONTRACT.md` for the shared human JSON API helper.
Shared kiosk cleanup, clinical authorization and real domain transactions
remain separate implementation and acceptance gates.

## 5. F2 registration (deferred)

Warga new registration is pre-login but limited to a server-bound kiosk context with consent, expiring one-time Mock Dukcapil verification (15 min), rate limits, synthetic catalog and minimal disclosure. No blanket removal of auth from existing patient APIs. Existing-user recognition must not disclose full profile until login. New account/profil creation is one transaction with uniqueness checks, password/confirmation and internal email; verification is consumed atomically. Wali authenticates via own account; separate child profile and verified relationship + consent. Kader assistance cannot obtain or reset another person's password. Password recovery must be explicitly designed (not NIK-only or scan-only); no fake email reset. F2 route names/payloads require separate review before UI binds real API.

## 6. Acceptance requirements and evidence

| ID | Required evidence |
|---|---|
| AUTH-T01 | Correct synthetic NIK/password succeeds and redirects WARGA; leading zeros preserved. |
| AUTH-T02 | Wrong password, unknown/invalid NIK, missing user/profile, staff link, null identity, old fixture identifier rejected; consistent generic failure for invalid credentials. |
| AUTH-T03 | Correct staff email/password succeeds for both roles; WARGA email rejected, no role spoofing. |
| AUTH-T04 | CSRF/419, shared five-attempt throttle (mixed routes), no remember, no NIK/password flash or log. |
| AUTH-T05 | Session rotation, idle expiration 900s, history proof 300s, logout and cross-role/patient rejection; portal redirects no open redirect. |
| AUTH-T06 | Seeder replay, legacy preflight, unique profile/identity, preserved account hashes and relationships, login-eligible factory state. |
| AUTH-T07 | All prior F1.3 security, policy, device isolation and exact route inventory regression tests retained with adapted login helpers; no clinical placeholder promoted to success. |
| AUTH-T08 | Browser role smoke, FE-A integration, CI `test` passes on exact proposed commit; no production/shared DB writes. |

Baseline evidence: docs/F1_ACCEPTANCE.md reports 79 tests / 11,413 assertions from local F1.3.4; not a new result. Subsequent F1.4 runtime evidence is recorded below. Cloud migration, formal F0/F1 gates and clinical validation remain open.

### F2 compatibility finding

The preserved F2.2.2 checkpoint was designed around an already
authenticated Warga actor creating a patient profile. Under NIK login,
an unlinked account cannot authenticate, creating a circular dependency
for new Warga registration.

The original F2 backup remains preserved. A separate restricted
pre-login registration architecture, synthetic identity reconciliation,
guardian account linkage and shared infrastructure reconciliation
must be reviewed before implementation. Existing authenticated patient
services must not be exposed directly to guests.

A01, C01 and absent-identity mappings remain proposals, not additions
to the implemented login catalog.

## 7. Local evidence through Step 57

| Checkpoint | Verified result |
|---|---|
| F1.4.3 full PHP regression | 85 tests / 11,650 assertions |
| F1.4.4 core full PHP regression | 94 tests / 11,992 assertions |
| F1.4.4 HTTP full PHP regression | 104 tests / 12,549 assertions |
| F1.4.5 full PHP regression | 109 tests / 12,565 assertions |
| Step 56.1 targeted regression | 35 tests / 1,186 assertions |
| Step 56.2 targeted regression | 45 tests / 1,680 assertions |
| Step 56.3 consolidated authentication regression | 50 tests / 2,478 assertions |
| Step 56.4 JavaScript regression | 28 tests passed |
| Step 56.5 manifest-independent page marker regression | 5 tests / 16 assertions |
| Step 57 full PHP regression | 128 tests / 13,948 assertions |
| Step 57 full JavaScript regression | 28 tests passed |

Targeted test runs overlap. Their counts must not be summed as
independent test cases.

Actual final local inventory: 128 PHP tests and 28 JavaScript tests,
for 156 combined automated tests. All passed.
PHPUnit exit code was 0 with 13,948 assertions.
See `F1_4_6_SECURITY.md` for the complete acceptance record.

The JavaScript CI command passed locally and in all three
remote CI executions associated with PR #5 integration.
Each remote execution passed 128 PHP tests, 13,951 assertions
and 28 JavaScript tests. See `F1_4_7_INTEGRATION.md` Section 11.

## 8. Supersession and outstanding gates

PD-21 v1.2 and this current contract supersede the historical
email-based Warga login description in F1.3 documentation.
Historical implementation evidence remains intact.

Final Figma design, physical kiosk validation, cross-browser behavior,
real-browser domain API integration, PostgreSQL password enforcement,
production HTTPS, infrastructure logging, F2 adaptation
and formal F0/F1 gates remain open.

This contract records the owner-accepted implementation merged
through PR #5. See master §50.3–50.4 and `F1_4_7_INTEGRATION.md`.
The limited owner peer-review exception was separately authorized.
No independent peer approval is claimed.
Deployment and shared database writes remain unauthorized.
