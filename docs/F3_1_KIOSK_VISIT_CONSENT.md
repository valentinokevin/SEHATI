# F3.1 · Kiosk, Visit and screening consent

**Ready for source review with qualifications.** Local synthetic backend only. The owner authorized F3.1.1 through F3.1.6. No deployment, remote publication, checkpoint, F3.1.7 integration or F3.2 work forms part of this candidate.

## Gate A and baseline

`valentinokevin/SEHATI` in `~/Documents/SEHATI-auth-refinement` started clean at the accepted F2.3 checkpoint `1bcda3dded30f30eef25cf61c15a7bc49b987733`. Local main, origin/main and remote main matched `e6a11730b264f1cb9b2d2bd0e79af0c8369204bb`. Both checkpoints have tree `8bc582812f89bb8586277eefcf32bf49c08c43c0`. Prior CI 49627204097 is historical evidence only. After preflight, local `feat/f3-1-kiosk-visit-consent` was created directly at main with no tracking branch. All candidate changes remain unstaged.

Initial inventory captured 403 tracked working files and 331 backup files, 19 local references including two tool-owned capture references, and 18 advertised remote references including pull refs. Local branches, remote tracking and the separate backup are checked independently of tool capture metadata. No fetch or synchronization was needed. The eight-commit Dokter-Kader tracking difference was preserved.

### Reference exception on resumption

The remote Warga branch changed independently during the interruption. Gate A advertised `39fd87214bd5fc91483d8865463d129edf83dcf8`. Resumption advertised `fe1bf117aa541e5c5b56f30c34738086ca8e62ed` (GitHub compare 46 ahead and zero behind) with new PR #10 head and merge refs. Local origin/feature/frontend-warga remains at the original tip. The remote baseline therefore cannot be certified unchanged. No action was taken on that branch or PR. The candidate is still based solely on accepted main. Tool-managed Codex capture refs also rolled over.

| Other preserved reference | SHA |
|---|---|
| Local, tracking and remote main | e6a11730b264f1cb9b2d2bd0e79af0c8369204bb |
| F2.3 checkpoint | 1bcda3dded30f30eef25cf61c15a7bc49b987733 |
| Guardian | a0946055d7708c2919b5622c76d51fe85c3fcec1 |
| Recovery | 29858614dcd37f6c724f880c31325ad932747556 |
| Backup worktree | 1c58078f8f96eb185b3edd337a6b829f168b7a80 |
| Remote backend | 24cd497260f790b8064f4f19770a81ecb4cc34d8 |
| Local backend | 13d9f4ee25ddcad75ccbd62f98858646c3b964b0 |
| Remote Dokter-Kader | 22d4a8aa232b92272a655838ef531f6b9b872efc |
| Tracking Dokter-Kader | d0b1dd013f5356a755e64d816dbef33e5ea2e60f |

The governing sources are SEHATI_MASTER §§14, 15, 20 and 41.1, the authentication and API contracts, database design, schema baseline, data dictionary, state machine, F2 recovery adaptation and completion records, Guardian verification and F2.3 health context. The decision map applies the F3.1.0 assessment and the owner’s consolidated execution instructions. The individual checks below describe the evidence against the accepted ranges in implementation terms. They are not a verbatim transcript of a separate test specification.

The baseline router had 92 application routes including 11 authenticated human GETs and 23 POSTs. The final inventory has 105, including 47 authenticated human JSON routes (13 GET and 34 POST), six restricted guest POSTs, two technical POSTs and the existing public health GET. Framework-managed routes are excluded as in FoundationSecurityGateTest. Five Kader and ten Warga actions are scoped by the controller and locked services. Two Warga actions replace the former Warga/Kader Visit placeholders and their broad resource checks. The remaining 13 are additions. The other 90 security fixture records were unchanged. No other 501 action was activated. See [API contract](API_CONTRACT.md) and the exact security fixture.

## Implementation and qualifications

### F3.1.1 · Q31-01

The kiosk row serializes occupancy decisions. The unique partial index `uq_kiosk_sessions_01` remains the backstop for both usage kinds. K01 exposes status, connectivity, device observations and authorization, calendar flags, hours and occupancy separately. Only an assigned Kader can activate a free inactive kiosk during a weekday service date with either service enabled and no closure, from 08:00 inclusive to 16:00 exclusive in Jakarta. New screening admission, transfer, acceptance and start require the morning screening calendar before noon. A missing day or closure fails closed. Server timestamps use UTC. The 20-minute target and five-minute buffer grant no termination authority. Routine symptoms can continue on an existing live Visit after noon. Recovery and closing do not require admission hours.

### F3.1.2 · Q31-02 through Q31-04

W05 uses durable Warga self resolution and explicit patient confirmation. The patient locator is an equality check against the canonical locked profile. Accountless A01 stays internal and Guardian grants remain read-only for health context. Never choose the latest open session. The source proof must match the actual account, profile, kiosk, actor, consent, successful consumed verification and reserved/confirmed audit. The original Kader must remain assigned for new authority. Transfer checks the original verification deadline again, closes the identity reservation as HANDOVER and opens a new UUID at the same timestamp. The Warga actually initiating this transfer is the closing and opening actor. The source preserves the Kader issuer. SCREENING_TRANSFERRED stores source as resource and destination as correlation. The issuer supervises code issuance. Assigned operational handover is a separate Kader action.

- Q31-02. After enrollment the guest session is invalidated. A fresh normal Warga login and current original issuer’s 128-bit random challenge are required. The encrypted database receipt contains scoped identifiers, a SHA-256 verifier, attempts and absolute expiry. Code lifetime is 300 seconds exclusive with three incorrect well-formed guesses. Invalid syntax is rejected before verification. Wrong actor and scope cannot consume another user’s attempts. Successful use replaces or removes the challenge. Only the issued response carries the raw value. A reissue supersedes old authority. The browser binding has a fixed 900-second ceiling in addition to the normal idle check. Loss, rotation and expiry require supervised rebinding. No clinical input is retained in these receipts.
- Q31-03. Completed enrollment uses the original SYSTEM pre-account events, HUMAN reservation and linked canonical records. Existing confirmation uses the F2 human audit. Both support IDENTITY withdrawal through the original route, including after source closure. Every dependent command checks revocation. Revoking identity leaves any separate screening decision intact. An original giver may withdraw SCREENING or cancel a Visit independently. An assigned Kader can resolve supported linked usage. Recovery does not require decrypting a stale challenge. F2 keeps its separate unlinked recovery commands.
- Q31-04. A locked canonical patient or an exclusively owned fresh insert precedes the open-session check. READ COMMITTED gives the subsequent conflict query a fresh view after waiting. The query takes no second kiosk lock. ExistingPatientService participates on confirmation, RestrictedEnrollment and NewPatientRegistrationService on new inserts. Guardian completion sets the patient and closes in the same statement, leaving no open patient binding. Transfer holds the patient through source close and destination insert. Future F5 writers must participate. There is no cross-kiosk uniqueness constraint on patient ID. The executed race covers two existing self confirmations.

### F3.1.3 · Separate decisions

W07 must use the [exact notice](API_CONTRACT.md) served from Routine.php L21–23. Browser display is unverified. Before a decision, GET can return an existing interaction but creates no consent. Without a current selection a fresh authenticated giver can obtain withdrawal locators without a history read. A bound decision uses the exact digest, actor, source, destination, kiosk, patient, policy and interaction. Only one decision is possible under the locked graph. The persisted decision and Visit consume eligibility, even when response delivery fails. Acceptance writes the SELF consent, PENDING Visit, both links, optional first revision and minimal audit in one transaction. Decline releases with negative evidence. ABANDONED releases before a decision with no consent. Missing input, idle expiry and logout record neither choice.

