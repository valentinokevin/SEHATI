# F2.1.4 — Pre-activation lifecycle/security candidate

> **Historical record — superseded for current behavior (15 December 2026, WIB).**
> Original source: preserved backup `1c58078f8f96eb185b3edd337a6b829f168b7a80`, blob `f317314ebc7c65f95737497c2d6e4c8f93f022aa`.
> The text below records the earlier architecture, targets and acceptance state; none of its old PASS statements, route counts, or proposed contracts establishes current acceptance. See [F2 Recovery Completion Report](F2_RECOVERY_COMPLETION_REPORT.md), [current API contract](API_CONTRACT.md), and [authentication contract](AUTHENTICATION_CONTRACT.md).

Status: staged development proposal, **no route activated**. F2.1.3 accepted at 174 local tests / 11,801 assertions. Approved tree `0e4e188b11948d99447dcc1be6437f218af1e1e6`, head `13d9f4ee25ddcad75ccbd62f98858646c3b964b0`. Original 275 tracked entries and 30 accepted untracked payloads remain byte-identical. No schema, dependencies, master, frontend, Git mutation or deployment.

## IA-01/02: concrete findings and gate

1. Accepted `IdentityConsentService::revoke()` requires the old session marker and `lockBound()`, which requires the original active assignment. Withdrawal after session loss, close, or assignment revocation may therefore be denied. Candidate `IdentityPreActivationLifecycle::withdraw()` uses actual persisted consent authority and provenance under kiosk/session/user/consent locks; no marker adoption or new access. WARGA self/initial guardian only; KADER original recorder of RECORDED_SUBJECT only, with explicit recorded withdrawal attestation (`recorded_withdrawal: true`, a proposed clarification of D-07). Denied/replayed/wrong-purpose and already-linked/consumed cases fail closed. Post-registration/grant revocation still belongs to F2.2/F2.3. A lost consent UUID is not recovered by exposing a list; future authorized retrieval/handoff contract review required.
2. Cancellation already exists in F2.1.3, but a fresh Kader browser may have lost the context UUID. `recoverableContext()` is a scoped hint for assigned Kader; only an open, provenance-verified pre-visit session with no patient, visit, appointment, screening consent, linked/consumed verification or assistance request is eligible. This does not prove abandonment and does not close or adopt a session. Operator must confirm actual abandonment and call existing cancel (which rechecks its own rules); no time-only auto-release. Future API may expose the scoped hint on a reserve conflict, subject to review. No extra public route.
3. `SessionSecurity::active()` checks the loaded request session. `IdentityVerificationService::gate()` rechecks the same request, not a separate database-backed browser session. A concurrent logout can remove a session row while that in-flight request still holds an active in-memory marker. `IdentityPersistedSession::assertCurrent()` is a candidate durable row/actor/idle check requiring a transaction and existing database sessions table. This is NOT wired to the production composition root. It does not by itself prove that session middleware cannot write stale state back after logout or session rotation. The HTTP activation gate must verify real database-session behavior, lock order, concurrent logout/reauth/idle, stale write-back, and cookie replay using separate actual HTTP requests. No claim of distributed session safety or target-runtime support.
4. A cancelled or revoked context can leave a historical PENDING attempt; current gate prevents new success but lazy timeout semantics need review before API exposure. Do not invent cancellation outcome enum or erase history. Unexpected adapter exceptions are already sanitized but may leave PENDING until expiry. Explicit recovery/cleanup and safe pending-state semantics must be reconciled before activation.

## IA-03: input candidate

`IdentityApiInput::parse` uses raw JSON, not merged request inputs. 16 KiB limit, application/json (UTF-8), no query, duplicate members rejected including escaped equivalents, flat primitive-only object, exact required/optional keys, strict integer/bool/string/UUID types, fixture syntax, explicit reason codes. No NIK, photo, raw identity, actor override, role spoofing, or guardian receipt input. Body parser validates shape only; role/purpose/subject checks remain mandatory service-side. `recorded_decision` and `recorded_withdrawal` are explicit booleans; actual Kader consent authority must be enforced. HTTP middleware must ensure body limit applies before parsing, no sensitive input is flashed/logged, and map 413/415/422 correctly. Guardian receipt stays F2.2.3. Fixture allowlist remains registry responsibility.

## Planned HTTP activation (not performed)

| Method | Route | Actor | Success |
|---|---|---|---|
| POST | /api/v1/identity/contexts | KADER | 201 |
| POST | /api/v1/identity/contexts/{context}/cancel | KADER | 200 |
| POST | /api/v1/identity/consents | WARGA,KADER | 201 |
| POST | /api/v1/identity/consents/{consent}/revoke | WARGA,KADER scoped | 200 |
| POST | /api/v1/identity/verifications | WARGA,KADER | 201; typed failure 422/503 |

Future API uses session + real CSRF + role + resource scope, explicit response fields, `no-store, private`, generic 5xx, 60/min IP, 10/min actor verification, 5/min Kader reservations per approved design. Need validate shared limiter/lock store in target; do not rely on array cache in real runtime. Use only `X-CSRF-TOKEN` or supported cookie mechanism, not extra payload field. No patient registration activation. Route inventory remains 69/19/9 in this package; target after activation 73/23/13. Existing 174 tests unchanged. Future regression update must preserve all security checks and explain assertion delta; do not simply drop 501 assertions for unimplemented modules.

## Runtime acceptance before activation

33 parser tests (actual standalone PASS); 12 feature cases (local PostgreSQL pending). Local target 219 cumulative tests; assertions = 11,801 + actual targeted assertions. Existing independent read-only database verifier before and after tests. Tests use committed isolated synthetic records only, scoped cleanup, no reset, no migrations. Exact actual local test output is required. The persisted session test simulates independent deletion of a test-owned DB session row while an in-memory marker remains; it is not an end-to-end browser logout test. No HTTP controller or production route changes in this package. IA-04–IA-12 not accepted; final owner acceptance remains separate.
