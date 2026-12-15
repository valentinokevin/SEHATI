# F2.3 · Patient health context

The H1–H6 baseline, worktree state, authorization and execution figures below describe the original F2.3.1–F2.3.5 review. The evidence table incorporates the F2.3.6 qualifications. See the final section for the subsequent targeted run and integration scope.

**Local engineering evidence · 16 December 2026 · synthetic academic scope**

The owner accepted F2.3.0 and approved F23-D01 through D20 for local implementation, correction and verification. This is an uncommitted candidate for ChatGPT acceptance review. F2.3.6, publication, integration and deployment require separate authorization. Formal F0, F1 and F2, browser, clinical and production acceptance remain open.

## H1 · Accepted base and safeguards

Branch `feat/f2-3-patient-health-context` was created after clean worktree, ref and isolated database checks directly from `1b964ed8b04cf194d088438393c1c40fd9ef3876`. Parent, current HEAD, local main, origin/main and remote main all identify that commit. Its tree is `2a028a06397c548ff29e34a6381056d31f671158`. Guardian [PR #8](https://github.com/valentinokevin/SEHATI/pull/8) merged with an owner-authorized Peer Review exception and no independent approval. [Post-merge main CI 49609454846](https://github.com/valentinokevin/SEHATI/actions/runs/49609454846) passed 389 PHP tests with 17,717 assertions, 28 JavaScript tests and Vite. The main inventory was 90 application routes including 32 authenticated human JSON (10 GET, 22 POST), six restricted guest POST and two technical POST. These figures describe the parent.

| Preserved reference | Before and after |
|---|---|
| `feat/f2-guardian-verification` | `a0946055d7708c2919b5622c76d51fe85c3fcec1` |
| `fix/f2-auth-recovery` | `29858614dcd37f6c724f880c31325ad932747556` |
| Original `../SEHATI` on `backup/f2-2-2-before-nik-auth` | `1c58078f8f96eb185b3edd337a6b829f168b7a80` |
| Remote `feature/backend` | `24cd497260f790b8064f4f19770a81ecb4cc34d8` |
| Remote `feature/frontend-warga` | `39fd87214bd5fc91483d8865463d129edf83dcf8` |
| Remote `feature/frontend-dokter-kader` | `22d4a8aa232b92272a655838ef531f6b9b872efc`, eight commits ahead of the preserved tracking ref `d0b1dd013f5356a755e64d816dbef33e5ea2e60f` |

The unchanged `database/seeders/SeedSafety.php` and isolated inventory guard ran before and after PHP execution. Configured and observed target was PostgreSQL 16 on `127.0.0.1:5432`, database `sehati_test`, user `postgres`, schema `public`. APP_ENV testing, debug off, empty DB_URL, SSL mode disable, no cached configuration. Each required checkpoint had zero application rows, zero other clients, 32 application tables plus `migrations` and eight migration records. The test harness checks the empty database in array mode before creating owned fixtures, then switches to encrypted database sessions and real CSRF. Teardown restores fixture mode, purges peer connections and removes only owned rows and counters. No schema change, reset, standalone reseed, client termination or shared database access.

Exact public application inventory follows.

```text
appointments assistance_requests audit_logs cache cache_locks consents consultation_records
devices doctor_availability_slots doctor_profiles doctor_reviews ews_assessments ews_findings
identity_verifications kader_assignments kiosk_service_days kiosk_sessions kiosks measurements
password_reset_tokens patient_guardians patient_health_profiles patient_profiles personal_access_tokens
prescription_items prescriptions referrals sessions synchronization_records users visit_symptoms visits
```

The recorded migration names match these unchanged source stems under `database/migrations/`.

```text
2026_12_10_000001_create_users_and_infrastructure
2026_12_10_000002_create_core_domain
2026_12_11_000101_supporting_entities
2026_12_11_000102_enhance_existing_schema
2026_12_11_000103_reservation_session_identity
2026_12_11_000104_screening_ews_assistance
2026_12_11_000105_clinical_services
2026_12_11_000106_synchronization_audit
```

## H2–H4 · Decision register

The master remains authoritative, especially BR-PATIENT-001–028 and BR-SCREEN-002–008 (`SEHATI_MASTER.md` lines 2647–2674 and 2693–2699), W05–07 and W28–31 (1695–1697 and 1717–1720), and the data model in `docs/DATA_DICTIONARY.md` (315, 360, 510, 558, 607, 648, 833, 1303). PASS applies to the bounded decision. DEFERRED identifies future functionality and its dependency. The owner approved all rows. No new consent authority or master change was introduced.

Source abbreviations use PHP filenames in the changed-path inventory below. S = HealthProfileService, A = HealthProfileAccess, I = HealthProfileInput, J = StrictHealthJson, Y = SymptomInput, P = PatientIpThrottle, Ctl = HealthProfileApiController, R = routes/web.php. Evidence numbers reference the PH-T register below.

| Decision | Actual implementation and source lines | Evidence | Disposition |
|---|---|---|---|
| F23-D01 | Preserved schema and eight migrations. SeedSafety.php and H1 inventory above | Guards and full suite | PASS |
| F23-D02 | Exact input keys, snapshot-only persistence and no official identity edits. I 10–43, S 70–116 | 05, 10, 14 | PASS |
| F23-D03 | Parent lock precedes latest read and immutable insert. A 124–160, S 70–116 | 03–04, 49–51, 58 | PASS |
| F23-D04 | Integer sentinel zero, stale first, explicit no-op, one transaction attempt. I 16–23, S 21–39, 70–116 | 15, 50, 67–68 | PASS |
| F23-D05 | Omission carries forward, null clears, independent boolean and list semantics. I 16–43, S 78–97 | 01–04, 12 | PASS |
| F23-D06 | Exact reported text, bounded lists, catalog preserved. J 59–65, I 10–43, ScenarioFixtureSeeder.php 62–68 | 08–09, 13 | PASS |
| F23-D07 | Option B internal Warga self only, locked SCREENING graph. A 26–67, 124–160, S 70–116. F3.1 must establish live provenance | 43–45, 49–51, 53 | PASS |
| F23-D08 | Durable web session, password history with final recheck, W31 protected. A 26–49, S 21–68, R 43–45, RequireHistoryReauthentication.php 14–24 | 16–17, 29–33, 56–57, 60, 65–66 | PASS |
| F23-D09 | Read-only verified child, locked evidence plus ResourceScope.php 23–45. A 69–122 | 20–22, 52 read race | PASS |
| F23-D10 | Both routes exclude Kader and append requires direct self. R 71–75, A 26–56, 124–160. Assisted capture needs attestation | 23–24, 40, 45 | PASS |
| F23-D11 | Independent nullable self reports, no maternal inference. I 10–43, S 50–116 | 01, 12 | PASS |
| F23-D12 | Restricted oxygen fields and notes carried forward privately. I 10–43, S 50–97 | 11, 14 | PASS |
| F23-D13 | F2-SYMPTOMS-v1 structural validation. Y 10–58, Ctl 22–34 | 36–40, 47 | PASS |
| F23-D14 | Ephemeral validation, bounded response and operational counters. Ctl 22–68, P 13–51, S 41–48 | 35, 41–42 | PASS |
| F23-D15 | Volatile W06/W07 interaction specified below. SCREEN_MAP.json 57–66 remains a future mapping. Requires FE-A | No browser implementation | DEFERRED |
| F23-D16 | Existing authorized placeholders remain. R 71 onward. Real reservation, consent, Visit and symptom lifecycle require F3.1 | 46 | DEFERRED |
| F23-D17 | Separate limits and no assistance dependency added. P 13–51, Ctl 36–68. Actual availability requires F4 | 46, 48 | DEFERRED |
| F23-D18 | Explicit locators only. A 124–160. F3.1 needs a reservation and withdrawal transition | 45 and handoff below | DEFERRED |
| F23-D19 | Raw size, nesting, strict text, IP and actor limits, safe errors. J 13–65, I 16–43, Y 28–58, P 13–51, Ctl 36–68 | 06–09, 33–35, 59 | PASS |
| F23-D20 | Two Warga routes only, W31 middleware change. R 45, 71–75, FoundationSecurityGateTest.php 78–192 | Route matrix and 16–28, 46 | PASS |

### HTTP activation and data semantics

The [API contract](API_CONTRACT.md) lists every accepted text, choice and code. The [route fixture](../database/fixtures/foundation_route_security.json) is the exact 92-route inventory. It includes 34 authenticated human JSON (11 GET and 23 POST), six restricted guest POST and two technical POST. The security test resolves methods, names, middleware and roles, allowing only the existing framework exceptions. The only pre-existing route row changed is `warga.profile.edit` (history required). The two additions follow.

| Method and path | Name | Required boundary | Exact HTTP 200 data |
|---|---|---|---|
| GET `/api/v1/patients/{patient}/health-profile` | `api.v1.patients.health-profile.show` | Web, auth, WARGA, history.reauth, UUID, direct self or verified guardian, no body or query | `patient_id`, `health_profile` (latest or null), `allowed_actions: ["VIEW_HEALTH_PROFILE"]`, `simulated: true` |
| POST `/api/v1/screening/symptoms/validate` | `api.v1.screening.symptoms.validate` | Web, auth, WARGA, CSRF, raw JSON, no query. No patient selection or history proof | `{"valid":true,"persisted":false,"simulated":true}` |

Both use a single `data` envelope. The profile projection is limited to version, four history lists, two maternal flags and UTC recorded_at. The service never returns the recorder, account, grant, consent, session, identity, audit, oxygen fields or notes. Missing and inaccessible well-formed IDs both give 403. Malformed UUIDs give 404. A missing or expired history proof gives 403 with `REAUTH_REQUIRED` even without Accept, including expiry during projection. HTML history routes and W31 redirect to password confirmation. W31 remains a placeholder.

The shared parser reads at most 16,384 original bytes, accepts application/json with optional UTF-8 charset and uses JSON depth argument 4 for at most **three nested containers** including the root (root, changes, array). Maps remain objects even when empty. After syntax and UTF-8 checks, the scanner tracks each object's decoded member names and rejects duplicate names including escape variants. Application validation never consumes normalized Laravel input. This cap applies before the custom decoder and normalization middleware. It does not certify upstream request buffering or replace ingress limits.

Internal commands require exactly a nonnegative integer `expected_version` and nonempty object `changes`. Omitted fields carry forward or start unknown. Explicit null means unknown or clear. False and true are reported answers. An empty array reports none. For conditions, routine_medications, allergies and special_conditions, preserve array order and compare decoded strings byte-for-byte, case and whitespace sensitive, without Unicode normalization. Reject duplicates within a list, more than 20 entries, more than 120 Unicode code points per entry, blank strings, control or format characters and non-strings. The two maternal flags are independently nullable. Neither sex nor age generates a value. Notes and oxygen bounds carry forward without client access.

The POST validates optional nullable chief complaint, onset, duration, severity, condition change, symptoms and danger signs. No history or patient lookup occurs. An empty root is invalid. Empty maps, missing codes, explicit nulls and aggregate negatives generate no extra answers. No flash, draft, ordinary application log, domain audit, clinical record or echo of complaint contents is intended. The tests inspect the response, application log events, decrypted session payloads, cache and affected tables. Upstream logs and real browsers are outside that proof. Clients must never put complaints in URLs.

Both endpoints enforce private/no-store and no-cache headers. The early middleware uses REMOTE_ADDR, canonicalizes mapped IPv4, and disregards supplied forwarding headers. One shared IP charge covers unauthorized and authorized traffic on these paths including GET's HEAD alias. Limits are 60 per peer and 10 per actor per operation over 60 seconds, via separate `f23:ip`, `f23:read` and `f23:validate` scopes of IdentityRateLimit. The fixture's throttle flag tracks Laravel route throttle middleware. PostgreSQL counters here run in the global middleware and controllers. Rejection is bounded with 429 and Retry-After or 503 for unavailable counters. No use of assistance budgets.

### Authority, ordering and failure boundaries

1. The existing serialized StartSession holds a separate PostgreSQL transaction advisory lock for a browser session through session write-back. Check the serialized attribute, actual lock ownership, encrypted database session row under update lock, actor, role and idle window. Password history is bound to that session and actor. Confirming history rotates the session. Recheck session and proof at the end of sensitive work.
2. Self read locks the user and owned patient. Guardian read uses ResourceScope only as an initial filter, then locates the approved C01 graph and matches Guardian revocation order (GuardianVerificationService.php 218–239). Lock kiosk, context, sorted users, patient, consent, verification and grant. Check the actual mother, accountless child, verifying Kader, accepted GUARDIAN policy, completed session, chronology, consumed proof, associated audit evidence and active grant, then recheck ResourceScope. The proof had to be valid when consumed. No new post-grant expiry was introduced.
3. Only the internal self command accepts explicit patient, session and consent locators. It derives the actor from web auth. It requires an active kiosk, same service date, opening during admission hours, open linked SCREENING context, active opening Kader assignment, enabled day, matching IN_PROGRESS Visit, unique SCREENING decision in this session, matching SELF consenter and Kader recorder, accepted unrevoked consent and ordered opening, decision, Visit start and current time. Lock kiosk and session, users in ID order, patient, assignment, service day, Visit and consent. The only recognized policy is `synthetic-fixture-v1` from ScenarioFixtureSeeder.php 62–68. Historical fixtures have closed handover sessions and confer no live authority. Tests build separate committed factory graphs. The policy restriction is a conservative synthetic implementation choice pending F3.1.
4. The patient row uses FOR NO KEY UPDATE to serialize competing writers while allowing foreign-key key-share checks. Read the latest version only after the lock. Zero permits first creation at 1, including an explicit unknown answer. Compare version before equality. Return `changed=false` with the current version for an unchanged snapshot, otherwise append one immutable version with server recorder and time. Never rewrite earlier versions. Recheck proof, persisted session and service date before success.
5. One business transaction, no outer transaction, one attempt, three-second local lock timeout. Conflicts including unique violation, lock timeout, serialization and deadlock map to 409. Infrastructure failure fails closed. The same transaction inserts HUMAN `HEALTH_PROFILE_CREATED` or `HEALTH_PROFILE_REVISED` with actor, profile row ID, opaque kiosk context correlation and metadata limited to version and SELF capacity. No health values or raw credentials. No mutation audit for no-op or validation. A response failure after commit can leave one legitimate winner. Re-read before retrying.
6. A reader or writer that acquires the authoritative locks first may finish before revocation. A committed revocation, role loss or assignment loss before locked authorization must deny. Competing same-session logout or rotation loses immediately with 409 while the request holds its advisory lock. Once either succeeds, replay of the old cookie must fail. The tests establish the listed orderings, without claiming exhaustive scheduling, failover or pooler coverage.

## H5 · PH-T01–PH-T68 evidence

Each evidence reference gives a test file and the line starting its method. U = [HealthInputTest](../tests/Unit/HealthInputTest.php), H = [HealthProfileHttpTest](../tests/Feature/HealthProfileHttpTest.php), V = [HealthProfileVersionTest](../tests/Feature/HealthProfileVersionTest.php), C = [HealthProfileConcurrencyTest](../tests/Feature/HealthProfileConcurrencyTest.php), F = [FoundationSecurityGateTest](../tests/Feature/FoundationSecurityGateTest.php), Sdr = [FactorySeederTest](../tests/Feature/FactorySeederTest.php). C uses separate HTTP kernels and committed data. V uses real database transactions and, for collision and timeout, a separate connection. No outer PHPUnit rollback supplies concurrency evidence.

| ID | Result | Executed evidence or dependency |
|---|---|---|
| PH-T01 | PASS | U43, V32 distinguish null and false |
| PH-T02 | PASS | U43, V32 distinguish null and empty lists |
| PH-T03 | PASS | V32, V73 carry forward omitted and protected values |
| PH-T04 | PASS | V32 explicit clear leaves version 1 unchanged |
| PH-T05 | PASS | U43 rejects identity, linkage and authority fields |
| PH-T06 | PASS | U27 duplicate members at root and both nested levels |
| PH-T07 | PASS | U27, H117 escaped-equivalent names |
| PH-T08 | PASS | U27, H15, H75, H117 malformed, UTF-8, media, byte, body and query boundaries |
| PH-T09 | PASS | U43, U72 object/list distinction, 20/21 entries, Unicode length, invalid types and codes |
| PH-T10 | PASS | U43, U72 spoofed actor, recorder and timestamps |
| PH-T11 | PASS | U43, V73 oxygen and notes denied, preserved and excluded |
| PH-T12 | PASS | U43, V32 missing maternal flag remains unknown |
| PH-T13 | PASS | Sdr64, Sdr83 catalog, missing data and exact seeding regression. Fixture sources unchanged, H15 projects P01 reported history |
| PH-T14 | PASS | H15, H48, V73 exact null/latest projection and exclusions |
| PH-T15 | PASS | V32 stale identical request conflicts before no-op, stable version and audit count |
| PH-T16 | PASS | H15 real NIK login, confirmation, self read without and with history |
| PH-T17 | PASS | H92, F134 guests with and without Accept |
| PH-T18 | PASS | H15 cross-patient denial |
| PH-T19 | PASS | H15 identical absent and forbidden JSON, malformed 404 |
| PH-T20 | PASS | H48 real Guardian flow then empty and populated child retrieval |
| PH-T21 | PASS | H48 consent-only denial and actual revocation, C143 concurrent revocation |
| PH-T22 | PASS | H48 wrong consenter and mismatched proof actor denied. No independent TTL for a completed grant |
| PH-T23 | PASS | H92 assigned and unassigned Kader denied on both routes |
| PH-T24 | BOUNDED | C100 covers assignment loss before authorization of consent-bound internal Warga self mutation. F262 is historical assignment regression. Kader-assisted mutation remains deferred under PH-T54 |
| PH-T25 | PASS | H92 Dokter denied on both endpoints |
| PH-T26 | PASS | H92 actual device bearer cannot substitute for human auth, F228 separation |
| PH-T27 | PASS | H92 redeemed restricted enrollment guest denied |
| PH-T28 | PASS | H117 and F176 cover missing CSRF, H117 covers valid CSRF. F2.3.6 H203 verifies a deliberately wrong token on a valid authenticated complaint, private JSON 419 without Accept, no retention or mutation |
| PH-T29 | PASS | H15 299/300 seconds, H75 proof expiry during read |
| PH-T30 | PASS | H157 899/900 idle seconds |
| PH-T31 | PASS | H15, H157, C127 rotation, logout and stale cookie denial |
| PH-T32 | PASS | H157, C117, V166 deleted session and actual advisory lock loss |
| PH-T33 | PASS | PatientScenario.php 273 and H15–H173 private success and errors |
| PH-T34 | PASS | H173 separate actor exhaustion, shared IP including guest, forwarding headers, recovery and contention |
| PH-T35 | PASS | H117 marker absent in observed errors, flash, logs and stores, V32 exact audit metadata |
| PH-T36 | PASS | H117 full and partial payloads |
| PH-T37 | PASS | U72 null, missing keys and empty maps |
| PH-T38 | PASS | U72 explicit aggregate false without generated negatives |
| PH-T39 | PASS | U72 calendar, zone, future onset, unsupported codes and choices |
| PH-T40 | PASS | U72, H117 Kader observations and authority fields denied |
| PH-T41 | PASS | H117 no Visit, symptom, consent, profile, assistance or EWS writes |
| PH-T42 | PASS | H117 decrypted session, cache and audit privacy |
| PH-T43 | PASS | V89 IDENTITY cannot authorize append |
| PH-T44 | PASS | V89 GUARDIAN substitution denied, H48 actual child write denied |
| PH-T45 | PASS | V89 missing, declined, revoked, wrong patient, actor, policy, timing, session, day and Visit rejected |
| PH-T46 | PASS | V32 authorized patient, Visit, symptoms and assistance placeholders return 501, version path absent. F78 exact inventory |
| PH-T47 | PASS | H117 exact structural response without interpretation |
| PH-T48 | DEFERRED | F4 independent live assistance. V32 verifies the placeholder only. No dependency added |
| PH-T49 | PASS | C70 competing first creations, one 200, one 409, one version and audit |
| PH-T50 | PASS | C70 competing expected version 1, one revision wins |
| PH-T51 | PASS | C84 separate kiosks, issuers and patients both commit while one parent is locked |
| PH-T52 | DEFERRED | Guardian child mutation lacks authority. C143 separately passes actual revocation after locator lookup, pending and later child reads both denied |
| PH-T53 | PASS | C100 committed SCREENING withdrawal before locked check denies append. Test writer changes consent directly, no live withdrawal API |
| PH-T54 | DEFERRED | Kader-assisted mutation needs subject attestation. C100 covers self command assignment loss only |
| PH-T55 | PASS | C100 committed Warga role change during processing denies mutation |
| PH-T56 | PASS | C117 peer deletes row before persisted lock, 503, no resurrection or append |
| PH-T57 | PASS | C127 overlapping logout receives 409, later logout invalidates the session |
| PH-T58 | PASS | V192 independent insert bypasses parent protocol to exercise real unique index. 409 preserves peer row without loser audit |
| PH-T59 | PASS | V192 held parent row, bounded 409 within eight-second assertion, no write |
| PH-T60 | PASS | C127 simultaneous history rotation conflicts, subsequent rotation denies old session |
| PH-T61 | PASS | V124 listener exception after parent lock, zero snapshots and audits |
| PH-T62 | PASS | V124 exception after snapshot insert rolls back both |
| PH-T63 | BOUNDED | V124 injected an exception through beforeExecuting at the database execution boundary for audit insertion. Snapshot rollback passed. A real infrastructure outage remains untested |
| PH-T64 | PASS | V124 exception after audit insert rolls back both |
| PH-T65 | PASS | V124 transactional session deletion before final validation, 401 and rollback |
| PH-T66 | BOUNDED | V166 exercised actual advisory-lock loss by rolling back the lock transaction, with 503 and no write-back. Network disconnection, database failover and backend termination were not induced |
| PH-T67 | PASS | V183 test adapter fails after commit before response. 500, one durable pair, explicit stale replay 409 |
| PH-T68 | PASS | C70 stale loser cannot overwrite either winner or add an audit |

## Documentation reconciliation and remaining work

The following entries preserve dated statements in place. The current source and owner-approved activation boundaries govern this candidate.

| ID | Historical reference | Current reading and outstanding action |
|---|---|---|
| DOC-01 | SEHATI_MASTER.md §38.3, 2193–2205 | “Not Started” is the roadmap snapshot. This dated record provides bounded progress. Owner roadmap review remains open |
| DOC-02 | SEHATI_MASTER.md §50.5–§50.6, 3589–3633 | Recovery planning predates recovery PR #7 and Guardian PR #8. Preserve the backup and separate outstanding gates |
| DOC-03 | F1_4_6_SECURITY.md 195 | Historical placeholder inventory of 21. Use the current exact route fixture for executable scope |
| DOC-04 | F2_RECOVERY_ADAPTATION_PLAN.md 65 | The 75-route count is an intermediate checkpoint |
| DOC-05 | F2_RECOVERY_COMPLETION_REPORT.md 3, 57, 68–78 | R7's 83 routes and pending steps describe that recovery candidate. PR #7 preceded Guardian integration |
| DOC-06 | API_CONTRACT.md 152 and G4-B status | The appended F2.3 section supersedes the historical remote-pending status and preserves the local count |
| DOC-07 | F2_2_3_GUARDIAN_VERIFICATION.md 5, 53–59 | G4-B's 17,714 assertions are local. Main CI recorded 17,717. Coverage limitations still apply |
| DOC-08 | AUTHENTICATION_CONTRACT.md 162–165, 183–194 | Read historical F2 deferrals alongside recovery, Guardian and these two current APIs. No new login eligibility |
| DOC-09 | F2_RECOVERY_COMPLETION_REPORT.md 37–53 | Original IC-D01–12, EN-D01–12 and RC-D01–06 wording and mappings remain missing. Retrieve authoritative originals or obtain an explicitly adopted replacement. No reconstruction here |

### F2.2 recovery and F3.1 handoff

- Existing adult resolution and confirmation and A01 registration are internal. Their public activation, explicit accountless subject attestation, linked consent checks for downstream access, controlled withdrawal and handover require separate decisions. The generic patient action remains 501. Preserve canonical account ownership, separate child identity, restricted pre-login enrollment, issuer provenance, real actor attribution and no automatic account adoption.
- ExistingPatientService.php 68–73 and NewPatientRegistrationService.php 64–69 link an identity reservation and consume evidence while leaving the session open. RestrictedEnrollment.php 176, 206, 265–273 uses enrollment-specific audit provenance, invalidates the guest and requires fresh login. This leaves a distinct linked reservation. GuardianVerificationService.php 182–189 closes its context on grant. No path may infer a screening reservation by choosing the newest open session.
- IdentityPreActivationLifecycle.php 31–54, 89–99 recognizes a narrow identity graph with CONTEXT_RESERVED, CONSENT_DECIDED and PATIENT_CONFIRMED or PATIENT_REGISTERED. Enrollment provenance and later clinical or assistance records require separate handling. Define withdrawal, cancellation, release, expiry, handover, concurrent use and post-enrollment recovery explicitly before reusing or replacing a reservation. Do not cascade deletion or reuse a Guardian grant as screening consent.
- Reconcile service-day policy before activation. Enrollment can recheck screening hours through completion. Guardian admission checks the opening window with different later completion rules. Resolve a workflow crossing noon, kiosk availability and responsibility for stale linked reservations.
- F3.1 needs a server-bound patient and kiosk selection, continuation or fresh reservation rules, live SCREENING policy and evidence, actor and subject attestation, atomic Visit creation and status lifecycle, immutable snapshot selection, permanent symptom revisions and screening plan. Define how initial profile creation and Visit linkage are ordered. No production path currently calls append. Guardian and assisted Kader writes require separate authorization. Kader observations and durable clinical data wait for screening. F4 must keep immediate assistance independent of consent, password history, complaints, scoring and measurements. Later longitudinal history remains outside this read.
- Review recovery and Guardian in independent supervised browsers with synthetic Kader, guest and Warga sessions, including eligibility, pairing, consent, verification, grant, withdrawal, completion, fresh login, logout, stale cookies, navigation and back/forward cache. API client exercises cannot certify browser forms. The Guardian GV-T01–40 mapping is incomplete. Distinct-kiosk concurrent grant completion, Guardian workflow logout and history rotation, exhaustive per-endpoint rates and corrupted receipt cleanup remain unverified. The child read race here does not close them.
- F1_4_7_INTEGRATION.md 141–150 still records doctor redirects, Kader PIN preview, navigation, kiosk activation, manual measurement and final Warga integration. Synthetic timing limits, Figma, cross-browser, physical kiosk, proxy/HTTPS, infrastructure logging, pooled PostgreSQL, production security, clinical validation and formal gates remain open.

### FE-A contract

W05 and future patient selection must supply a server-authorized opaque UUID for the chosen self or child, bound to the active actor and context with authority rechecked on every request. The platform still needs a minimal selection contract for first entry, context switch and restoration. Never infer identity from a displayed name, NIK, stale selection, unrestricted listing or open reservation. A null health version means no snapshot.

Implement W06 and W07 as steps in one volatile in-memory interaction. Separate Blade page navigation discards ordinary JavaScript memory. Keep input out of URLs, local/session storage, server drafts, analytics and flashes. Clear it on decline, cancellation, expiry, logout, actor change, patient-context change, guardian revocation, session rotation, kiosk handover, navigation away and stale page or back/forward cache restoration. Re-establish sensitive context after confirmation and rotation. Structural validation provides no medical clearance. W31 is still a protected shell without editable data or a save route. Frontend forms, memory clearing and live assistance have not been implemented or browser-tested here.

## Exact changed-path inventory

All modifications are unstaged. Additions remain untracked. Controller and service responsibilities were consolidated to avoid duplicate authorization and response logic. The harness and worker are CLI testing support only.

| State | Path | Reason |
|---|---|---|
| M | `app/Http/Middleware/RequireHistoryReauthentication.php` | API history response without Accept |
| M | `bootstrap/app.php` | Register early scoped IP and raw input guard |
| M | `database/fixtures/foundation_route_security.json` | Two endpoint rows and W31 proof |
| M | `docs/API_CONTRACT.md` | Append contracts and dated integration context |
| M | `routes/web.php` | Two routes and W31 boundary |
| M | `tests/Feature/FoundationSecurityGateTest.php` | Exact inventory, role, authentication and CSRF assertions |
| New | `app/Http/Controllers/Api/V1/HealthProfileApiController.php` | Both handlers, actor budgets and safe errors |
| New | `app/Http/Middleware/PatientIpThrottle.php` | Shared early counter, request cap, no query or GET body |
| New | `app/Http/Requests/HealthProfileInput.php` | Internal command allowlist |
| New | `app/Http/Requests/StrictHealthJson.php` | Bounded duplicate-aware original JSON parser |
| New | `app/Http/Requests/SymptomInput.php` | Stateless structural vocabulary |
| New | `app/Services/Patient/HealthProfileAccess.php` | Locked session, actor, consent and graph checks |
| New | `app/Services/Patient/HealthProfileService.php` | Minimal read, internal atomic snapshot and audit |
| New | `app/Services/Patient/PatientServiceException.php` | Safe status and proof-expiry signaling |
| New | `docs/F2_3_PATIENT_HEALTH_CONTEXT.md` | Decision, evidence and handoff record |
| New | `tests/Feature/HealthProfileConcurrencyTest.php` | Independent interleavings |
| New | `tests/Feature/HealthProfileHttpTest.php` | Real session, CSRF, role, privacy and rate coverage |
| New | `tests/Feature/HealthProfileVersionTest.php` | Versioning, authorization, rollback and collision evidence |
| New | `tests/Support/PatientScenario.php` | Guarded fixtures, test-only command adapter, browser sessions and scoped cleanup |
| New | `tests/Support/patient_worker.php` | Separate CLI HTTP kernel with bounded synchronization |
| New | `tests/Unit/HealthInputTest.php` | Raw parser, fields and symptom vocabulary |

## H6 · Execution results and disposition

**PASS for local acceptance review.** No implementation deviation from the bounded decisions was required. The frontend, reservation transition and live assistance deferrals in the decision table are intentional. The original local report counted 65 passes and three deferrals (48, 52 and 54). The qualified disposition below supersedes that classification. No test case was skipped in PHPUnit.

| Verification | Actual result | Runtime |
|---|---|---|
| Targeted PHPUnit including route security after corrections | 36 tests, 4,999 assertions, PASS | 41.874 s |
| HealthInputTest | 3 tests, 302 assertions, PASS | 0.073 s |
| HealthProfileHttpTest | 7 tests, 802 assertions, PASS | 10.641 s |
| HealthProfileVersionTest | 7 tests, 356 assertions, PASS | 12.798 s |
| HealthProfileConcurrencyTest | 6 tests, 278 assertions, PASS | 12.078 s |
| FoundationSecurityGateTest | 13 tests, 3,261 assertions, PASS | 5.806 s |
| Full PHPUnit 12.5.48 | 412 tests, 19,569 assertions, 0 failures, 0 errors, 0 skipped | 283.938 s |
| Node test runner, tests/js | 28 passed, 0 failed, 0 cancelled, 0 skipped, 0 todo | 125.072791 ms |
| Vite 8.4.2 production build | PASS, six modules, manifest and two assets in temporary output | 144 ms |

Class totals and timings come from the final full run's JUnit records. The four new classes total 23 tests and 1,738 assertions. The 389 existing tests were retained, with updated route coverage in the foundation suite. The aggregate assertion change also reflects that suite. W31 and historical history redirects, protected HTML rendering and JSON errors were exercised through the HTTP kernel. No frontend source or Blade file was edited.

Earlier targeted results exposed a 500 on an array-session request inside the foundation test transaction and a P02 synthetic catalog name collision. The service now rejects missing serialized session authority before transaction entry. The fixture now matches the accepted P02 account. Corrected targeted and full runs passed. The first build wrapper supplied an unsupported public-copy option. The standard npm build with only a disposable output directory passed. An auxiliary migration-name check initially lacked the executable search path. Rerunning via the guarded environment runner confirmed the eight names. No guard reported schema, identity, client or residual-row drift.

Static checks cover syntax for all 18 changed PHP files, route fixture JSON, preserved route rows except the approved W31 change, exact runtime inventory, Git whitespace and all untracked-file whitespace. The six modifications and 15 new files above exhaust the candidate. No staging, commit, push, integration, ruleset action or deployment. The protected refs, migration sources, dependency manifests and locks, master, historical records, frontend, seeders, identity, enrollment and Guardian implementations remain unchanged. The accompanying execution report supplies final SHA-256 values including this record.

Only ChatGPT acceptance review is recommended. No live screening workflow, public mutation, automatic reservation adoption, browser behavior, clinical interpretation, provider operation or formal phase closure is claimed.

## F2.3.6 · Source review follow-up

The owner accepted the original candidate and authorized bounded integration. Only this record and `tests/Feature/HealthProfileHttpTest.php` changed from the independently reviewed source. All application code retains the reviewed bytes.

The targeted HealthProfileHttpTest run passed **8 tests and 833 assertions in 11.880 seconds**, with zero failures, errors or skips. At line 203, `test_wrong_csrf_rejects_valid_complaint_without_retaining_it` passed 31 assertions. It used a real authenticated Warga session, encrypted PostgreSQL session storage and active CSRF middleware. A one-character token change produced private, no-store JSON 419 without an Accept header. The response, log events, session and cache checks found no complaint marker. Visits, symptoms, profiles, consents and audits stayed empty. The existing missing-token and valid-token method at line 117 also passed (100 assertions).

The current PH-T disposition is **62 PASS, three BOUNDED (24, 63, 66) and three DEFERRED (48, 52, 54)**. The bounded tests passed within their stated limits. Live assistance requires F4. Guardian child writes require separate authority and Kader-assisted writes require subject attestation. A concurrent Guardian read denial is independent evidence for the read operation only.

The earlier 412-test regression describes the original source. This local follow-up ran the HTTP class only. Full revised-candidate evidence must come from the feature, PR and post-merge main workflows. Formal F0/F1/F2, browser, clinical and production gates remain open.
