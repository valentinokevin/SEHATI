# API contract baseline

> **Recovery status update (15 December 2026, WIB):** R4 and R6 HTTP contracts below are owner-accepted for the local synthetic backend, as of checkpoint `c704dfb1e6d38b3c2c875ab6b1a642543853b3ef`. The word “candidate” and pending-runtime statements in dated sections are historical. R6-C reported 375 PHP tests / 16,829 assertions and 28 JS tests, all passing; 83 application routes, 25 authenticated human JSON endpoints (15 POST), six restricted guest endpoints. See [F2 Recovery Completion Report](F2_RECOVERY_COMPLETION_REPORT.md) for current scope, provenance, deferred work and publication gates. This does not authorize new frontend behavior, target deployment, clinical use or unrestricted registration.
See master §33.1 for inputs, errors, scope. Same-origin JSON endpoints are mounted in routes/web.php with session and CSRF. Device endpoints in routes/api.php require scoped Sanctum bearer credentials; successful authorization currently reaches the 501 domain placeholder. No patient endpoint returns patient data at scaffold stage. All planned API actions return 501; do not implement frontend success behavior until the corresponding feature test passes. Health endpoint alone returns actual 200 (application bootstrap; not database health). For route names see SCREEN_MAP.json and `php artisan route:list`. Resource-bearing screens are placeholders; bind visit/appointment IDs and authorize policies before showing real data. Use response `{data: ...}`, standard Laravel 422 `message/errors`, 409 conflict, 403 forbidden; preserve nullable EWS level.


## F1 backend security baseline — 12 December 2026

This historical checkpoint records the introduction of scoped technical credentials. No business endpoint has been activated: successful authorization still reaches the 501 placeholder. Human JSON routes use session + CSRF, role checks and applicable resource policies. Protected history pages additionally require current-password confirmation (300-second fixed proof); the existing W28 GET route remains, with POST `/warga/history/verify` named `warga.history.confirm` and a temporary backend form. The W28 final UI remains FE-A scope. Idle timeout is 900 seconds server-side. Errors under `/api/v1/*` render JSON even without Accept; exception responses are no-store, JSON 5xx exceptions are generic.

Technical POST `/api/v1/iot/measurements` and `/api/v1/sync/events` require a real persisted Sanctum bearer for an authorized simulated Device. Exact abilities: `iot:measurements:write` and `sync:events:write`. No wildcard or permanent token; lifetime default 60 minutes, maximum 24 hours. Sync is gateway-only. Kiosk binding, READY/ACTIVE, visit and active screening scope (measurement) are checked; sync permits historical same-kiosk visits at envelope level only. Provisioning is internal and guarded local/testing; no public token API. See `docs/F1_3_3_IMPLEMENTATION.md` and Revision 1 notes for exact envelope validation and timezone-safe comparisons. Valid authorization still yields 501; 401/403/419/422/429 are intentional error responses; malformed human path identifiers can return 404. Do not display fake clinical success. Actual history data, request payload business validation, transaction-level reauthorization, idempotency and sync ACK remain later-phase tasks. No change to master §33.1 contract is authorized by this register.

## F1.4.2–6 — Authentication Refinement (14 December 2026, local candidate)

The implemented local web authentication contract is specified in AUTHENTICATION_CONTRACT.md: GET/POST /warga/login for NIK + password, existing /login for KADER/DOKTER email + password, history proof unchanged. Registration pre-login F2 requires scoped kiosk verification, no blanket removal of authorization. All current domain endpoint statuses remain unchanged until implementation and tests. No new live API implied.

## F1.4.6 — Shared human JSON API helper

`resources/js/shared/http.js` exports `apiFetch(path, options)`.

### Request contract

- Human same-origin JSON API only. Server-side session, role,
  authorization and consent checks remain authoritative.
