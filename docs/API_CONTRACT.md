# API contract baseline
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
