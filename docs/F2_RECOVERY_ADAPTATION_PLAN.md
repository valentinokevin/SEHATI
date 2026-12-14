# F2 Recovery and Authentication Adaptation Plan

Date: 14 December 2026 (WIB)
Status: static review and proposed recovery plan; no F2 implementation or runtime acceptance.
Scope: synthetic academic demonstration only.

## 1. Baseline and evidence

- Accepted F1.4 main: `a40b47c2d44ede01ff66988110b98aa198bf6c27`; PR #5 merged; tree `aeaef70575f2f37cc0b3b69d050d4379e12e48e0`.
- Local F2 preservation: `backup/f2-2-2-before-nik-auth`, `1c58078f8f96eb185b3edd337a6b829f168b7a80`.
- Common ancestor and F2 parent: `13d9f4ee25ddcad75ccbd62f98858646c3b964b0`.
- Source review archive: `SEHATI_F2_Source_Review_1c58078_SANITIZED.zip`, 136548 bytes, 75 exact entries (62 F2 files, 6 ancestor versions, 6 accepted-main versions, metadata); CRC inventory and UTF-8/JSON parsing verified.
- F2 delta: 62 files, +3834/-11; 56 new paths, six shared changes, no deleted path. Accepted main delta from common ancestor: 92 files.
- Local export reported Gitleaks 2 findings / 1 distinct matched value / six substitutions in five files; rescanned with zero detected leaks. Sanitization affects review copy only. Archive is not an executable baseline.
- Accepted main remote CI: 128 PHP tests / 13951 assertions, 28 JS tests per run; all three runs passed (49315468634, 49315837287, 49317257845). Local baseline: 128 PHP / 13948 assertions and 28 JS tests. No F2 test executed against accepted main during this review.

Sources: exported three-way source and historical F2 reports; accepted-main `docs/AUTHENTICATION_CONTRACT.md`, `app/Services/Auth/SyntheticNik.php`, `app/Services/Auth/SessionSecurity.php`, `database/fixtures/scenarios.json` and migration `2026_12_11_000103_reservation_session_identity.php` retrieved at the exact accepted SHA. Use the live main after documentation publication only after confirming its application tree remains equivalent.

## 2. Confirmed compatibility findings

| ID | Evidence | Required disposition |
|---|---|---|
| COMPAT-G01 | `IdentityData` and `AuthorizationRegistry` hardcode legacy string regex; `FixtureRegistry` hardcodes absent-reference identity; `CatalogFormat` requires F2.1.2-v1. F1.4 `SyntheticNik` recognizes exact P01–P03 and test-only factory range. | Version a canonical fixture catalog and use exact reserved values; preserve separate verification and login allowlists. |
| COMPAT-G02 | `PreVisitContextService::actor`, `reserve`, `eligibility`, `IdentityHandoff::open`, `IdentityConsentService::decide`, and `NewPatientRegistrationService::register` depend on an already authenticated Warga user for SELF. F1.4 login requires linked profile. The old registration service only creates a profile, never an account. | Separate restricted pre-login enrollment from authenticated existing-patient flow; atomic account/profile creation; no blanket guest access. |
| COMPAT-G03 | F2 binds custom StartSession and appends IdentityIpThrottle; main adds shared human-login limiter, portal routing, trim/flash protections and exception-argument protection. | Reconcile six shared files from accepted main, then verify session ID rotation, lock order and actual route middleware. |
| COMPAT-G04 | F2 HTTP tests use old email login and account-only Warga fixtures; service tests can use direct authenticated test actors. Legacy IDs appear in fixtures/tests. Old route counts and historical regression targets are stale. | Use real NIK login and exact linked fixtures for HTTP, keep service-only tests distinct, add guest enrollment tests, preserve F1 assertions. |
| SEC-F2-01/02 | Sanitized `ocr_cases.json` line 73 contains a case_key with null extraction; adapter tests resolve it and test invalid provider mapping; docs and HTTP/service tests expect OCR_FAILED without provider invocation. | Strong evidence of a fixture-label false positive rather than API credential. Original literal withheld; locally confirm exact matches are fixture labels, then replace consistently with a short canonical key such as `P01_NO_TEXT` and rescan. No global allowlist or scanner disable. If any actual credential is identified, revoke/rotate before publication. |

### 2.1 Catalog proposal (not a new authentication approval)

| Subject | Proposed verification identity | Login eligibility |
|---|---|---|
| P01 | `0000000000000001` | Existing F1.4 approved catalog |
| P02 | `0000000000000002` | Existing F1.4 approved catalog |
| P03 | `0000000000000003` | Existing F1.4 approved catalog |
| A01 | `0000000000000101` | No; accountless Kader-recorded subject |
| C01 | `0000000000000201` | No; child/guardian module deferred |
| P01 negative absent-reference case | `0000000000000099` | No; negative lookup only |