- Paths must start with `/api/v1/` and contain canonical segments
  consisting only of ASCII letters, digits, hyphens and underscores.
  Query parameters may be URL-encoded. Absolute URLs, protocol-relative
  URLs, encoded pathname segments, traversal, fragments, ambiguous
  separators and trailing slashes are rejected.
- Origin and normalized pathname are verified before Fetch.
- Supported caller options: `method`, `body`, `signal`.
  Supported methods: GET, POST, PUT, PATCH and DELETE.
  GET does not accept a request body.
- Fetch enforces `mode: same-origin`, `credentials: same-origin`,
  `redirect: error` and `cache: no-store`.
- Accept and Content-Type use application/json.
  CSRF is read from the shared meta tag; mutation methods require it.
  The optional body is JSON serialized.
- Caller-supplied headers, bearer authorization, credential mode
  and redirect overrides are rejected.

### Response contract

Successful responses must have an application/json or supported
application/*+json media type and parse to a non-null JSON object.
A successful HTTP status alone does not establish domain success.

Null, array, scalar, malformed JSON, HTML and empty success bodies
are rejected. HTTP 204, multipart upload and binary response
workflows require separately reviewed contracts.

| Error code | Meaning |
|---|---|
| INVALID_API_PATH | Rejected destination or path |
| INVALID_API_OPTIONS | Rejected options, method or body |
| CSRF_TOKEN_MISSING | Mutation cannot proceed |
| NETWORK_ERROR | Generic Fetch failure, including blocked redirects |
| UNEXPECTED_REDIRECT | Detected redirect response |
| INVALID_API_RESPONSE | Invalid successful response |
| HTTP_ERROR | Unsuccessful HTTP status |

HTTP errors preserve `error.status` and `error.data`.
Valid backend JSON error objects retain their fields.
Malformed error bodies use a generic fallback object without losing
the HTTP status. AbortError remains distinguishable.

For session expiry, inspect HTTP 401 and `error.data.code` equal to
`SESSION_EXPIRED`. Preserve 403, 404, 409, 419, 422, 429 and 501
semantics. A 501 response is not a successful domain action.

The helper does not automatically redirect, retry, persist data,
log credentials or synthesize clinical success.

### Verification and limitations

Step 56.4: 20 API helper tests and eight page restoration guard tests
passed locally. Vite production build passed. Step 56.5 adds the
JavaScript suite to CI; actual remote execution is still pending.

No domain JavaScript consumer was identified in the reviewed source.
Tree-shaking may remove the unused helper from generated assets.
Mocked Fetch tests do not establish actual browser-to-domain-API
integration; feature-specific browser testing remains required.

Existing API routes, response statuses, technical bearer boundaries
and 501 domain placeholders remain unchanged.

### Final local regression — Step 57

The complete PHP regression suite passed: 128 tests and 13,948
assertions. The JavaScript regression suite passed all 28 tests.
Production Vite build passed in 132 ms.

The application route inventory remains 71, including 19 human
JSON endpoints, two technical POST endpoints and one health endpoint.
No domain endpoint was activated.

See `F1_4_6_SECURITY.md` for the local security acceptance record.
Remote CI and real-browser domain API integration remain pending.


## R4 — Authenticated synthetic identity HTTP candidate

This section supersedes the identity-only placeholder statements above; all other domain and technical endpoints retain their existing 501 behavior after authorization. Local candidate only, subject to guarded runtime tests and owner acceptance. No frontend or deployment change.

| POST /api/v1/identity/... | Role | Required JSON fields | Optional JSON fields | Success |
|---|---|---|---|---|
| contexts | KADER | kiosk_id, mode, subject_ref | participant_user_id (required for WARGA_SELF, forbidden for KADER_RECORDED_SUBJECT) | 201 |
| contexts/{context}/cancel | KADER | reason | none | 200 |
| consents | WARGA, KADER | context_id, accepted, policy_version | handoff_token (WARGA_SELF), recorded_decision (required true for Kader) | 201 |
| consents/{consent}/revoke | WARGA, KADER | reason=WITHDRAWN | recorded_withdrawal (required true for original Kader recorder) | 200 |
| verifications | WARGA, KADER | context_id, consent_id, fixture_id | none | 201 verified |

- All five routes use the web guard, role restrictions, CSRF, F1.4 idle controls and R3 serialized encrypted database sessions. Guests, Dokter and unauthorized subjects are denied. Exact canonical catalog and linked Warga profiles are checked; A01 remains an accountless Kader subject. Only WARGA_SELF and KADER_RECORDED_SUBJECT are accepted. Guardian flow, real identity input, account creation, patient linking, registration, clinical operations and guest enrollment remain deferred. POST /api/v1/patients still returns 501 after authorization.
- Raw JSON object, UTF-8 application/json (optional charset=utf-8), max 16,384 bytes. Reject non-JSON (415), oversize (413), query parameters, duplicate names (including escaped equivalents), nested values, unknown fields, wrong types, noncanonical fixture keys and unsupported modes/policy (422). UUID path constraints return 404; no coercion or form/query merge. Policy identity-demo-v1 only. Explicit accepted boolean (including decline). Cancellation reasons LOST_HANDOFF, DECLINED, ABANDONED, SESSION_LOST. No guardian policy or relationship input.
- Shared IP counter 60/60s across identity routes before authentication; reserve 5/60s per actor, verify 10/60s per actor. 429 Retry-After; counter/lock failure fails closed. No extra IP charge at controller. Retain existing F1.4 and technical bearer boundaries.
- Handoff is encrypted, intended-account/context/subject-bound, single decision under DB lock, valid strictly less than 300 seconds. Before consent it is NOT bound to a preselected recipient session ID: the intended authenticated account's first valid session consumes it. Other accounts cannot consume it; subsequent replay cannot bind a second session. The consent marker is bound to the actual recipient session and rotation invalidates its use for verification. Withdrawal remains independently authorized for the original consenter/recorder; no automatic context adoption. Restricted guest pairing is a separate R6 contract.
- Verification is simulated, valid strictly less than 900 seconds, with no patient link or consumption grant in R4. Successful result: data.verification_id, status, outcome_code, expires_at, masked_profile (null), next_action, simulated and message. Failed simulated outcomes NOT_FOUND/MISMATCH/OCR_FAILED return 422 with safe result and message/errors; TIMEOUT/UNAVAILABLE return 503 with safe result. Never return raw NIK, OCR, profile demographics, credentials or SQL diagnostics. Reserve may return handoff_token only to authorized issuer; conflict may provide recoverable_context_id only to assigned Kader after provenance checks. Treat handoff token as confidential. All responses no-store. Error statuses 401,403,404,409,419,422,429,503 retain semantics.
- Candidate inventory: 75 application routes, 23 human JSON endpoints (13 POST), two technical POST and one health endpoint. No master changes; no deployment or clinical acceptance.

## R6 — Restricted fixture-only pre-login enrollment candidate

This section supersedes only the guest-enrollment/account-creation deferral in R4. It does not activate `POST /api/v1/patients`, existing-patient resolution/confirmation HTTP, accountless Kader registration HTTP, guardian, or any clinical endpoint. No new guard, frontend or schema; no actual population identity or real provider. Owner-approved R6-B2 route/eligibility/pairing reconciliation; candidate pending guarded runtime acceptance.

All requests below are POST under `/api/v1/enrollment/`, raw JSON only, with the existing web CSRF and durable serialized encrypted database session. First obtain a normal guest web session and CSRF via the existing Warga login page. Start uses `{}` (not `[]`). `pairing_id`/`context_id` are server-issued UUIDs and the same identifier once reserved. No query input, duplicate names, nested values, actor ID, role, email, NIK, demographic input or arbitrary subject supplied by guest. Same 16 KiB limit and strict parser as R4. Every response is private/no-store, with a `data` object on success and a generic `message` on failure. Do not log or flash pairing codes, password inputs, session identifiers or receipt contents.

| Path | Access | Required JSON fields | Success data (besides simulated=true) | HTTP |
|---|---|---|---|---|
| pairing/start | Guest with persisted web session | none | pairing_id, expires_at | 201 |
| pairing/authorize | Authenticated assigned Kader | pairing_id, kiosk_id, subject_ref | context_id, pairing_code, expires_at | 201 |
| pairing/redeem | Original guest session | pairing_id, pairing_code | state=PAIRED | 200 |
| consent | Bound guest | pairing_id, accepted, policy_version=identity-demo-v1 | accepted | 200 |
| verify | Bound guest | pairing_id, fixture_id | status=VERIFIED, expires_at | 200 |
| complete | Bound guest | pairing_id, password, password_confirmation | next_action=WARGA_LOGIN | 201 |
| cancel | Bound guest | pairing_id | cancelled=true | 200 |
| reservation/cancel | Original authenticated Kader issuer | context_id | cancelled=true | 200 |

- Pairing challenge is random UUID; issuer authorizes a trusted P01/P02/P03 fixture at an active assigned kiosk during screening service hours. The guest must redeem the eight-digit random code returned only to that issuer; exact original guest session digest and marker required. Both authorization and redemption must occur strictly before 300 seconds from challenge creation. Three incorrect codes consume the challenge permanently (persist attempts before returning rejection); different sessions cannot use or consume it. Repeated redemption is denied. Pre-proof actions expire strictly before 900 seconds from redemption; proof valid strictly before 900 seconds from verification start. Ordinary 900-second session idle, logout/rotation/deletion and active Kader assignment checks still apply. No auto-pairing with another session. Code digest is in the encrypted receipt only until redemption. Treat both challenge and code as confidential; use the supervised Kader handoff, not an open public registration workflow.
- Dedicated database cache namespace `sehati:enrollment:receipt:v1:` stores authenticated ciphertext with an expiration timestamp; direct transactional reads/writes on the same PostgreSQL connection, not a second cache transaction. Existing table, no extra schema. Bounded expired-receipt pruning (20 per start); no broad flush. Receipt absence/expiry/tampering fails closed. Session, receipt, kiosk/context, issuer/assignment, subject and relevant canonical records are checked under locks. Subject advisory lock is nonblocking, business row-lock wait capped at two seconds. Shared enrollment IP 60/minute, session and context 30/minute, Kader actor 10/minute; 429 with Retry-After. Separate 3-attempt pairing cap is durable and independent of rate windows. Framework database cache configuration is required; failure returns 503.
- Guest explicit SELF decision is evidence in the encrypted receipt, not a canonical consent row with invented actor FK. Pre-account events are minimal SYSTEM audit events except the actual Kader authorization/cancellation (HUMAN). Decline/withdrawal erases receipt; no user or canonical consent/verification record. A verification attempt is reserved in a transaction, mock OCR/Dukcapil call runs outside business transaction, outcome is rechecked and committed; only same-subject canonical success can complete. No retry of a consumed, failed, or interrupted proof; cancel and initiate a new supervised pairing. No demographic or masked-profile response to guest. Canonical SELF records are materialized only in the completion transaction with the actual new user/consenter and recorded decision, verification start/success and consumption times; SYSTEM enrollment-completion audit does not claim prior authentication. No fabricated Kader SELF consent.
- Completion requires P01/P02/P03 canonical manifest UUID and alias, neither alias nor UUID/NIK profile already present. A01 stays accountless Kader; C01 deferred. No implicit orphan adoption, overwrite, reset or arbitrary synthetic NIK. Password minimum 12 Unicode code points, maximum 72 UTF-8 bytes, no NUL, exact confirmation; no trimming, bcrypt only. Hash before transaction, never persist plaintext. User (WARGA), linked profile, canonical consent, consumed verification, kiosk session link and completion audit commit atomically with receipt deletion. Unique/expiry/assignment/evidence/audit failure rolls back all writes. No auto-login: invalidate guest session and rotate CSRF after commit; then use normal NIK/password login. If post-commit session write fails, account still exists and receipt is gone; never retry account creation to recover the response. No clinical rows. Linked pre-visit context remains open for later modules (no clinical activation); completion does not fabricate Kader closure. For abandoned unlinked reservations, guest cancellation removes receipt only; original Kader issuer can explicitly close their own unlinked enrollment reservation, even after assignment loss, using audit provenance (also after receipt expiry/pruning). No closure of linked/clinical or R4 reservations.
- Error semantics: 401 missing/invalid durable session or auth; 403 wrong role/session/subject/code; 409 conflict, stale state, contention, duplicate or expiry; 413 size; 415 media; 419 CSRF; 422 malformed input or simulated verification failure; 429 throttled; 503 unavailable; generic 500 on unexpected internal failure. No identity existence disclosure to unbound guest.
- Candidate inventory: 83 application routes, 25 authenticated human JSON endpoints (15 POST), six restricted guest JSON POST endpoints, existing technical and health routes unchanged. No production or clinical acceptance.


## F2.2.3 — Guardian Verification G2–G3 local candidate

Owner-approved GD-01–GD-20; executable candidate pending runtime and repository acceptance. Seven authenticated POST operations under `/api/v1/identity/guardian/`: `contexts` (KADER: kiosk_id, subject_ref=C01), `consents` (WARGA: context_id, handoff_token, accepted, policy_version=guardian-demo-v1), `verifications` (KADER: context_id, fixture_id=C01_GUARDIAN, relationship_confirmed=true, recorded_decision=true), `grants` (WARGA: context_id, confirmed=true), `contexts/{context}/withdraw` (WARGA: reason=WITHDRAWN), `contexts/{context}/cancel` (original KADER: approved cancellation reason), `consents/{consent}/revoke` (actual guardian WITHDRAWN or original assigned KADER RELATIONSHIP_INVALID). First four return 201, latter three 200. Grant completion returns the consent UUID to the authenticated guardian as revocation locator. Strict flat JSON, 16 KiB, CSRF, private/no-store, persisted session and scoped rate limits. P01 authenticates normally; C01 remains accountless and distinct. Only guardian receipt/session-bound completion can grant access. Existing SELF/A01/guest contracts and generic patient 501 remain unchanged. Expected inventory: 90 application routes, 32 authenticated human JSON (22 POST), six restricted guest POST. These counts and all runtime behavior must be verified, not assumed.

### F2.2.3 local acceptance evidence (G4-B)

The preceding Guardian contract is now locally implemented and owner-accepted as a bounded automated runtime baseline: 389 PHP tests / 17,714 assertions, 28 JS tests, Vite build PASS; 90 application routes, 32 authenticated human JSON routes (22 POST), and six restricted guest POST routes verified by the local suite. `patient_guardians.verified_at` records Kader verification, while grant creation and proof consumption record Warga completion. Historical SELF/A01/guest restrictions continue to apply to their own endpoints; the dedicated Guardian routes do not expand ordinary login eligibility. See [Guardian verification acceptance and residual coverage](F2_2_3_GUARDIAN_VERIFICATION.md). Local checkpoint authorization is not publication, browser/clinical/production acceptance, or deployment approval. Remote CI and integration remain pending.

## F2.3.1–F2.3.5 · Patient health context (local candidate, 2026-12-16)

The preceding G4-B publication status is historical. Guardian PR #8 merged to `1b964ed8b04cf194d088438393c1c40fd9ef3876`. Main CI run `49609454846` passed 389 PHP tests with 17,717 assertions, 28 JS tests and Vite. The owner authorized the Peer Review exception. There was no independent approval. The [Guardian coverage limits](F2_2_3_GUARDIAN_VERIFICATION.md) remain open. See the [F2.3 decision and verification record](F2_3_PATIENT_HEALTH_CONTEXT.md) for evidence and the activation boundary.

Both routes use same-origin `web`, `auth`, `role:WARGA`, serialized encrypted database sessions, a current persisted account and a 900-second idle limit. A guest pairing or device token confers no human authority. Each route allows 10 requests per actor per 60 seconds at the handler. A shared early limit covers 60 requests per peer IP per 60 seconds including unauthorized traffic. PostgreSQL holds operational counters only. Send no query parameters. Responses are private with `Cache-Control: no-store, private` and `Pragma: no-cache`. API errors are JSON even without Accept.

### GET `/api/v1/patients/{patient}/health-profile`

Route `api.v1.patients.health-profile.show` requires a UUID, an empty body and `history.reauth` (password confirmation younger than 300 seconds). Supply an independently authorized patient locator. Direct self or an active verified guardian of the approved child may read. A syntactically valid absent or out-of-scope UUID yields the same 403. The latest version alone is returned. Nothing is created on a miss.

HTTP 200 has exactly `{"data":{"patient_id":"<uuid>","health_profile":null,"allowed_actions":["VIEW_HEALTH_PROFILE"],"simulated":true}}` when no version exists. Otherwise `health_profile` is an object with exactly `version` (integer), `conditions`, `routine_medications`, `allergies`, `special_conditions` (each string array or null), `is_pregnant`, `is_postpartum` (each boolean or null) and `recorded_at` (UTC with seconds and Z). Unknown, false and an empty array remain distinct. No identity details, oxygen targets, notes, provenance or write action are returned.

### POST `/api/v1/screening/symptoms/validate`

Route `api.v1.screening.symptoms.validate` requires CSRF via a header and no history proof. It accepts a nonempty raw JSON object, up to 16,384 bytes, `application/json` with optional UTF-8 charset. Duplicates including escaped equivalents, unknown keys, coercions and form substitution are rejected. The validator neither selects a patient nor loads history. All seven keys are optional and individually nullable.

| Key | Non-null values in F2-SYMPTOMS-v1 |
|---|---|
| `chief_complaint`, `duration_text` | Nonblank text up to 500 and 120 Unicode characters respectively, without control or format codes |
| `onset_at` | Real calendar timestamp `YYYY-MM-DDTHH:mm:ss`, optional 1–6 fractional digits, mandatory Z or numeric ±HH:mm through 14:00, no later than server observation |
| `severity` | MILD, MODERATE, SEVERE |
| `condition_change` | IMPROVING, UNCHANGED, WORSENING |
| `symptoms` | Object allowing cold_sweat, shortness_of_breath, acute_chest_pain, acute_radiating_chest_pain, acute_abdominal_pain |
| `danger_signs` | Object allowing the same five codes plus reported_danger_signs, unresponsive, severe_breathing_difficulty, central_cyanosis, active_seizure, heavy_bleeding, persistent_severe_headache, vision_changes |

Map values may only be true, false or null. Empty maps and missing keys imply no per-code answers. Aggregate answers are never expanded. Do not send identifiers, Kader observations, consent, timestamps of recording, role, diagnosis, evaluation or treatment. HTTP 200 is exactly `{"data":{"valid":true,"persisted":false,"simulated":true}}`. It confirms structure only. No echo, draft, clinical assessment, permanent symptoms or consent follows.

Errors carry a bounded `message`. Invalid payloads use 422 with `errors.request`, excessive size 413, unsupported media 415, failed CSRF 419, missing or expired authentication 401, forbidden scope 403, required history 403 with `code=REAUTH_REQUIRED`, malformed UUID 404, state or lock conflict 409, exhaustion 429 with `Retry-After`, unavailable safeguards 503 and unexpected failures 500. Early limits and middleware may reject before the handler. Authorized generic patient, Visit and Visit symptom actions remain 501. There is no public profile mutation, list, routine consent or screening activation here. Candidate inventory is 92 application routes, 34 authenticated human JSON (11 GET and 23 POST), six restricted guest POST and two technical POST.
