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

## F3.1.1–6 · Self-screening candidate

This section updates the earlier placeholder inventory for a local synthetic backend. The 15 actions below use the web session and names prefixed with `api.v1.f31.`. Routes are relative to `/api/v1/`. The two existing Visit POSTs replace their older placeholder input contracts. The remaining 13 operations are additions. See [implementation and evidence](F3_1_KIOSK_VISIT_CONSENT.md).

Use separate same-origin browser profiles for Kader and Warga. Send an empty GET or a UTF-8 JSON object POST of up to 16,384 bytes with the current `X-CSRF-TOKEN` header. Omit query strings. Use lowercase UUIDs from authorized responses, integer versions and revisions, and literal booleans. No caller supplies attribution. Only the fields listed are accepted. All confirmations require true. Changes and answers use the F2.3 vocabularies above. Return envelopes use `data` with `simulated=true`. Successful operations return 200 unless indicated. Errors use a private JSON message with 401, 403, 404, 409, 413, 415, 419, 422, 429 or 5xx according to cause. Respect Retry-After. Re-read authorized state on conflict or uncertain delivery. Never automatically repeat writes.

| Role and action | Method and path | Input and effect |
|---|---|---|
| Assigned Kader · operations | GET kiosks/{kiosk}/operations | Status, connectivity and observation time, device type, readiness, authorization and simulation, day flags and hours, occupancy and exact open context if present |
| Assigned Kader · activate | POST kiosks/{kiosk}/activate | confirmed. Activate a free inactive kiosk during a valid service day |
| Assigned Kader · close | POST kiosks/{kiosk}/close | confirmed. Close only a free active kiosk |
| Assigned Kader · handover | POST kiosk-sessions/{context}/handover | reason from SESSION_LOST, SERVICE_INTERRUPTED, ABANDONED. Release proven linked usage and cancel any live Visit atomically |
| Original assigned Kader · codes | POST kiosk-sessions/{context}/binding-codes | confirmed. 201 with binding_code and expires_at for one supervised exchange. Replaces prior browser authority |
| Warga · resolve | POST identity/patients/resolve | context_id, consent_id, verification_id from current F2 self flow. Returns masked_profile |
| Warga · confirm | POST identity/patients/confirm | Same fields plus patient_id from the masked result and confirmed. Consumes verification once |
| Warga · bind | POST screening/contexts | context_id, confirmed, plus binding_code for enrollment, lost authority or rebind. Use exact source for transfer or exact destination for supervised rebind |
| Warga · context | GET screening/context | Current scoped state or unbound original-giver withdrawal locators. No medical values. A stale or lost binding can require fresh login |
| Warga · accept | POST visits | context_id, decision_ref, policy_version, accepted=true and optional answers. 201 with one PENDING Visit, consent and optional revision 1 |
| Warga · decline | POST screening/contexts/{context}/decline | decision_ref, policy_version, accepted=false. Records decline and releases without a Visit |
| Warga · withdraw | POST screening/contexts/{context}/withdraw | reason WITHDRAWN for an accepted decision or ABANDONED before decision. Separate IDENTITY withdrawal stays at identity/consents/{consent}/revoke |
| Warga · start | POST visits/{visit}/start | context_id, expected_version and optional changes only to create version 1 from 0. Requires current history proof. Check returned status and plan even on HTTP 200 |
| Warga · symptoms | POST visits/{visit}/symptoms | context_id, expected_revision, answers. 201 appends a complete revision to PENDING or IN_PROGRESS |
| Warga · cancel | POST visits/{visit}/cancel | context_id and reason SELF_CANCELLED or SERVICE_INTERRUPTED. Cancels and releases. Does not revoke a consent |

For self identity use existing reservation, handoff, IDENTITY acceptance and verification first. After enrollment obtain a fresh normal login and supervised code. Confirm history before establishing sensitive context. If history confirmation rotates the session after selection, request a fresh code and explicitly rebind. Warga must check the returned context_id because transfer creates a different session. Only a pending interaction returns a decision_ref and notice. W07 must show the entire server notice for `screening-demo-v1`, with no preselected decision, separate accept and decline controls, and independent help. Reject an unknown version or altered text. Use the same reference and version for the explicit decision. Loss of the page or no answer is never a decline.