The last three values are proposals requiring explicit confirmation before implementation. Canonical P01/P02/P03 name, birth_date and sex match accepted scenario fixtures; P02/P03 birth_date remains null (do not derive DOB from fixture age). Keep account_alias internal only, not a Warga login credential or recovery email. Do not widen SyntheticNik::isEligible to all verified identities or all 16 digits. Factory-range eligibility remains testing-only. Use a versioned exact mapping, update the four catalogs and loader together; keep duplicate-key, subject, guardian, behavior and canonical-JSON checks. Preserve 10 OCR cases, 4 provider reference rows, 5 authorization subjects and 8 provider behavior rows unless an approved change is recorded. Retain deterministic mock-only outcomes, no network/KTP.

## 3. Enrollment architecture — decision gate before implementation

Current normative F1.4 contract §5 requires server-bound kiosk context, explicit consent, expiring one-time mock verification, atomic account/profile creation and password confirmation, while retaining one web guard. Current schema requires non-null `consents.actor_user_id` and `identity_verifications.actor_user_id` with user FK; `ck_consents_03` requires non-null consenter for SELF/GUARDIAN and null for RECORDED_SUBJECT. The old handoff requires participant_user_id and cannot represent an accountless self-enrollment.

Proposed approach: introduce a narrowly scoped guest enrollment state (not a login identity, not a second human guard). An authorized assigned Kader reserves a trusted synthetic subject context; a short-lived one-use server-bound handoff is bound to the intended guest session and reservation. Before account exists, guest may only perform explicit enrollment consent, mock verification, and registration completion; no history, profile browsing, guardian grant, clinical operation or regular identity endpoints. Do not let caller supply arbitrary subject identity or actor/user_id. Apply CSRF, IP/context/session throttles, body-only validation, no sensitive flash/log/storage, strict expiry and replay controls. Maintain minimum necessary server-side evidence. The existing account-linked Warga path continues to use normal authentication and exact actor/owner checks. Do not simply treat a guest as WARGA or call Auth::login before a linked profile exists.

Schema design decision: document how pre-account consent and verification are evidenced without violating non-null actor FK or fabricating user/consenter. Evaluate server-held restricted enrollment receipt with durable one-time reservation binding and deferred canonical SELF records in the atomic completion transaction (actual timestamps and provenance, no false claim of prior persisted user), versus an explicitly approved additive enrollment schema if durable pre-account evidence is required. The receipt approach is a proposal, not established schema compatibility; require design review of audit chronology, lost session, withdrawal, replay, concurrency and failure persistence before coding. Do not silently substitute Kader RECORDED_SUBJECT consent for self consent or create a dummy user to satisfy foreign keys.

Completion must recheck active reservation/assignment, consent, trusted canonical subject, 900-second verification deadline and uniqueness under locks. Password/confirmation per F1.4 policy (nonempty, <=72 UTF-8 bytes, no NUL, accepted length/strength contract); hash once, never persist plaintext. Internal unique synthetic email; account/profile and valid consent/verification link and consumption atomically with audit. No implicit adoption of orphan accounts or existing profiles, no password reset using NIK/OCR; distinguish duplicate safely without disclosure. Roll back all writes on expiry, audit, uniqueness or state conflict. On success discard enrollment context and use normal Warga NIK/password login with fresh session/CSRF. Existing-patient recognition before login may disclose only a generic next action, never masked or full patient identity to an unauthenticated browser. Guardian uses own linked adult account, C01 separate, no guardian grant/receipt implementation until F2.2.3; guardian account fixture identity requires its own approved mapping.

Kader accountless path can retain existing `register` behavior (`user_id=null`, explicit recorded decision, no password access, no account creation). Kader cannot claim linked profiles. Authenticated existing Warga retains exact user/profile match and consent. Preserve no Visit, measurement, health-profile or clinical writes in F2.2.1–2 scope. Do not enable patient registration HTTP route merely by recovering internal service.

## 4. Six shared paths and route union

