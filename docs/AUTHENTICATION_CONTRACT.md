# SEHATI — Authentication Contract (F1.4.2)

**Status:** draft for owner acceptance, implementation pending. **Date:** 14 December 2026 WIB. **Source:** `main` at `c56e5642d658baaf1bcd45bcf59150d81421cbad`, PD-21 v1.2; F1.4.1 read-only audit. Academic synthetic data only.

## 1. Decision and scope

| Principal | Identifier | Credential | Guard |
|---|---|---|---|
| WARGA | 16 ASCII digits, synthetic NIK | Existing Laravel hashed password | web |
| KADER / DOKTER | Synthetic email | Existing Laravel hashed password | web |
| Device | Existing technical identity | Scoped Sanctum bearer | Existing technical guard |

AR-01–03 and AR-08–09 reflect the owner's agreed design. AR-04–07 and AR-10–12 are proposed technical details for F1.4.2 acceptance. No PIN, second human guard, real KTP, clinical data, or authentication using OCR alone. Existing sessions, policies, role enum, primary keys and foreign keys remain. Passwords are not reset merely to change login identifier.

## 2. Data and fixtures

- `patient_profiles.synthetic_identity` is nullable unique VARCHAR, `user_id` nullable unique FK to `users.id`. Use exact 16-digit string for a login-eligible synthetic profile; do not cast to integer, trim arbitrary separators, or drop leading zeros. Null/nonconforming identity or absent linked account cannot authenticate. Join profile to persisted role WARGA. Do not create account or link an arbitrary profile during login.
- `users.email` remains unique NOT NULL. Warga internal synthetic email under `example.test` is not entered by Warga, not a login alternative, and not an email delivery address. Staff keep existing email/password. Preserve existing IDs, password hashes, references and all unrelated fixture values.
- F1.4.3 must define a deterministic reserved demo-only NIK catalog, e.g. prefix `000000` plus ten digits; exact mapping reviewed against fixture keys and collision preflight. Do not use valid real-world population identifiers. Confirm P01 account/identity linkage and each login-eligible scenario; children without accounts may have null identity/user_id. Factory may retain non-login synthetic identities for unrelated tests or expose an explicit login-eligible state; do not silently change non-auth tests.
- Existing fixtures use `SEHATI-FIXTURE-<key>`; never blindly rerun a seeder that overwrites mismatched rows. Handle legacy synthetic fixtures with reviewed mapping, exact ownership/ID checks, transaction and fail-closed on collision or ambiguity; test replay/idempotency. Base account seeding must provision a login-eligible synthetic profile, coordinated with P01 to avoid two profiles for the same account. No shared database seeding. No new DDL planned; verify full isolated schema and constraint/fixture tests first. Any required DDL must be an approved additive migration.

## 3. Web routes — target, not implemented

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

Warga home CTA links to `warga.login`; generic guest redirect from `/warga/*` protected routes returns to `warga.login`, staff to `login` (or known existing doctor login). Determine return target using server-known route/role; never arbitrary user redirect or stale session proof. Preserve JSON 401/403/419/422/429 and no-store behavior. Existing domain route contracts are unchanged until F2. Update route inventory, navigation and tests in F1.4.4–6. No new Figma frame is mandated; FE-A coordinates W02/W03 existing layouts and route links.

## 4. Request/response and security contract

- `nik`: required string matching exactly `\A[0-9]{16}\z`, only login-eligible synthetic catalog. `password`: required string, bounded by existing login contract (max 255 characters); new-account password policy F2 must align hash byte limits and demo minimum. Do not trim or transform password. Role, remember, user_id, kiosk_id provided by login request do not grant scope or persistence.
- Blade form POST + `@csrf`; success HTTP 302 to dashboard; invalid format uses Laravel web validation redirect to the appropriate login form (JSON 422 if explicitly requested). Credential failure: same generic message for unknown NIK/email, missing profile, wrong role, wrong password; no account existence disclosure; web redirect, JSON 422 if supported consistently. No NIK/password in old input, URLs, logs, error payloads, client storage, debug dumps or analytics. Existing email old input only for staff if appropriate. Use constant-cost hash verification for nonexistent/ineligible identities; rate limit before lookup; never log raw identifier as cache/rate key. Use hashed/keyed identifier if adding per-identifier rate limiting.
- Keep shared effective 5 attempts/minute IP bucket across login entry points, not separate bypassable per-route buckets; test interleaved requests. 429 for limit; do not weaken existing CSRF or role gate. Session invalidation/rotation, fresh CSRF, history-proof clearing and idle 900s preserved. No persistent remember login. Auth failure cannot create session. Use Laravel password verification and rehash policy safely, never store plaintext or use custom reversible password encoding.
- Scope of login is account authentication only. No automatic patient record authorization, kiosk assignment, consent, EWS or visit creation. Apply existing middleware/policies and recheck resource authorization in domain transactions. Shared kiosk cleanup remains a separate open gate. Device token is not accepted as human login; human session not a device bearer.

## 5. F2 registration (deferred)

Warga new registration is pre-login but limited to a server-bound kiosk context with consent, expiring one-time Mock Dukcapil verification (15 min), rate limits, synthetic catalog and minimal disclosure. No blanket removal of auth from existing patient APIs. Existing-user recognition must not disclose full profile until login. New account/profil creation is one transaction with uniqueness checks, password/confirmation and internal email; verification is consumed atomically. Wali authenticates via own account; separate child profile and verified relationship + consent. Kader assistance cannot obtain or reset another person's password. Password recovery must be explicitly designed (not NIK-only or scan-only); no fake email reset. F2 route names/payloads require separate review before UI binds real API.

## 6. Acceptance tests (planned)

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

Baseline evidence: docs/F1_ACCEPTANCE.md reports 79 tests / 11,413 assertions from local F1.3.4; not a new result. F1.4 runtime, new test counts, cloud migration, F0/F1 gates and clinical validation remain open.