> Saya menyetujui pemrosesan data simulasi keluhan, profil kesehatan, dan hasil pengukuran yang saya berikan untuk pelaksanaan skrining kesehatan dalam prototipe SEHATI. Saya memahami bahwa skrining ini merupakan simulasi, bukan diagnosis atau pengganti pemeriksaan tenaga kesehatan. Saya dapat menolak atau menarik persetujuan untuk pemrosesan rutin selanjutnya. Penarikan persetujuan tidak menghapus riwayat pemeriksaan yang telah tercatat. Permintaan bantuan tidak mensyaratkan persetujuan skrining rutin.

### F3.1 recovery and rate limits

The binding response and GET `screening/context` use the same bound view. Treat `allowed_actions` as a point-in-time list for the selected context. Every POST rechecks authorization, state and inputs. A bound view includes context_id, identity_consent_id, visit_id, status and consent_id. Visit and screening consent fields can be null.

| Bound state | Actions and response |
|---|---|
| All valid bindings | WITHDRAW_IDENTITY uses the existing IDENTITY revoke endpoint |
| Before decision | ACCEPT_SCREENING during admission hours only. DECLINE_SCREENING and ABANDON require safe release. Includes decision_ref, policy_version and notice |
| PENDING or IN_PROGRESS | APPEND_SYMPTOMS. WITHDRAW_SCREENING and CANCEL_VISIT require safe release. Linked assistance prevents release |
| PENDING during admission | REAUTHENTICATE_HISTORY if proof is missing or expired. With current proof, SUBMIT_INITIAL_PROFILE for a missing snapshot or START_VISIT for an eligible existing profile. Both use the existing start command. Unresolved eligibility gives no start action |
| IN_PROGRESS | The operational plan has only version, required, optional and simulated. A malformed or unsupported stored contract or mismatched snapshot fails closed |

An unbound authenticated self receives `bound=false`, an empty action list and `withdrawal_locators` restricted to that giver's accepted, unrevoked decisions. Each has only id, purpose and kiosk_session_id. Use the purpose-specific withdrawal endpoint. A locator neither selects a patient nor restores authority. After rotation or lost delivery, read current state, obtain supervised rebinding when required and re-read before deciding whether any further command is necessary. Never create another Visit to recover a plan. The checklist comes from the frozen Visit contract validated against its historical snapshot. It omits profile labels, rationale, clinical answers, snapshot references and history. Obtain any necessary protected version or health data through the existing history gate. Clear stale browser state on rotation or context loss. Frontend behavior remains unverified.

Each matched request charges one IP bucket based on the direct peer. In a 60-second window, POST decline, withdraw (including abandonment), cancel and handover share 10 per IP and 5 per actor. GET screening/context (including its HEAD equivalent) uses 30 per IP and the existing shared read limit of 30 per actor. Other F3.1 requests share 60 per IP. Actor limits remain 10 for kiosk mutations, 10 for Visit mutations, 10 for symptom revisions and 5 combined for issuance, binding, resolution and confirmation. Honor Retry-After on 429. A counter failure returns 503. Issuing a replacement code or rebinding still requires ordinary capacity. Assistance is outside these budgets.

No browser presentation, clinical validation or production consent has been established.

## F3.2.2 • Simulated measurement candidate

This section supersedes earlier 501 statements for exactly three routes. See [the ingestion contract and evidence register](F3_2_IOT_MEASUREMENTS.md). No frontend or hardware acceptance is implied.