### F3.1.4 · Q31-05

Option B uses the existing start command. Obtain history proof before sensitive selection. Confirmation rotates the session, so a later confirmation requires explicit rebind. Intake can link an existing profile or leave the link null. Start compares expected_version under the patient lock. With no prior version, explicit changes with at least one non-null answer can create version 1 using HealthProfileInput. Missing values stay unknown. With an existing version, changes are rejected. This path leaves HealthProfileAccess and HealthProfileService unchanged. The F2.3 internal writer still requires its own fixture provenance and cannot bootstrap routine intake.

W08 reads the returned plan. Version `screening-plan-demo-v1` carries profile, required and optional parameters, snapshot ID and version, rationale, unresolved codes, staff_required and simulated. Only a known adult (18 or older on the WIB date), explicitly nonpregnant, not postpartum, with explicitly empty special_conditions qualifies for ADULT_NONPREGNANT. Required measurements are SBP, DBP, SPO2, PULSE, TEMPERATURE, WEIGHT and HEIGHT. Optional list is empty. Complaints and conditions are separate inputs. There is no EWS, threshold, diagnosis or medical clearance. Unknown or unsupported applicability returns staff_required with no ordinary plan, keeps explicitly supplied initial answers immutable and leaves PENDING. No unsupported Visit is started. Later revisions cannot relink an already started Visit. A general W31 save workflow is outside this phase.

Permanent F2-SYMPTOMS-v1 submissions are complete append-only revisions while PENDING or IN_PROGRESS. The Visit lock serializes the expected revision check. Missing data is not inferred. Kader observations are denied. W06 pre-consent validation remains stateless.

### F3.1.5 · Q31-06 and Q31-07

Self cancellation uses SELF_CANCELLED or SERVICE_INTERRUPTED. The original giver can withdraw once with WITHDRAWN. A live Visit is cancelled on withdrawal, preserving existing history. A terminal Visit is never reopened. K04 handover requires an assigned actor, proven usage and SESSION_LOST, SERVICE_INTERRUPTED or ABANDONED. Live Visit cancellation and closure are one transaction. Unknown or inconsistent graphs fail closed. Linked assistance blocks release pending a future safe contract. Logout never releases occupancy. The server cannot attest to unsent browser edits. W27 must show outstanding, cancelled or unresolved state truthfully. VisitCare::complete refuses completion until there is an approved downstream evidence contract. No HTTP completion route exists.

### F3.1.6 · Q31-08

The existing encrypted database session advisory transaction spans read through save. F3.1 checks the current persisted session row, serializes the receipt key including absent rows, locks the receipt, kiosk, ordered usage rows, ordered users, canonical patient, assignment/calendar, Visit, source consent and verification, routine decision and applicable snapshot/revisions. Reacquisition of an already held row adds no new lock order. Fresh transfer IDs have no prior receipt. Existing F2 commands own their transactions. Enrollment locks its own receipt before kiosk and excludes pre-existing subjects. IDENTITY withdrawal locks the same kiosk before the source and consent. It does not acquire a destination receipt. Commands run once, with a three-second local business lock timeout on F3 actions, checks after waits and final session validation. Rate counters are separate. Technical and assistance endpoints are outside these budgets.

Q31-08 is resolved for the approved local contract. ScreeningThrottle matches exact paths and methods before session startup. Ordinary operations share 60 per IP per 60 seconds. POST decline, withdraw (including ABANDONED), cancel and handover share a separate 10 per IP and 5 per actor per 60 seconds. GET screening/context and its HEAD equivalent use a third IP bucket at 30. Each request uses only one IP budget. The shared read limit remains 30 per actor. Ordinary actor budgets remain 10 kiosk changes, 5 combined issuance, binding, resolution and confirmation, 10 consent and Visit changes and 10 symptom revisions per 60 seconds. Issuance and rebinding can still be throttled. Respect Retry-After. A separate actor or IP cannot grant extra consent authority. The IP middleware rejects oversized or query-bearing requests before session processing. StrictHealthJson checks duplicate decoded keys and the 16 KiB maximum. The controller requires the CSRF header even where same-origin checks could suffice. Safe JSON responses use private, no-store and Pragma no-cache. Audit metadata is fixed to a simulation flag. Resource identifiers and recorded actor remain separate. No credential, raw session, complaint or health answers belong in the audit.

## Independent review corrections

### SR31-01 · Recovery budgets

ScreeningThrottle.php L15–77 uses the direct peer address, including mapped IPv4 normalization. ScreeningController.php L19–48 selects the actor bucket by route name and enforces the serialized session and CSRF header. IdentityRateLimit remains unchanged. An unavailable PostgreSQL counter fails closed with 503. PatientScenario.php L169–174 adds only the two loopback IP scopes and the recovery scope of fixture actors. ScreeningTest::test_limits now fills exactly 60 ordinary IP slots, checks request 61 is blocked and verifies that context remains accessible.

ScreeningRecoveryTest.php L29–156 demonstrates ordinary Visit exhaustion before withdrawal, decline and cancellation, kiosk exhaustion before handover and ordinary IP exhaustion before fresh locator retrieval and withdrawal. It exercises guest and forwarded-header traffic, all three new limits and recovery at 60 controlled seconds. A second transaction holds each of four advisory keys in turn, including the existing read key. Both reads and writes fail closed with no revocation until release. L157–173 covers wrong actor, role, bearer, missing or wrong CSRF and strict fields. L265–288 verifies separate counter values and issuance Retry-After at 60 and 1 seconds. The assistance placeholder stays reachable at 501.

### SR31-02 · Original acceptance mapping

The register below supersedes the first archive's mapping and totals. It follows the original F3.1.0 assessment §13. Each grouped range expands its listed items in order. Table and migration inventories split at T001–002, the three CSRF states at T152–154 and PHP and JavaScript at T187–188. T169–181 preserve each original scenario and required outcome. Counts derive from the evidence for those scenarios. Passing a related test alone does not establish a missing case.

ScreeningRaceTest.php L246–263 uses two separate authenticated Kader sessions and independent PHP workers. Both block on PostgreSQL before release. The results are 200 and 409, one ACTIVE kiosk, one correctly attributed activation audit and no occupancy. L264–276 covers the reverse withdrawal order. The early withdrawal conflicts, the acceptance succeeds and a subsequent explicit withdrawal succeeds. L277–291 observes a real kiosk wait and advances the test clock from 800 to 900 seconds after the lock returns. The fresh binding code is still live, the expired source remains open and no transfer is committed. L292–305 commits a profile from a blocking peer. The stale start conflicts and an explicit retry selects that version. L306–332 injects a duplicate fixture audit insert immediately before VISIT_PENDING, observes PostgreSQL 23505 and checks complete rollback. This complements the existing exception after an audit write. See the fault evidence below for the other cases.

### SR31-03 · Safe context recovery

Routine.php L60–71 exposes only the authenticated giver's minimal withdrawal locators when unbound. L92–105 and L130–173 use the same bound view for binding and GET. Usage.php L94–106 shares the admission check. Safe release, consent, Visit status, current history proof and eligibility determine allowed_actions. Pending eligibility reads require durable history authorization before and after profile selection. A new command always reauthorizes. VisitCare.php L44–70 checks the complete stored contract against the original patient snapshot ID and version under a shared lock. Only version, required, optional and simulated return for an active plan. Neither raw answers nor protected history enter the locators or checklist. No new route, Visit, snapshot or plan is needed for recovery.