| Path | Reconciliation |
|---|---|
| app/Providers/AppServiceProvider.php | Keep main policies and human-login 5/min IP limiter; add F2 StartSession binding only after middleware tests. |
| bootstrap/app.php | Preserve exception_ignore_args, dontFlash, trim exemptions, portal redirects, role/session middleware and JSON behavior. Add identity-only global throttle before auth/CSRF; verify guest and technical isolation. |
| database/fixtures/foundation_route_security.json | Union keyed by method/URI; retain 71 main routes, add 4 identity POST routes, rename/replace existing verification placeholder as planned. |
| routes/web.php | Keep both login portals and guest rules; preserve five authenticated identity ops with role/UUID constraints. No public patients endpoint or implicit grant. |
| tests/Feature/FoundationSecurityGateTest.php | Retain F1.4 login fixture, rate, role, CSRF, no-store and technical separation assertions; update expected counts and only approved identity malformed-input responses. |
| docs/API_CONTRACT.md | Keep F1.4 active contract and label F2 candidate vs actual results. Update endpoint and response contract only after runtime validation. |

Intermediate authenticated F2 activation projection: 75 application routes, 23 human JSON endpoints, 13 human JSON POST endpoints (71/19/9 plus four new POSTs, existing verification changes from 501); final registration API not included. Five F2 operations: reserve context, cancel context, decide consent, revoke consent, verify identity. Actual counts must be generated after integration. Guardian receipt and patient creation HTTP remain unimplemented until separately accepted. A new enrollment API would require a separate route inventory and contract review, not uncounted routes.

## 5. Recovery sequence and stop gates

Use a new local recovery branch from verified main after the documentation-only closure PR. Preserve `1c58078`, `24e767e` and permanent branches. Do not cherry-pick the entire backup or copy the sanitized archive into working source. Recover exact original Git blobs selectively, compare content, adapt, lint, run tests, checkpoint each validated stage. Keep the original F2 history local and unchanged.

| Stage | Work | Acceptance |
|---|---|---|
| R0 | Freeze baseline; review identity/enrollment decisions, preserve seven historical docs with dated supersession notices; local secret hygiene. | Clean workspace, backup intact, exact source and main SHAs, scoped owner approval of catalog/enrollment contract. |
| R1 | Restore adapters, catalog parsers and four fixtures; map IDs and OCR failure label. | Pure adapter tests, all success/failure outcomes, exact reserved identities, absent lookup, noncatalog/real-looking reject, malformed/duplicate/cross-subject catalog reject, no external calls. |
| R2 | Restore authenticated existing-user and Kader context, handoff, consent, verification, rules, audit and transactions. Keep guest enrollment separate. | Service regression for roles, subject, explicit decision, revocation, replay, canonical match, 299/300 handoff and 899/900 verification, assignment/calendar/timezone, independent DB contention and rollback. No new patient/clinical records. |
| R3 | Adapt durable web session serialization, persisted row recheck, lifecycle, pending reconciliation and rate limits. Reconcile provider/bootstrap. | Actual encrypted DB session tests for both portal logins, history rotation, logout contention 409 (not success), stale cookies, idle expiry, concurrent requests and lock failure. Array cache/session behavior retained where appropriate for tests; no technical bearer regression. |
| R4 | Restore five authenticated identity routes and controller/parser; reconcile four remaining shared files. | Real route tests; 75/23/13 intermediate inventory, 16 KiB raw JSON limit, 413/415/422, duplicate/query/nested input rejection, 401/403/419/429, scoped 409/503, no-store, IP 60 and actor 10/5 per min, no fake domain success. Registration stays 501. |
| R5 | Restore internal existing-patient resolve/confirm. | Masked projection only after authenticated authorization, exact ownership/canonical data, explicit confirmation, expiry and unique consume under lock, rollback/audit and withdrawal; no HTTP expansion. |
| R6 | Adapt new-patient service and implement only approved restricted pre-login account/profile flow; keep Kader accountless mode. | Atomic account/profile linkage; no user-only or profile-only residue; reject mismatched proof, duplicate, expired/revoked context, weak/invalid passwords, replay, session fixation, guardian/role abuse; verify real NIK login after success. If architecture is not approved, keep self-registration disabled and document partial recovery. |
| R7 | Combined regression, local browser and source security review, controlled PR/CI. | Preserve 128 baseline PHP and 28 JS test cases (or explicitly reconcile changed assertions), recover and adapt every old F2 test; run additional enrollment cases. Isolated local PG guard, pre/post 32/8/0 where schema unchanged, no secret leaks, build and Blade compile, remote required CI, exact source/route inventory. No formal F0/F1, production or clinical gate closure. |

Run targeted tests only when their dependencies and actual route binding are available; `IdentityCandidateRoutes::register()` asserts production-like route wiring and must not be bypassed or replaced with test-only fake routes. `identity_session_worker.php` is CLI/testing-only; keep SeedSafety guard and bounded timeout. Tests using in-process auth/session markers are service evidence, not browser login evidence. HTTP fixtures must use real linked profiles and portal-specific credentials; avoid weakening F1.4 to support old account-only test fixtures. Keep cleanup scoped to owned synthetic records; no shared/Neon migrations or seeding. If an additive enrollment migration is approved, update schema manifest and baseline explicitly instead of silently retaining 32/8 assertions.