- POST `/api/v1/iot/measurements` uses the scoped simulated Device bearer and a flat JSON body up to 65,536 bytes. Supply a distinct UUID event_id, visit_id, integer device_id, optional matching integer kiosk_id, parameter, unit, value, quality and measured_at. Include a common acquisition_id UUID only for the two pressure components or the two oximeter components. Single readings omit it. A valid value is a JSON decimal number. RETRY_REQUIRED uses null and a controlled error_code. No patient identifiers, provenance overrides, diagnostics, query fields or replacement lineage.
- On commit, 201 returns `data.event_id`, `data.status=accepted`, `data.quality` and `simulated=true`. Current authorization is mandatory for 200 duplicate. A conflict returns 409, invalid input 422, too large 413, unsupported content type 415, invalid credentials 401, forbidden scope 403, throttled 429 with Retry-After and unavailable protection 503. A lost response permits retransmitting the identical event. Keep the original event ID and immutable values.
- GET `/api/v1/visits/{visit}/measurements` and GET `/api/v1/visits/{visit}/validation` return private no-store active workflow progress. Only the first can include values and derived BMI for bound self or the assigned active doctor. Kader receives status only. Dokter cannot use validation. Warga requires a current durable session and binding. No implicit guardian or historical access. Measurement completeness has no effect on Visit status.
- Sync, replacement attempts, manual fallback, EWS and downstream decisions remain outside this activation.

## F3.3 managed measurements and Kader assistance

All human routes below enforce same-origin session authentication, CSRF on POST, resource and role checks, durable session and private no-store responses. Send a JSON object with the listed fields and no extras. UUID fields are lowercase. See [F3.3 checkpoint](F3_3_CHECKPOINT.md) for the legacy boundary and timeout operation.

| Method and path | Scope | JSON fields or behavior |
|---|---|---|
| POST `/api/v1/visits/{visit}/measurement-attempts` | Bound Warga or assigned Kader | `request_id` UUID, `device_id` positive integer, `group`. Returns attempt ID, number (0–2), state and UTC deadline. Reuse the same UUID to retry the start request after uncertain delivery. |
| POST `/api/v1/iot/measurements` | Existing scoped simulated Device bearer | F3.2 envelope plus `retry_attempt_id` for each managed event. For a pair, `acquisition_id` equals the attempt ID. Submitted values and event IDs retain F3.2 rules. The server supplies `prior_event_id`. |
| GET `/api/v1/visits/{visit}/validation` | Existing Warga/Kader scope | Adds latest attempt state per group. Deadlines are exclusive. |
| POST `/api/v1/visits/{visit}/manual-measurements` | Assigned Kader | `request_id` UUID, `group`, `reason` equal to `SENSOR_EXHAUSTED`, and `values` object mapping the group's exact parameter keys to decimal strings in their canonical units. A pair requires both readings. Returns 201 or 200 on identical replay. |
| POST `/api/v1/visits/{visit}/assistance` | Owned or assigned open Visit | `request_id` UUID and `reason` equal to `REQUEST_KADER`. Can be requested during PENDING without sensor data or booking. |
| GET `/api/v1/kiosks/{kiosk}/assistance` | Assigned Kader | Up to 100 REQUESTED or ACKNOWLEDGED requests with IDs, reason, status and request time. |
| POST `/api/v1/kiosks/{kiosk}/assistance` | Assigned Kader | `request_id` from the inbox and `action` equal to `ACKNOWLEDGE` or `RESOLVE`. The server records the actor and timestamp. |

Groups are `BLOOD_PRESSURE`, `PULSE_OXIMETER`, `temperature`, `weight` and `height`. No additional attempt is allowed after success or exhaustion. A late new event receives 409. A previously committed exact event can still receive 200 with current authority. Follow the deadline and wait for reconciliation before requesting a retry after silence. Preserve separate event IDs for separate components and use a new request UUID for each new attempt.

A managed pair becomes effective only when both lineage heads belong to the same successful sensor attempt or the same atomic Kader manual submission. While the pair is incomplete, a withheld technically VALID component appears as missing in validation and is omitted from detailed measurements. Failure and exhaustion outcomes still appear with null values. The incomplete acquisition family is reported separately. Historical sensor events retain their original quality. F3.2 legacy projection remains compatible.

Screening withdrawal, cancellation, and release close outstanding attempts as `CANCELLED` under the screening transaction. This state records an audit entry and preserves existing events. It creates neither an unavailable measurement nor an assistance request. Subsequent device submissions still require current screening authority.