ScreeningRecoveryTest.php L174–240 and L289–324 verify rotation, supervised rebinding without history access, protected read denial, proof expiry, calendar cutoff, unresolved eligibility, an injected post-commit delivery failure, malformed stored plans and retained withdrawal access. The client must discard stale actions and drafts, recover state explicitly and use existing history authorization for any protected read. Browser integration remains deferred. See [the HTTP contract](API_CONTRACT.md#f31-recovery-and-rate-limits).

## Decisions and traceability

Source references use app/Services/Screening unless a service or route location is separately identified. Operations is under app/Services/Kiosk. Identity classes are under app/Services/Identity. Test methods below are in tests/Feature with the test_ prefix. A single method can establish multiple outcomes.

| Decision | IDs | Implementation | Source |
|---|---|---|---|
| F31-D01 | T001–004 | Existing schema and migration contract retained | DatabaseIntegrityTest, Gate A |
| F31-D02 | T005–009 | Derive FREE or the open kind from the usage row | Operations 50, Usage 22 |
| F31-D03 | T010–013 | Require assigned Kader for kiosk operations | Operations 28, Usage 22 |
| F31-D04 | T014–020 | Activation uses a local weekday and explicit calendar | Operations 34–49 |
| F31-D05 | T021–024 | Keep sensor, authorization and network facts separate | Operations 50 |
| F31-D06 | T025–029 | Enforce morning admission without a noon termination | Usage 94, Routine 27 |
| F31-D07 | T030–033 | Serialize kiosk claims with the partial unique index intact | PreVisitContextService reserve, Operations 50 |
| F31-D08 | T034–039 | Close identity source and open a linked destination atomically | Binding 93, Usage 108 |
| F31-D09 | T040–044 | Fresh login and supervised one-use enrollment continuation | Binding 53, IdentityProof 20 |
| F31-D10 | T045–050 | Recheck self, canonical profile, source and exact session | IdentityProof 58, Usage 22 |
| F31-D11 | T051–055 | Activate masked resolution and explicit confirmation only | Routine 27, ExistingPatientService 42–88 |
| F31-D12 | T056–061 | Reject stale session digests and explicitly rebind | Binding 64–121 |
| F31-D13 | T062–066 | Limit Warga to self and Kader to operations | Usage 22, routes/web.php 91–120 |
| F31-D14 | T067–070 | Serialize open patient binding across kiosks | Operations 18, ScreeningRaceTest test_cross_kiosk |
| F31-D15 | T071–075 | Separate IDENTITY, GUARDIAN and SCREENING | IdentityProof 58, Routine 175 |
| F31-D16 | T076–080 | Use screening-demo-v1 and direct SELF attribution | Routine 21–23 and 175 |
| F31-D17 | T081–086 | Consume one pending interaction in the consent and Visit transaction | Routine 175, Usage 22 |
| F31-D18 | T087–091 | Distinguish explicit decline from abandonment | ScreeningInput, Usage 120 |
| F31-D19 | T092–098 | Retain independent withdrawal after session loss | Routine 27, Usage 120, IdentityPreActivationLifecycle withdraw |
| F31-D20 | T099–104 | Use PENDING then guard IN_PROGRESS | VisitCare 72 |
| F31-D21 | T105–111 | Option B creates the first explicit self snapshot inside start | VisitCare 72, Routine 27 |
| F31-D22 | T112–116 | Compare expected version and freeze exact snapshot at start | VisitCare 15 and 72 |
| F31-D23 | T117–123 | Version the synthetic plan and block unresolved applicability | VisitCare 23 |
| F31-D24 | T124–130 | Append immutable symptom revisions under Visit lock | VisitCare 110 |
| F31-D25 | T131–135 | Deny completion until downstream evidence exists | VisitCare 128 |
| F31-D26 | T136–140 | Cancel only a live Visit with a bounded reason | Usage 120, ScreeningInput |
| F31-D27 | T141–148 | Record safe handover and release independently of logout | Usage 108–145 |
| F31-D28 | T149–157 | Require serialized session, CSRF, strict input and safe JSON | ScreeningController 19, ScreeningThrottle 45 |
| F31-D29 | T158–162 | Separate ordinary, recovery and context IP limits with scoped actor limits | ScreeningController 19, ScreeningThrottle 15 |
| F31-D30 | T163–168 | Persist minimal required audit inside each write transaction | ScreeningAudit 12 |
| F31-D31 | T169–181 | Recheck after waits, fail closed and never retry automatically | Routine 27, ScreeningRaceTest 23 |
| F31-D32 | T182–188 | Activate two operations and add thirteen | routes/web.php 91–120, FoundationSecurityGateTest |
| F31-D33 | T189–192 | Leave assistance independent and pending F4 | routes/web.php, ScreeningTest test_limits |
| F31-D34 | T193–198 | Specify volatile frontend lifecycle and cleanup | API_CONTRACT and frontend obligations below |

## Source inventory against accepted main

| Status | Repository path | Reason and integration coverage |
|---|---|---|
| New | `app/Http/Controllers/Api/V1/ScreeningController.php` | HTTP dispatch, CSRF header, actor budgets and safe errors |
| Modified | `app/Http/Middleware/IdentityIpThrottle.php` | D29 excludes the two patient actions from the second IP charge |
| New | `app/Http/Middleware/ScreeningThrottle.php` | Exact F3 targets, IP limit and pre-session payload boundary |
| New | `app/Http/Requests/ScreeningInput.php` | Strict per-command fields and F2 vocabulary reuse |
| Modified | `app/Services/Identity/ExistingPatientService.php` | D11, D14, D31 bound waits, reject competing usage and recheck after writes. ExistingPatientServiceTest and cross_kiosk |
| Modified | `app/Services/Identity/GuardianVerificationService.php` | D04 reject explicit closure overrides in the existing calendar gate. GuardianHttpTest preserves grant behavior, no new authority |
| Modified | `app/Services/Identity/IdentityPreActivationLifecycle.php` | D19, Q31-03 recognize only verified completed enrollment provenance and recheck session. enrollment and identity_revocation |
| Modified | `app/Services/Identity/NewPatientRegistrationService.php` | D14 apply common exclusivity check before linking a fresh A01 row. NewPatientRegistrationServiceTest |
| Modified | `app/Services/Identity/PreVisitContextService.php` | D04 reject closure override at F2 admission. IdentityHttpCandidateTest and occupancy |
| Modified | `app/Services/Identity/RestrictedEnrollment.php` | D04, D14 enforce closure overrides and exclusivity on new patient link. RestrictedEnrollmentTest and enrollment |
| New | `app/Services/Kiosk/Operations.php` | Calendar, assignment, patient exclusivity, device facts, activation and closure |
| New | `app/Services/Screening/Binding.php` | Challenge, exact transfer, browser digest, supervised recovery |
| New | `app/Services/Screening/IdentityProof.php` | Canonical self and consumed identity evidence for both source types |
| New | `app/Services/Screening/Routine.php` | Durable command transaction, interaction, acceptance and decline |
| New | `app/Services/Screening/ScreeningAudit.php` | Closed event map with fixed metadata |
| New | `app/Services/Screening/Usage.php` | Lock graph, admission, cancellation, withdrawal and safe release |
| New | `app/Services/Screening/VisitCare.php` | Snapshot bootstrap, plan, start, revisions and completion guard |
| Modified | `bootstrap/app.php` | Install the IP and body checks before normalization |
| Modified | `database/fixtures/foundation_route_security.json` | Reconcile 13 additions and 2 scoped activations |
| Modified | `docs/API_CONTRACT.md` | Exact requests, presentation, version and recovery |
| New | `docs/F3_1_KIOSK_VISIT_CONSENT.md` | This report and individual acceptance evidence |
| Modified | `docs/STATE_MACHINE.md` | Describe implemented transitions without changing master requirements |
| Modified | `routes/web.php` | Wire 15 authorized actions through web auth |
| Modified | `tests/Feature/FoundationSecurityGateTest.php` | Expand role, guest, CSRF and route coverage and replace obsolete symptom 501 assertions |
| Modified | `tests/Feature/HealthProfileVersionTest.php` | Reject old Visit and symptom payloads even with F2.3 fixture access |
| Modified | `tests/Feature/ResourceAuthorizationTest.php` | Reject legacy self and foreign Visit creation from nondurable sessions |
| Modified | `tests/Feature/RestrictedEnrollmentTest.php` | Clear the paired guest’s fixture-owned loopback F3.1 limiter and timer after the existing Visit denial |
| New | `tests/Feature/ScreeningRaceTest.php` | Observed worker contention, rollback, session lock and replay tests |
| New | `tests/Feature/ScreeningRecoveryTest.php` | Bounded recovery after exhaustion, counter locks, action projection, plan recovery, consent and authority |
| New | `tests/Feature/ScreeningTest.php` | Synthetic HTTP flow, operational and clinical boundaries |
| Modified | `tests/Support/PatientScenario.php` | Remove only fixture-owned rate keys, receipts, revisions and kiosk audit rows |
| New | `tests/Support/ScreeningScenario.php` | Reusable durable browser flows and exact API assertions |
| New | `tests/Support/screening_worker.php` | Testing-only PHP HTTP worker with PID and response status output |

## Frontend and outstanding obligations

Keep W06 and W07 together in volatile memory only. Never persist draft complaints to URLs, flash, storage, telemetry or caches. Clear on decline, cancellation, expiry, logout, actor or patient change, history rotation, Guardian revocation, handover, navigation away and stale/back-forward restoration. A new browser must authenticate and rebind. W05 must use the authorized masked projection. W31 remains a protected shell. K01 must label simulated observations and K04 must explicitly resolve unsent data before handover. Assistance must remain independent of routine admission, consent, history, measurements, synchronization and assessment. No actual assistance dispatch is activated.

Carry forward the unresolved items in F2_3_PATIENT_HEALTH_CONTEXT, F2_2_3_GUARDIAN_VERIFICATION, the F2 recovery reports and F1_4_7_INTEGRATION. These include missing historical IC/EN/RC wording and incomplete Guardian GV mapping, distinct-kiosk Guardian grant races, Guardian-specific rotation, rates and corrupt-receipt recovery, frontend and navigation integration, doctor redirects, Kader PIN preview and manual measurements. Actual browser, Figma, physical kiosk, proxy/HTTPS, pooling, infrastructure logging, device, production security, real clinical and formal phase acceptance remain open. This local work makes no claim about their readiness.

## Original execution before review corrections

The initial focused route and legacy integration pass completed 32 tests and 4,563 assertions in 34.185 seconds. An early calendar test setup attempted a synthetic factory call after enabling durable session configuration. SeedSafety blocked it. Moving fixture creation to the existing guarded fixtures hook resolved the setup error. No safety code or migration was changed. A preliminary external test wrapper also had a quoting error before invoking PHPUnit. The first full regression ran 451 tests, 20,076 assertions reported by the console in 282.413 seconds with 40 errors, six failures and no skips. RestrictedEnrollmentTest exercised guest POST /visits, which now charges the F3.1 IP budget. Its old teardown left the loopback counter and timer. Nonempty-state checks correctly rejected later cases. On resumption SeedSafety and the live catalog confirmed the isolated target. Only the two exact keys existed. The key was the configured database cache prefix plus IdentityRateLimit::PREFIX, f31:ip: and SHA-256 of the packed IPv4 loopback address. The other key appended :timer. The counter was exactly one and both expirations matched the fixture clock plus 60 seconds. Only that locked pair was removed. The SHA-256 fingerprints of the full cache keys were `e49c4cbc724baf12f3cac732bc0905aa22f77bceef9e125c28b2ca79c98fcb4b` and `6600b902c9dede5e801799495fa2148b6c5c76f3400893199a5eb28637b35d0f`. RestrictedEnrollmentTest now clears that scope via the same limiter in teardown. The final targeted and full runs below supersede the failed run.

| Final run | Result | Elapsed |
|---|---|---|
| Targeted PHPUnit | 70 tests, 7,986 assertions | 103.714 s |
| ScreeningTest portion | 27 tests, 2,711 assertions | 46.888 s |
| ScreeningRaceTest portion | 11 tests, 712 assertions | 22.859 s |
| Affected suites after teardown fix | 63 tests, 4,276 assertions including 19 enrollment, 38 F3.1 and six synthetic login cases | 89.735 s |
| Full PHPUnit 12.5.48 after correction | 451 tests, 23,783 assertions | 373.180 s |
| Node 22.24.0 | 28 passed, zero failed, cancelled, skipped or todo | 125.382125 ms |
| Vite 8.4.2 | Built six modules, manifest, CSS and JS in a fresh external directory | 136 ms |

All three successful targeted and full PHP runs reported zero failures, errors, skips and incomplete tests. The original JUnit inventory has 413 historical cases and 38 new cases. The new classes account for 3,423 assertions. The expanded route matrix and revised placeholder tests make the historical assertion count different from the prior CI baseline. The new tests use real encrypted PostgreSQL sessions with explicit CSRF enforcement and separate Kader/Warga cookies. The CLI-only worker requires APP_ENV testing and calls PatientScenario::durable with SeedSafety before the HTTP kernel request. The legacy fixture adapter stays confined to tests. Two FoundationSecurityGateTest names preserve historical counts in their names, while their assertions cover 47 and 34. The four historical test files retain all methods. Legacy array sessions cannot authorize Visit operations, and durable F2.3 fixture requests using old bodies fail strict validation. Resource authorization remains separately tested against legitimate durable self, foreign actor, foreign context, incorrect Visit and incorrect patient.

### Actual database evidence

A real PostgreSQL 16.16 local server reported sehati_test, postgres, 127.0.0.1 port 5432 and public. Runtime APP_ENV was testing, APP_DEBUG false, DB_URL empty, sslmode disable and configuration uncached. The read-only catalog check identified 32 application tables, 354 application columns and 33 public tables including migrations. The contract suite covers 195 named constraints, 12 baseline constraints and 73 indexes including the partial occupancy index. All eight records matched the source names below. The final successful runs began and ended with no residual application rows or unexpected clients. Sequence advancement from synthetic inserts is possible. No local migration, schema change, shared connection, broad data cleanup or reseed was performed.

- 2026_12_10_000001_create_users_and_infrastructure
- 2026_12_10_000002_create_core_domain
- 2026_12_11_000101_supporting_entities
- 2026_12_11_000102_enhance_existing_schema
- 2026_12_11_000103_reservation_session_identity
- 2026_12_11_000104_screening_ews_assistance
- 2026_12_11_000105_clinical_services
- 2026_12_11_000106_synchronization_audit

### Contention and fault evidence

ScreeningRaceTest::contend observes pg_blocking_pids for independent PHP kernel workers before releasing the blocking peer. Kiosk races yielded 201/409. Two distinct kiosk confirmations yielded 200/409 with one linked patient. Same-session duplicate submission conflicted while the worker waited, and replay conflicted after one 201. Acceptance queued first and fresh-session withdrawal second produced 201 then 200, a cancelled Visit and a revoked decision. Committed assignment loss blocked intake. Actual row waits were combined with a controlled clock advance to exercise code expiry and noon. A separate real business lock timed out within the asserted 2.9–7 second bounds and a later manual request succeeded.

The session-lock test deliberately rolls back the advisory transaction on the separate connection after a Visit insert. Business data rolls back and session payload stays unchanged. Other tests inject exceptions after destination, Visit, symptom and audit writes, plus an afterCommit exception before normal response delivery. They verify rollback or one committed graph and conflict on replay. These are fault injections. They do not demonstrate server outage, actual network disconnection, production logging behavior or transaction-pool behavior.

## Revised execution at F3.1.6

All three targeted runs preceded the full regression. Targeted groups overlap. The final recovery run includes four additional cases beyond the first combined run. The full suite includes every case once.

| Local run | Result | Elapsed |
|---|---|---|
| ScreeningTest and first 14 ScreeningRecoveryTest cases | 41 tests, 4,603 assertions | 72.114 s |
| ScreeningRaceTest | 16 tests, 1,017 assertions | 32.329 s |
| Final ScreeningRecoveryTest | 18 tests, 2,410 assertions | 34.411 s |
| Full PHPUnit 12.5.48 | 474 tests, 26,496 assertions | 409.994 s |
| Node 22.24.0 | 28 passed, zero failed, cancelled, skipped or todo | 125.741416 ms |
| Vite 8.4.2 | Six modules, manifest, CSS and JS in an external build directory | 140 ms |

The final PHP runs recorded zero errors, failures or skips. Comparing class and case names including data sets preserves all 451 cases from v1, comprising 413 historical and 38 original F3.1 cases. There are five additional race and rollback cases plus 18 recovery, security and contract cases. The 61 F3.1 cases account for 6,136 assertions. The historical tests include F2.3 wrong-CSRF checks, Guardian access and revocation, enrollment and database integrity. The runtime security fixture remains at 105 application routes. Isolation checks confirmed the same schema, eight migrations, zero residual application rows and zero unexpected clients. No safety guard or dependency changed.

The 23 additions contribute 2,715 assertions. Among the 451 preserved cases, only ScreeningTest::test_limits changed assertion count, from 368 to 366. It reuses a guest session for the ordinary IP sequence and checks the newly independent context response. The dedicated context test separately exhausts its new IP bucket. The net increase is 2,713 assertions.

## Final source integrity

The v2 source package contains 33 candidate files, 17 tracked modifications and 16 new files. SHA256SUMS records each repository-relative file. TRACKED.diff is the unified patch for tracked edits. README.md supplies reproduction instructions. The acceptance record is this file. The external digest belongs in the delivery response to avoid a self-referential archive. Gitleaks runs on each complete candidate and each supplemental file with full redaction, no inline ignores, no inherited Gitleaks configuration and no added allowlists. Test code includes synthetic fixture literals only. Live credentials, environment files, session payloads, database contents and raw logs are outside the package.

Compared with the original archive (SHA-256 `f6f0aa73a88f450f755a433e4b6ca73f8bd7f7ae38dc8db8ae12d5121d50453a`), 22 candidate files are byte-identical. The changes are confined to ScreeningController, ScreeningThrottle, Routine, Usage, VisitCare, ScreeningTest, ScreeningRaceTest, PatientScenario, API_CONTRACT and this report, plus the new ScreeningRecoveryTest. All 20 advertised remote refs match the resumed baseline, including Warga and PR #10. The two worktrees, protected local branches and tracking refs are preserved.

## Individual evidence register

**198 scenarios · 171 PASS · 18 BOUNDED · 9 DEFERRED · 0 FAIL.** PASS records observed evidence for the named local check. BOUNDED identifies partial evidence and its limit. DEFERRED identifies missing capabilities or environments. Each test reference gives the method's starting line and omits the test_ prefix. Feature tests live in tests/Feature, IdentityRulesTest and HealthInputTest in tests/Unit, and scenario helpers in tests/Support. DatabaseIntegrityTest and other unchanged tests are in the accepted base.

| Scenario ID | Disposition | Assessment scenario and required outcome where specified | Executed evidence or qualification |
|---|---|---|---|
| F31-T001 | PASS | Exact table inventory | Catalog and DatabaseIntegrityTest, 32 application tables |
| F31-T002 | PASS | Exact migration inventory | Catalog and migration file comparison, eight names |
| F31-T003 | PASS | Preserved schema | DatabaseIntegrityTest and unchanged schema files |
| F31-T004 | PASS | Required unique indexes | DatabaseIntegrityTest L370–391, partial occupancy index |
| F31-T005 | PASS | Derived FREE | ScreeningTest.php L58 · calendar |
| F31-T006 | PASS | SCREENING | ScreeningTest.php L120 · handover |
| F31-T007 | BOUNDED | CONSULTATION | Operations::run projects the open kind. No live consultation fixture in the Kader view |
| F31-T008 | PASS | no duplicate occupancy state | DatabaseIntegrityTest L391 and ScreeningRaceTest.php L72 · occupancy |
| F31-T009 | PASS | independent readiness | ScreeningTest.php L58 · calendar observes ONLINE with disconnected unauthorized device |
| F31-T010 | PASS | Assigned Kader success | ScreeningTest.php L58 · calendar |
| F31-T011 | BOUNDED | unassigned rejection | ScreeningTest.php L58 · calendar and ScreeningTest.php L298 · scope cover disabled assignment and nonexistent kiosk. No distinct missing assignment on an existing kiosk |
| F31-T012 | PASS | revoked assignment | ScreeningTest.php L58 · calendar and ScreeningRaceTest.php L122 · loss |
| F31-T013 | PASS | unauthorized role | FoundationSecurityGateTest L175–177 |
| F31-T014 | PASS | Weekday | ScreeningTest.php L58 · calendar |
| F31-T015 | PASS | weekend | ScreeningTest.php L90 · afternoon |
| F31-T016 | BOUNDED | holiday | ScreeningTest.php L58 · calendar uses an explicit closure override. No distinct holiday fixture |
| F31-T017 | PASS | missing calendar | ScreeningTest.php L90 · afternoon |
| F31-T018 | PASS | disabled day | ScreeningTest.php L58 · calendar |
| F31-T019 | PASS | operational window | ScreeningTest.php L90 · afternoon 15:59:59 and 16:00 |
| F31-T020 | PASS | WIB conversion | IdentityRulesTest L10–26 and ScreeningTest.php L58 · calendar |
| F31-T021 | PASS | Disconnected device | ScreeningTest.php L58 · calendar |
| F31-T022 | PASS | unauthorized device | ScreeningTest.php L58 · calendar |
| F31-T023 | BOUNDED | offline connectivity | ScreeningTest.php L58 · calendar verifies ONLINE separately from device status. No OFFLINE assertion |
| F31-T024 | PASS | truthful simulation | ScreeningTest.php L58 · calendar |
| F31-T025 | PASS | 07:59:59 | IdentityRulesTest L10–26 and ScreeningTest.php L58 · calendar |
| F31-T026 | PASS | 08:00:00 | IdentityRulesTest L10–26 and ScreeningTest.php L58 · calendar |
| F31-T027 | PASS | 11:59:59 | ScreeningTest.php L108 · noon and ScreeningTest.php L120 · handover |
| F31-T028 | PASS | 12:00:00 | ScreeningTest.php L108 · noon and ScreeningTest.php L466 · late_admission |
| F31-T029 | PASS | active-session continuation | ScreeningTest.php L120 · handover |
| F31-T030 | PASS | Two competing claims | ScreeningRaceTest.php L72 · occupancy |
| F31-T031 | PASS | database occupancy conflict | DatabaseIntegrityTest L391 |
| F31-T032 | BOUNDED | consultation conflict | DatabaseIntegrityTest L97 and L391 exercise duplicate consultation occupancy. No mixed-kind race |
| F31-T033 | PASS | one winner | ScreeningRaceTest.php L72 · occupancy |
| F31-T034 | PASS | Existing linked adult transfer | ScreeningTest.php L21 · intake and ScreeningScenario L49–70 |
| F31-T035 | PASS | incorrect source | ScreeningTest.php L284 · selection and ScreeningRecoveryTest.php L241 · consent_scope reject unconfirmed and Guardian sources |
| F31-T036 | PASS | stale context | ScreeningTest.php L236 · rebind and ScreeningRecoveryTest.php L307 · pending_and_cutoff_actions |
| F31-T037 | PASS | historical evidence | ScreeningTest.php L145 · decline verifies original handover and transfer correlation |
| F31-T038 | PASS | atomic transfer rollback | ScreeningRaceTest.php L163 · transfer_rollback |
| F31-T039 | BOUNDED | no newest adoption | ScreeningRecoveryTest.php L289 · authority_changes denies a guessed context. No multiple-source newest-choice fixture |
| F31-T040 | PASS | Fresh post-enrollment login | ScreeningTest.php L208 · enrollment |
| F31-T041 | PASS | correct continuation | ScreeningTest.php L208 · enrollment at 299 seconds |
| F31-T042 | BOUNDED | wrong account | ScreeningTest.php L236 · rebind rejects wrong account on shared binding path. No P03-specific wrong-account case |
| F31-T043 | BOUNDED | expired receipt | ScreeningTest.php L255 · attempts and ScreeningRaceTest.php L132 · deadline exercise shared expiry. Enrollment itself exercised at 299 seconds |
| F31-T044 | BOUNDED | replay | ScreeningTest.php L236 · rebind rejects reuse on the common path. No P03-specific replay |
| F31-T045 | PASS | Correct patient | ScreeningTest.php L21 · intake and ScreeningScenario L49–56 |
| F31-T046 | PASS | foreign patient | ScreeningTest.php L284 · selection |
| F31-T047 | PASS | guessed UUID | ScreeningRecoveryTest.php L289 · authority_changes and ScreeningTest.php L298 · scope |
| F31-T048 | PASS | arbitrary kiosk | ScreeningTest.php L298 · scope |
| F31-T049 | PASS | stale selection | ScreeningRecoveryTest.php L307 · pending_and_cutoff_actions |
| F31-T050 | BOUNDED | context switch | ScreeningRecoveryTest.php L307 · pending_and_cutoff_actions switches self contexts. Cross-patient switching remains unverified |
| F31-T051 | PASS | Resolve | ScreeningTest.php L21 · intake via ScreeningScenario L53 |
| F31-T052 | PASS | masked projection | ScreeningTest.php L21 · intake via ScreeningScenario L54–55, exact four fields |
| F31-T053 | PASS | explicit confirmation | ScreeningTest.php L284 · selection and ScreeningScenario L56 |
| F31-T054 | PASS | expired verification | ExistingPatientServiceTest L201 |
| F31-T055 | PASS | canonical mismatch | ExistingPatientServiceTest L185 |
| F31-T056 | PASS | Rotation | ScreeningTest.php L236 · rebind |
| F31-T057 | PASS | logout | ScreeningTest.php L177 · withdrawal |
| F31-T058 | PASS | 899/900 idle | SessionSecurityTest L118 and ScreeningTest.php L273 · expiry |
| F31-T059 | PASS | wrong-session replay | ScreeningTest.php L430 · recovery_loss |
| F31-T060 | PASS | authorized recovery | ScreeningRecoveryTest.php L189 · recovered_plan and ScreeningTest.php L236 · rebind |
| F31-T061 | PASS | stale receipt | ScreeningTest.php L255 · attempts and ScreeningTest.php L430 · recovery_loss |
| F31-T062 | PASS | Guardian read preservation | ScreeningRecoveryTest.php L241 · consent_scope verifies granted child read |
| F31-T063 | PASS | child mutation denial | ScreeningRecoveryTest.php L241 · consent_scope rejects child selection and injected child ID |
| F31-T064 | PASS | assisted mutation denial | ScreeningTest.php L298 · scope rejects staff symptoms and Kader observations |
| F31-T065 | PASS | Doctor denial | ScreeningRecoveryTest.php L157 · recovery_guards |
| F31-T066 | PASS | device denial | ScreeningRecoveryTest.php L157 · recovery_guards with Device bearer only |
| F31-T067 | PASS | Same patient across kiosks | ScreeningRaceTest.php L82 · cross_kiosk |
| F31-T068 | BOUNDED | independent patients | ScreeningRaceTest.php L82 · cross_kiosk covers conflicting self confirmations. No simultaneous nonconflicting F3.1 pair |
| F31-T069 | PASS | patient binding race | ScreeningRaceTest.php L82 · cross_kiosk |
| F31-T070 | BOUNDED | incompatible ongoing consultation | Operations L18 excludes open patient usage across kinds. No end-to-end ongoing consultation conflict |
| F31-T071 | PASS | Missing consent | ScreeningRecoveryTest.php L241 · consent_scope missing acceptance |
| F31-T072 | PASS | IDENTITY substitution | ScreeningRecoveryTest.php L241 · consent_scope uses actual IDENTITY consent ID |
| F31-T073 | PASS | GUARDIAN substitution | ScreeningRecoveryTest.php L241 · consent_scope uses actual GUARDIAN consent ID |
| F31-T074 | PASS | declined decision | ScreeningTest.php L145 · decline |
| F31-T075 | PASS | revoked decision | ScreeningTest.php L177 · withdrawal and ScreeningTest.php L196 · identity_revocation |
| F31-T076 | PASS | Correct self actor | ScreeningTest.php L21 · intake |
| F31-T077 | PASS | recorder spoofing | ScreeningTest.php L314 · strict caller-supplied actor rejected |
| F31-T078 | PASS | wrong consenter | ScreeningRecoveryTest.php L241 · consent_scope consenter override rejected |
| F31-T079 | PASS | incorrect policy | ScreeningTest.php L314 · strict and ScreeningTest.php L21 · intake |
| F31-T080 | PASS | fixture-policy substitution | ScreeningTest.php L314 · strict rejects synthetic-fixture-v1 |
| F31-T081 | PASS | Atomic accepted intake | ScreeningTest.php L21 · intake and ScreeningRaceTest.php L182 · atomic_failure |
| F31-T082 | PASS | one Visit | ScreeningRaceTest.php L98 · duplicate |
| F31-T083 | PASS | complete linkage | ScreeningTest.php L21 · intake |
| F31-T084 | PASS | duplicate submission | ScreeningRaceTest.php L98 · duplicate |
| F31-T085 | PASS | conflicting payload | ScreeningRecoveryTest.php L241 · consent_scope changes answers on replay |
| F31-T086 | PASS | consumed reference | ScreeningTest.php L21 · intake and ScreeningTest.php L236 · rebind |
| F31-T087 | PASS | Explicit decline | ScreeningTest.php L145 · decline |
| F31-T088 | PASS | abandoned form | ScreeningTest.php L168 · abandon |
| F31-T089 | PASS | missing boolean | ScreeningRecoveryTest.php L241 · consent_scope |
| F31-T090 | PASS | invalid boolean | ScreeningTest.php L314 · strict |
| F31-T091 | PASS | no pre-consent clinical rows | ScreeningTest.php L145 · decline and ScreeningTest.php L335 · privacy |
| F31-T092 | PASS | Valid withdrawal | ScreeningTest.php L177 · withdrawal and ScreeningRecoveryTest.php L29 · visit_exhaustion |
| F31-T093 | PASS | repeated withdrawal | ScreeningTest.php L177 · withdrawal |
| F31-T094 | PASS | foreign withdrawal | ScreeningRecoveryTest.php L157 · recovery_guards |
| F31-T095 | PASS | withdrawal after rotation | ScreeningRecoveryTest.php L289 · authority_changes |
| F31-T096 | PASS | concurrent acceptance | ScreeningRaceTest.php L110 · decision_withdrawal and ScreeningRaceTest.php L264 · reverse_withdrawal |
| F31-T097 | PASS | retained history | ScreeningTest.php L177 · withdrawal and ScreeningTest.php L120 · handover |
| F31-T098 | PASS | processing refusal | ScreeningTest.php L177 · withdrawal and ScreeningTest.php L196 · identity_revocation |
| F31-T099 | PASS | PENDING creation | ScreeningTest.php L108 · noon, ScreeningScenario L77 and ScreeningRecoveryTest.php L174 · actions |
| F31-T100 | PASS | authorized start | ScreeningTest.php L21 · intake |
| F31-T101 | PASS | invalid transition | ScreeningTest.php L476 · cancel_active |
| F31-T102 | PASS | start after cutoff | ScreeningTest.php L108 · noon |
| F31-T103 | PASS | repeated start | ScreeningTest.php L357 · versions |
| F31-T104 | BOUNDED | current role recheck | ScreeningTest.php L298 · scope and ScreeningRaceTest.php L122 · loss cover current assignment. FoundationSecurityGateTest L218 covers role revocation elsewhere. No mid-wait Warga role change |
| F31-T105 | PASS | No existing profile | ScreeningTest.php L21 · intake before start |
| F31-T106 | PASS | approved initial creation | ScreeningTest.php L21 · intake after start |
| F31-T107 | PASS | unauthorized creation | ScreeningRecoveryTest.php L241 · consent_scope and ScreeningTest.php L273 · expiry |
| F31-T108 | PASS | stale expected version | ScreeningTest.php L357 · versions |
| F31-T109 | PASS | rollback | ScreeningRaceTest.php L182 · atomic_failure rolls back initial profile on injected audit failure |
| F31-T110 | PASS | no fabricated defaults | ScreeningTest.php L21 · intake and ScreeningTest.php L377 · unresolved |
| F31-T111 | PASS | duplicate prevention | ScreeningTest.php L494 · preexisting_snapshot |
| F31-T112 | PASS | Latest eligible selection | ScreeningTest.php L357 · versions and ScreeningRaceTest.php L292 · profile_change_during_wait |
| F31-T113 | PASS | wrong patient FK | DatabaseIntegrityTest L266–270, fk_visits_05 |
| F31-T114 | PASS | concurrent profile update | ScreeningRaceTest.php L292 · profile_change_during_wait with independent committed fixture insert |
| F31-T115 | PASS | immutable historical reference | ScreeningTest.php L357 · versions and ScreeningRecoveryTest.php L189 · recovered_plan |
| F31-T116 | PASS | terminal protection | ScreeningTest.php L476 · cancel_active |
| F31-T117 | PASS | Adult plan | ScreeningTest.php L357 · versions |
| F31-T118 | PASS | unknown age | ScreeningRecoveryTest.php L307 · pending_and_cutoff_actions isolated planner check |
| F31-T119 | PASS | nullable maternal facts | ScreeningTest.php L377 · unresolved |
| F31-T120 | PASS | special conditions | ScreeningTest.php L377 · unresolved and ScreeningRecoveryTest.php L307 · pending_and_cutoff_actions |
| F31-T121 | PASS | staff-required path | ScreeningTest.php L377 · unresolved |
| F31-T122 | PASS | missing parameters | ScreeningRecoveryTest.php L210 · plan_failure_closed rejects truncated required list on recovery |
| F31-T123 | PASS | unsupported plan version | ScreeningRecoveryTest.php L210 · plan_failure_closed rejects unknown stored version |
| F31-T124 | PASS | Initial symptom revision | ScreeningTest.php L21 · intake |
| F31-T125 | PASS | correction | ScreeningTest.php L21 · intake revision 2 |
| F31-T126 | PASS | duplicate revision | ScreeningTest.php L21 · intake stale expected revision |
| F31-T127 | PASS | null versus false | ScreeningTest.php L21 · intake and HealthInputTest, nullable and explicit false |
| F31-T128 | PASS | forbidden fields | ScreeningTest.php L298 · scope |
| F31-T129 | PASS | future onset | ScreeningRecoveryTest.php L289 · authority_changes |
| F31-T130 | PASS | no clinical output | ScreeningRecoveryTest.php L289 · authority_changes exact revision-only response |
| F31-T131 | DEFERRED | Valid completion evidence | Completion awaits actual downstream evidence from F3.2, F3.3 and F4 |
| F31-T132 | PASS | missing prerequisites | ScreeningTest.php L418 · closed_boundary |
| F31-T133 | DEFERRED | incomplete assessment handling | No actual assessment workflow available |
| F31-T134 | PASS | no premature completion | ScreeningTest.php L418 · closed_boundary 404 and internal refusal |
| F31-T135 | PASS | no terminal reopening | ScreeningTest.php L476 · cancel_active |
| F31-T136 | PASS | PENDING cancellation | ScreeningTest.php L108 · noon |
| F31-T137 | PASS | active cancellation | ScreeningTest.php L476 · cancel_active |
| F31-T138 | PASS | mandatory reason | ScreeningTest.php L476 · cancel_active |
| F31-T139 | PASS | retained records | ScreeningTest.php L476 · cancel_active retains start, plan and consent |
| F31-T140 | PASS | replay | ScreeningTest.php L476 · cancel_active |
| F31-T141 | PASS | Safe release | ScreeningTest.php L120 · handover |
| F31-T142 | BOUNDED | unsaved-data protection | ScreeningTest.php L120 · handover retains saved revisions. Browser edits in memory are unobservable |
| F31-T143 | PASS | required handover note | ScreeningTest.php L120 · handover rejects invalid reason and verifies saved note |
| F31-T144 | PASS | unauthorized closure | ScreeningTest.php L120 · handover and ScreeningTest.php L298 · scope |
| F31-T145 | PASS | unresolved usage | ScreeningTest.php L120 · handover occupied kiosk cannot close. ScreeningTest.php L505 · unbound_source_resolution resolves an expired source |
| F31-T146 | PASS | noon continuation | ScreeningTest.php L120 · handover |
| F31-T147 | BOUNDED | consultation exclusion | Usage L36–37 restricts kind and appointment. No actual consultation handover test |
| F31-T148 | PASS | logout independence | ScreeningTest.php L177 · withdrawal |
| F31-T149 | PASS | Guest | ScreeningRecoveryTest.php L157 · recovery_guards and ScreeningRecoveryTest.php L120 · context_limit |
| F31-T150 | PASS | Expired session | ScreeningTest.php L273 · expiry |
| F31-T151 | PASS | Wrong role | ScreeningRecoveryTest.php L157 · recovery_guards and ScreeningTest.php L298 · scope |
| F31-T152 | PASS | Real missing CSRF | ScreeningTest.php L314 · strict and ScreeningRecoveryTest.php L157 · recovery_guards |
| F31-T153 | PASS | Real wrong CSRF | ScreeningTest.php L314 · strict and ScreeningRecoveryTest.php L157 · recovery_guards |
| F31-T154 | PASS | Real valid CSRF | ScreeningRecoveryTest.php L157 · recovery_guards successful authenticated POST |
| F31-T155 | PASS | JSON without Accept | ScreeningTest.php L314 · strict via PatientScenario L276–289, default headers omit Accept |
| F31-T156 | PASS | No-store | PatientScenario L285–287 on ScreeningRecoveryTest.php L133 · counter_contention and ScreeningTest.php L314 · strict |
| F31-T157 | PASS | Strict body/IDOR | ScreeningTest.php L314 · strict and ScreeningTest.php L298 · scope |
| F31-T158 | PASS | Shared IP limit | ScreeningRecoveryTest.php L37 · ip_exhaustion and ScreeningRecoveryTest.php L265 · precise_scopes |
| F31-T159 | PASS | actor limit | ScreeningTest.php L448 · mutation_limits, ScreeningTest.php L394 · limits and ScreeningRecoveryTest.php L92 · recovery_actor_limit |
| F31-T160 | PASS | forwarded-IP spoof resistance | ScreeningRecoveryTest.php L37 · ip_exhaustion, ScreeningRecoveryTest.php L105 · recovery_ip_limit and ScreeningRecoveryTest.php L120 · context_limit |
| F31-T161 | PASS | recovery | ScreeningRecoveryTest.php L29 · visit_exhaustion, ScreeningRecoveryTest.php L60 · decline_exhaustion, ScreeningRecoveryTest.php L72 · cancel_exhaustion, ScreeningRecoveryTest.php L80 · handover_exhaustion and ScreeningRecoveryTest.php L265 · precise_scopes, ScreeningRecoveryTest.php L92 · recovery_actor_limit, ScreeningRecoveryTest.php L105 · recovery_ip_limit and ScreeningRecoveryTest.php L120 · context_limit |
| F31-T162 | PASS | PostgreSQL counter contention | ScreeningRecoveryTest.php L133 · counter_contention independent PostgreSQL transaction |
| F31-T163 | PASS | Correct actor | ScreeningTest.php L335 · privacy and ScreeningRecoveryTest.php L289 · authority_changes |
| F31-T164 | PASS | exact resource binding | ScreeningRecoveryTest.php L289 · authority_changes and ScreeningTest.php L145 · decline |
| F31-T165 | PASS | clinical metadata exclusion | ScreeningTest.php L335 · privacy fixed simulation metadata |
| F31-T166 | PASS | no credentials | ScreeningTest.php L335 · privacy and ScreeningRecoveryTest.php L289 · authority_changes verify simulation-only audit metadata. ScreeningAudit L12–25 uses fixed fields |
| F31-T167 | BOUNDED | no complaint retention before consent | ScreeningTest.php L335 · privacy checks session, receipt and symptom rows. Browser storage and infrastructure logs outside test |
| F31-T168 | PASS | safe errors | ScreeningTest.php L314 · strict, ScreeningRaceTest.php L182 · atomic_failure and ScreeningRecoveryTest.php L133 · counter_contention |
| F31-T169 | PASS | Two simultaneous kiosk activations → One legitimate state transition | ScreeningRaceTest.php L246 · concurrent_activation two blocked workers, 200/409 and one activation audit |
| F31-T170 | PASS | Competing occupancy claims → Exactly one open usage | ScreeningRaceTest.php L72 · occupancy 201/409 |
| F31-T171 | PASS | Duplicate Visit creation → One committed Visit | ScreeningRaceTest.php L98 · duplicate concurrent session conflict then manual replay |
| F31-T172 | PASS | Same patient at two kiosks → No incompatible simultaneous screening | ScreeningRaceTest.php L82 · cross_kiosk 200/409 |
| F31-T173 | PASS | Consent withdrawal versus creation → Valid serial outcome | ScreeningRaceTest.php L110 · decision_withdrawal 201/200 and ScreeningRaceTest.php L264 · reverse_withdrawal 409/201 |
| F31-T174 | PASS | Assignment loss during authorization → No stale-authority mutation | ScreeningRaceTest.php L122 · loss assignment deactivated by blocking peer |
| F31-T175 | PASS | Reservation expiry during lock wait → No unauthorized commit | ScreeningRaceTest.php L277 · reservation_deadline observed wait with controlled expiry at 900 seconds |
| F31-T176 | PASS | Failure after reservation transfer → Original occupancy preserved | ScreeningRaceTest.php L163 · transfer_rollback injected exception after destination insert |
| F31-T177 | PASS | Failure after Visit insertion → No orphan Visit or consent | ScreeningRaceTest.php L182 · atomic_failure injected post-insert exception |
| F31-T178 | PASS | Failure during audit insertion → Complete transaction rollback | ScreeningRaceTest.php L306 · audit_insert_rejection deliberately induced PostgreSQL 23505 and ScreeningRaceTest.php L182 · atomic_failure post-write exception |
| F31-T179 | PASS | Loss of serialized session lock → Failure closed and no stale write-back | ScreeningRaceTest.php L212 · session_lock deliberate rollback of separate session transaction |
| F31-T180 | PASS | Bounded row-lock contention → Safe conflict without duplicate write | ScreeningRaceTest.php L144 · timeout actual 3-second timeout, manual recovery |
| F31-T181 | PASS | Response failure after commit → Winner preserved, no automatic replay | ScreeningRaceTest.php L229 · after_commit and ScreeningRecoveryTest.php L222 · uncertain_start injected afterCommit exceptions |
| F31-T182 | PASS | Exact route inventory | Runtime router plus FoundationSecurityGateTest and 105-row fixture |
| F31-T183 | PASS | Role matrix | FoundationSecurityGateTest L175–177 |
| F31-T184 | PASS | CSRF coverage | FoundationSecurityGateTest L178 and ScreeningTest.php L314 · strict |
| F31-T185 | PASS | Placeholder preservation | FoundationSecurityGateTest, HealthProfileVersionTest and ScreeningTest.php L418 · closed_boundary |
| F31-T186 | PASS | Database integrity | DatabaseIntegrityTest and catalog verification |
| F31-T187 | PASS | PHP regression | Full PHPUnit run and baseline case comparison above |
| F31-T188 | PASS | JavaScript regression | Node test runner, all 28 cases |
| F31-T189 | BOUNDED | Assistance independence | ScreeningRecoveryTest.php L37 · ip_exhaustion verifies 501 remains reachable. No assistance dispatch |
| F31-T190 | PASS | separate budgets | ScreeningTest.php L394 · limits and ScreeningRecoveryTest.php L105 · recovery_ip_limit preserve separate capacity at the placeholder |
| F31-T191 | BOUNDED | absence of routine prerequisites | DatabaseIntegrityTest L95 permits a pre-visit fixture. Actual F4 assistance prerequisites remain untested |
| F31-T192 | DEFERRED | future F4 activation | F4 activation outside scope |
| F31-T193 | DEFERRED | W06/W07 volatile retention | Browser memory lifecycle unverified |
| F31-T194 | DEFERRED | decline cleanup | Browser decline cleanup unverified |
| F31-T195 | DEFERRED | rotation | Browser rotation cleanup unverified |
| F31-T196 | DEFERRED | logout | Browser logout cleanup unverified |
| F31-T197 | DEFERRED | patient switching | Browser patient-switch cleanup unverified |
| F31-T198 | DEFERRED | stale browser restoration | Back-forward restoration cleanup unverified |
