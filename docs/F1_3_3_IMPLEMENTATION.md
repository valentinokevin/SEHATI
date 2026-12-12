# F1.3.3 — Sanctum & Technical Principal Security

Status: implementation candidate; local runtime acceptance pending. Baseline F1.3.2: 51 tests / 8,802 assertions; 97 verified changed files. No change to schema, dependencies, human routes, sessions, policies, fixtures, prior tests or master.

## Traceability and scope

Master §11, §16, §25, §33.1, §34, PD-17, PD-21, PD-22, PD-24. Baseline commit `39fd87214bd5fc91483d8865463d129edf83dcf8`; Sanctum v4.5.0 in composer.lock. The two original POST technical routes remain in routes/api.php and dispatch to PendingController (501) only after technical security checks. Health remains bootstrap-only. No new endpoints. The actual Sanctum RequestGuard is resolved explicitly by AuthenticateTechnicalDevice; this replaces the original generic `auth:sanctum` + `throttle:60,1` route middleware to avoid treating a plain Eloquent Device as a human Authenticatable. No switch of default human auth guard; no Sanctum stateful cookie fallback. The existing Device model and HasApiTokens trait are unchanged.

## Contract decisions (checkpoint implementation, subject to feature contract review)

- Tokens: explicit `iot:measurements:write` and/or `sync:events:write` for GATEWAY; sensors only measurement. No wildcard, empty, duplicate, unknown or inappropriate abilities. Token name `sehati:kiosk:<id>` binds credential to originating kiosk. A new kiosk requires a fresh credential. Before reassigning a device (including moving back to a former kiosk) the operational service must revoke old tokens, not just change kiosk_id.
- Default expiry 60 minutes, maximum 1,440 minutes; expiry must exist and not be elapsed; no silent permanent tokens. Provisioning service is internal, no public endpoint or command; only dedicated local/testing DB via SeedSafety::accounts(), with database identity verification and row lock. Authorize a synthetic device before issuing. Revocation deletes only specified token belonging to specified device; no cross-device deletion. Deauthorization blocks access; explicit revocation remains required for permanent invalidation. Caller must keep plaintext once-issued token outside repo/browser/logs; no operational token is issued by installer. No production/preview provisioning. Audit lifecycle and operator procedure to be completed at relevant later phase.
- Runtime: actual bearer from Authorization, no query token; require Device + persisted PersonalAccessToken, compare token ID, secret hash and polymorphic owner; enforce expiry + bound kiosk + ability whitelist. Device must be simulated, authorized, READY; kiosk ACTIVE. Rate limit shared across both endpoints: 120 requests/minute per source IP (pre-auth), 60 per device/minute across all its tokens (post-auth). Uses Laravel RateLimiter; production distributed cache, trusted proxy configuration, concurrent rate-limit precision not certified by local tests. Sanctum may update token last_used_at on successful credential resolution even if later resource/ability checks deny; that is not ingestion success.
- Measurement input: JSON object (max 64 KiB), body-only `event_id`, `visit_id` UUID; `device_id` integer, `parameter`, `value` (present, nullable), `unit`, `quality`, `measured_at` ISO 8601 offset, not future. Optional body kiosk_id must match. Sensor type/parameter/unit mapping follows approved scenario fixture: systolic/diastolic mmHg, spo2 %, pulse bpm, temperature °C, weight kg, height cm only HEIGHT or simulated GATEWAY. No clinical plausibility bounds beyond numeric representation; VALID requires a value, UNAVAILABLE null. Method/source/error details, decimal rounding, event canonicalization, timestamp business rules and retries are F3, not persisted here.
- Measurement scope: IN_PROGRESS visit at device kiosk; started no later than now; open SCREENING session at same kiosk, matching visit and patient, opened no later than now. Missing and out-of-scope well-formed visit UUID return generic 403. No body user/role grants. Query-string identifiers never fill required body references.
- Sync input: `event_id`, `visit_id`, `version` (string max 32), `payload` (nonempty JSON object), `original_at` (ISO 8601 offset, not future). `original_at` maps master "original timestamp" to existing schema; `version` string maps payload_version. Optional device_id/kiosk_id if supplied must match. Gateway only; originating visit same kiosk (historical visits allowed without open session). Device READY and kiosk ACTIVE still required. Nested payload is untrusted; F7 must validate each referenced event/resource, source, historical eligibility, canonical hash, idempotency and ACK semantics before any data persistence. No actual sync, RME, clinical or event receipt success.
- 401 missing/invalid/revoked/expired token (including absent/overlong expiry); 403 valid credential but wrong principal/ability/device/resource scope; 422 malformed envelope; 429 rate limit; 501 valid technical guard only. No 200 ingestion. Device guard stores trusted `sehati.technical_device`, `sehati.technical_token_id`, `sehati.technical_visit`, `sehati.technical_envelope` request attributes; use these (not human user() or caller identity) in later controllers, recheck scope inside write transaction. No nested sync payload authorization claimed. Token-related response headers no-store.

## Acceptance register

| ID | Scope | Evidence target |
|---|---|---|
| TS-01 | Existing source and master | Contract and lock reconciliation |
| TS-02 | Human / technical separation | Bearer required, no session fallback, device cannot use human route |
| TS-03 | Provisioning | Internal service; local/testing safety; hashed storage |
| TS-04 | Abilities | Explicit whitelist; sensor/gateway restrictions |
| TS-05 | Expiry / revocation | No permanent token, expired/revoked denied, scoped revocation |
| TS-06 | Device eligibility | READY, authorized, simulated, ACTIVE kiosk, bound kiosk |
| TS-07 | Resource scope | Cross-device/kiosk/visit blocked, active matching session for measurements |
| TS-08 | Envelope and throttling | Required body references, units, quality, time; IP and device rate limits |
| TS-09 | Runtime tests | 14 new tests in TechnicalSecurityTest.php |
| TS-10 | Final regression | 65 tests, schema and all records clean, 104 cumulative changed files |

## Test procedure

Use the package installer and existing F1.2.1 migration verification harness. All database tests use SeedSafety::testing() and a transaction rolled back in tearDown. No manual tokens, seeding, migration, config edits, commit, push or deployment. Test suite expects 65 tests; assertion count is recorded only after execution. The installer must verify previous 97 files, update only routes/api.php, and create six new files (total 104 changed files; 14 modified tracked, 90 untracked). No production claim. Local runtime and deployment-specific tests remain required.

## Revision 1 — absolute-time measurement scope

Original runtime: 59/65 passing; six positive measurement requests returned 403 before the placeholder. Suspected common cause: offset omitted by Query Builder DateTime binding when comparing `kiosk_sessions.opened_at` to `now()`. Both visit start and screening session opening now use the same explicit ISO 8601 cutoff in PostgreSQL. All original authorization conditions remain, including active visit, matching patient/kiosk/visit and unclosed screening session. No token or schema change.

Added a 15th technical test for active and future sessions/visits across transaction-local UTC, Asia/Jakarta and Pacific/Honolulu PostgreSQL timezones. Strengthened the closed-session negative test with an authorized positive control and safe status diagnostics. Existing 14 test methods remain. Target cumulative regression: 66 tests, actual assertions pending. No real data or persistent session timezone changes. Root cause and correction require confirmation on the installed runtime.