Historical F2.2.1 baseline: 255 PHP tests / 12689 assertions in old architecture. F2.2.2 historical target: 277 tests, not executed/accepted in this review. New combined count must be derived from actual suite including data-provider cases; do not simply add 277 to F1.4 count because F1 coverage overlaps. No claim that F2.2.2 is already runtime PASS.

## 6. File-by-file recovery register (62 files)

Disposition is a static review recommendation, not a verified executable result. Reuse candidate means the core implementation may be retained pending dependency and runtime verification. Adapt means planned review/change; not every line necessarily changes. Reconcile means manual three-way integration starting from main.

| Stage | File | Disposition | Review requirement |
|---|---|---|---|
| R0 | `docs/F2_1_2_IMPLEMENTATION.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_1_3_IMPLEMENTATION.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_1_4_FINAL_INTEGRATION.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_1_4_HTTP_CANDIDATE.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_1_4_PRE_ACTIVATION.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_2_1_EXISTING_PATIENT.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R0 | `docs/F2_2_2_NEW_PATIENT.md` | Historical | Retain dated records with supersession note; do not import old PASS or route counts as current. |
| R1 | `app/Integrations/Dukcapil/DukcapilProvider.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/Dukcapil/MockDukcapilProvider.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/Identity/AuthorizationRegistry.php` | Adapt | Exact reserved identity set and subject linkage; separate verification eligibility from login eligibility. |
| R1 | `app/Integrations/Identity/CatalogFormat.php` | Adapt | Version and canonical JSON validation must match revised fixture catalog. |
| R1 | `app/Integrations/Identity/FixtureCase.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/Identity/FixtureRegistry.php` | Adapt | Exact reserved identity set and subject linkage; separate verification eligibility from login eligibility. |
| R1 | `app/Integrations/Identity/IdentityData.php` | Adapt | Exact reserved identity set and subject linkage; separate verification eligibility from login eligibility. |
| R1 | `app/Integrations/Identity/OcrResult.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/Identity/ProviderResult.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/OCR/MockOcrProvider.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `app/Integrations/OCR/OcrProvider.php` | Reuse candidate | Retain typed descriptor/result and registry trust; rerun adapter tests. |
| R1 | `database/fixtures/identity_v1/authorization.json` | Adapt | Map reserved identities consistently; rename OCR failure case; update version and preserve all outcomes. |
| R1 | `database/fixtures/identity_v1/dukcapil_reference.json` | Adapt | Map reserved identities consistently; rename OCR failure case; update version and preserve all outcomes. |
| R1 | `database/fixtures/identity_v1/ocr_cases.json` | Adapt | Map reserved identities consistently; rename OCR failure case; update version and preserve all outcomes. |
| R1 | `database/fixtures/identity_v1/provider_behavior.json` | Adapt | Map reserved identities consistently; rename OCR failure case; update version and preserve all outcomes. |
| R1 | `tests/Support/IdentityAdapterChecks.php` | Adapt | Update exact catalog cases, real-looking NIK denial, version and failed-OCR label; preserve adversarial checks. |
| R1 | `tests/Unit/IdentityAdapterTest.php` | Adapt | Update exact catalog cases, real-looking NIK denial, version and failed-OCR label; preserve adversarial checks. |
| R2 | `app/Services/Identity/IdentityAudit.php` | Reuse candidate | Keep strict timestamps, existing enums, sanitized errors and no-retry transaction boundary; regression required. |
| R2 | `app/Services/Identity/IdentityConsentService.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `app/Services/Identity/IdentityHandoff.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `app/Services/Identity/IdentityRules.php` | Reuse candidate | Keep strict timestamps, existing enums, sanitized errors and no-retry transaction boundary; regression required. |
| R2 | `app/Services/Identity/IdentityServiceException.php` | Reuse candidate | Keep strict timestamps, existing enums, sanitized errors and no-retry transaction boundary; regression required. |
| R2 | `app/Services/Identity/IdentityServices.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `app/Services/Identity/IdentityTransactions.php` | Reuse candidate | Keep strict timestamps, existing enums, sanitized errors and no-retry transaction boundary; regression required. |
| R2 | `app/Services/Identity/IdentityVerificationService.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `app/Services/Identity/PreVisitContextService.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `tests/Feature/IdentityVerificationServiceTest.php` | Adapt | Preserve authenticated existing-user and Kader modes; new enrollment context requires separate approved flow. |
| R2 | `tests/Unit/IdentityRulesTest.php` | Reuse candidate | Keep strict timestamps, existing enums, sanitized errors and no-retry transaction boundary; regression required. |
| R3 | `app/Http/Middleware/IdentityIpThrottle.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `app/Http/Middleware/IdentitySerializedStartSession.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `app/Providers/AppServiceProvider.php` | Reconcile | Add F2 StartSession binding and identity IP throttle without losing F1.4 rate limiter, trim/exceptions or role middleware. |
| R3 | `app/Services/Identity/IdentityPendingReconciler.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `app/Services/Identity/IdentityPersistedSession.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `app/Services/Identity/IdentityPreActivationLifecycle.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `app/Services/Identity/IdentityRateLimit.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `bootstrap/app.php` | Reconcile | Add F2 StartSession binding and identity IP throttle without losing F1.4 rate limiter, trim/exceptions or role middleware. |
| R3 | `tests/Feature/IdentityPreActivationTest.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R3 | `tests/Support/identity_session_worker.php` | Adapt | Keep serialized request and durable actor/session checks, preserve revocation, reconcile rotation and lock order. |
| R4 | `app/Http/Controllers/Api/V1/IdentityApiController.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R4 | `app/Http/Requests/IdentityApiInput.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R4 | `database/fixtures/foundation_route_security.json` | Reconcile | Start from main; union four new POST routes and replace one placeholder; retain all other gates. |
| R4 | `docs/API_CONTRACT.md` | Reconcile | Start from main; union four new POST routes and replace one placeholder; retain all other gates. |
| R4 | `routes/web.php` | Reconcile | Start from main; union four new POST routes and replace one placeholder; retain all other gates. |
| R4 | `tests/Feature/FoundationSecurityGateTest.php` | Reconcile | Start from main; union four new POST routes and replace one placeholder; retain all other gates. |
| R4 | `tests/Feature/IdentityHttpCandidateTest.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R4 | `tests/Support/IdentityApiInputCases.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R4 | `tests/Support/IdentityCandidateRoutes.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R4 | `tests/Unit/IdentityApiInputTest.php` | Adapt | Retain strict raw input and scoped five operations, validate guest/auth/CSRF/no-store and separate pending registration. |
| R5 | `app/Services/Identity/ExistingPatientProjection.php` | Reuse candidate | Keep Unicode masking and nullable fields. |
| R5 | `app/Services/Identity/ExistingPatientService.php` | Adapt | Use canonical reserved identity, exact linked owner, no profile disclosure before login; preserve atomic link/consume. |
| R5 | `tests/Feature/ExistingPatientServiceTest.php` | Adapt | Use canonical reserved identity, exact linked owner, no profile disclosure before login; preserve atomic link/consume. |
| R5 | `tests/Unit/ExistingPatientProjectionTest.php` | Reuse candidate | Keep Unicode masking and nullable fields. |
| R6 | `app/Services/Identity/NewPatientRegistrationService.php` | Adapt | Keep accountless Kader branch and uniqueness/rollback semantics; redesign self enrollment under approved contract before enabling. |
| R6 | `tests/Feature/NewPatientRegistrationServiceTest.php` | Adapt | Keep accountless Kader branch and uniqueness/rollback semantics; redesign self enrollment under approved contract before enabling. |
| R6 | `tests/Unit/NewPatientConflictTest.php` | Adapt | Keep accountless Kader branch and uniqueness/rollback semantics; redesign self enrollment under approved contract before enabling. |


Summary: 14 reuse candidates, 35 adaptation candidates, 6 shared reconciliations and 7 historical documents. All 62 paths accounted for.

## 7. Remaining governance and handover

This static review and plan can be accepted for documentation closure of F1.4. It does not close COMPAT-G01–G04 as implemented, authorize F2 recovery code changes, or close the six frontend integration backlog items. SEC-F2-01/02 are review-export mitigated; original source classification/renaming and final outgoing history scan must be completed before F2 publication. No production deployment, shared database writes, formal F0/F1 or clinical validation. Final Figma, physical kiosk, cross-browser, HTTPS/infrastructure and target runtime gates remain open.

Resume F2.2.3 only after actual R1–R7 recovery acceptance of F2.1.2–F2.2.2 and explicit owner approval of any new contract. Owner PRs follow master §49.7 technical review and CI with limited peer-review exception; frontend PRs still require independent approval. Preserve all permanent branches and backup. This plan is not a new authentication decision or authorization to deploy.
