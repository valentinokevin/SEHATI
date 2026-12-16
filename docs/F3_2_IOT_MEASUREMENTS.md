# SEHATI F3.2.2 • Simulated measurement ingestion

Independent source review candidate from main `8f8cfdf9b2402ee3aee2506fd3a57c5ee97e4601` on `feat/f3-2-iot-measurements`. No migration, new application route, client implementation or deployment. F3.1 retains ownership of Visit lifecycle, plan, binding, identity and consent. All examples are synthetic.

## Contract and decisions

### Q32-01 • Authority and admission

`routes/api.php` and `routes/web.php` activate three existing routes. `AuthenticateTechnicalDevice` uses Sanctum with no web fallback, an expiring Device credential bound to its issuing kiosk and explicit measurement ability. The 60-second budgets remain 120 per remote address and 60 per Device across credentials. Technical scopes retain their own keys. `IdentityRateLimit::chargeKey` serializes counters on PostgreSQL, fails closed on contention and allows array storage only under testing. A forwarded header cannot select the charged address. The sync route retains its gateway-only envelope and 501 behavior.

`AuthorizeTechnicalRequest` captures one receipt second and delegates the measurement envelope to `MeasurementInput`. `MeasurementController` returns the result only after the single transaction returns. Each transaction sets a local three-second lock timeout. `Ingestion` locks event then paired acquisition using separate transaction advisory namespaces, then Device, its scoped token and the F3.1 graph. Provision/revoke order is Device before token. Neither the technical writer nor the simulator takes human session or binding locks. The graph path in `Screening/Usage.php` locks kiosk, ordered sessions, ordered users, canonical patient, assignment, calendar, Visit, identity and screening evidence. It checks effective consent, transfer, active issuer, exclusive usage, consumed verification, Visit start evidence and chronology. `VisitCare::operationalPlan` checks the frozen profile owner and version plus every v1 plan field. The new graph entry point requires a transaction and dedicated caller authorization. Normal human operations retain their actor checks.

Only an authorized READY simulated Device at the active kiosk can submit its own data for a current IN_PROGRESS Visit. Issuance scope, token hash, lifetime, abilities and current state are checked in the transaction. Expiry is rechecked after waits. No new admission or unconsumed verification is required when crossing noon. Browser idle expiry alone has no authority over technical ingestion. Revocation, lost assignment, handover, withdrawal, closure or inconsistent evidence prevents subsequent writes and replay. A prior successful event survives withdrawal.

### Q32-02 • Catalog and pairing

`app/Services/Measurement/Catalog.php` supplies the only translation table. A GATEWAY may submit the same parameters as itself. A SCALE cannot submit height.

| Device family | Input | Plan | Unit |
|---|---|---|---|
| BLOOD_PRESSURE | systolic | SBP | mmHg |
| BLOOD_PRESSURE | diastolic | DBP | mmHg |
| PULSE_OXIMETER | spo2 | SPO2 | % |
| PULSE_OXIMETER | pulse | PULSE | bpm |
| THERMOMETER | temperature | TEMPERATURE | °C |
| SCALE | weight | WEIGHT | kg |
| HEIGHT | height | HEIGHT | cm |

POST `/api/v1/iot/measurements` accepts application/json, optionally UTF-8, up to 64 KiB. This shape assumes eligible IDs provisioned by the fixture.

```json
{
  "event_id": "d231d2dd-fa5a-4184-a4e8-3d7df1b13cc1",
  "visit_id": "60b49f5a-ea64-4570-8910-98226419732a",
  "device_id": 17,
  "kiosk_id": 3,
  "acquisition_id": "c43121d2-2ea5-46af-b490-2d70cc8d74fe",
  "parameter": "spo2",
  "unit": "%",
  "value": 98,
  "quality": "VALID",
  "measured_at": "2026-12-14T08:30:00+07:00"
}
```

kiosk_id is optional and must match when present. Pressure and oximetry require distinct event UUIDs and a shared acquisition UUID per pair, in either order. The committed first component reserves the family on that Visit. Validate common Visit, Device, family, source, method and UTC instant before accepting its sibling. Single measurements omit acquisition_id. Never merge separate acquisition attempts.

### Q32-03 and Q32-04 • Evidence and canonicalization

The strict flat parser validates JSON syntax, reads original scalar lexemes, rejects duplicate decoded keys, noncanonical IDs, query input, nested objects, unknown fields, quoted numbers, exponents and ambiguous types. Plain decimal numbers fit NUMERIC(12,4) with at most eight integer digits. Extra fractional zeros are harmless. Nonzero excess precision and overflow fail. Zero has one representation. VALID requires a number and no error. SpO2 above 100 fails. No additional clinical or calibration thresholds apply. Abnormal readings survive. A legitimate failed attempt uses RETRY_REQUIRED, null and exactly one error_code from DEVICE_ERROR, POOR_SIGNAL, CAPTURE_FAILED or INVALID_READING. No free text. Missing means no event. UNAVAILABLE cannot be submitted.

Use an explicit ISO offset through ±14:00 or Z. Accept whole seconds and one to six zero fractional digits. Reject invalid dates, future events and times before opening or Visit start. There is no historical age cutoff. Normalize to UTC seconds. SHA-256 covers the ordered JSON tuple of v1, authorized kiosk and the ordered semantic row in `Ingestion::record` including canonical decimal strings, normalized UUIDs, UTC time and derived simulation provenance. Receipt, credentials and other transient fields stay outside the hash.

### Q32-05 • Idempotency, audit and recovery

The locked Visit serializes all initial attempts including disjoint event UUIDs. A scoped identical replay returns 200 duplicate. A new event returns 201 accepted. The global primary key protects collisions beyond the scoped lookup. Conflicts return generic 409. Authority is checked before disclosing a replay. Each insertion and one DEVICE audit commit together. Audit metadata contains only the simulation flag, with device, measurement and screening correlation in dedicated fields. Database exceptions are handled outside the transaction. Errors omit payload, values and SQL. See [API contract](API_CONTRACT.md) for status codes.

Retransmit unchanged bytes or an equivalent canonical event after uncertain delivery. A different UUID cannot replace even a failed attempt. F3.3 owns explicit retry lineage, up to two additional 30-second attempts after the initial 30-second attempt, exhaustion, assistance and manual fallback. No automatic retries or event mutation here.

### Q32-06 • Active reads

`Progress::read` follows the existing role and resource gates. It checks the serialized durable session, locks the Warga receipt before the graph, checks current role and active authority under lock, then rechecks the session. GET `/api/v1/visits/{visit}/measurements` projects parameter code, quality, canonical unit, decimal string or null, UTC time and simulation flag to a bound self or explicitly assigned active Dokter. Kader with current assignment receives operational progress only. GET `/api/v1/visits/{visit}/validation` excludes Dokter and contains no readings. No child, history or implicit Guardian projection. History retains its separate reauthentication rules. Responses are private and no-store.

`Progress::summarize` uses the validated required and optional lists and reports valid, missing, retry_required, unavailable and incomplete_acquisitions. Both components must be valid and correlated. Ambiguous duplicate parameter histories fail closed pending F3.3. Optional absence alone does not block completion. The current plan requires all seven codes. BMI uses valid same-Visit positive kg and cm values only, dividing weight by squared height in metres. The derived decimal string uses two-place presentation rounding with PHP number_format, separate from exact event storage. There is no independent BMI event, category, age interpretation or medical advice. Completeness never releases a kiosk, finishes a Visit or initiates care.

### Q32-07 • Reproducible loopback demonstration

Run in a dedicated empty local PostgreSQL 16 sehati_test environment with the existing eight migrations already present, approved testing variables exported to child processes, debug off, sync queue, array cache and array session for SeedSafety. Verify actual loopback identity and zero competing clients before starting. No reset or migration is part of this procedure.

1. From the repository root run `php vendor/bin/phpunit --do-not-cache-result tests/Feature/MeasurementSimulatorTest.php` under the approved testing environment. For one run add `--filter duplicate`. The test creates and tears down its own synthetic graph, including consent, confirmation, binding and start. Each dataset uses a fresh Visit.
2. With an independently prepared eligible synthetic Visit in that same environment the underlying command is `php artisan sehati:measure VISIT_UUID GATEWAY_ID SCENARIO RUN`. Supply actual fixture identifiers and a 1–48 character alphanumeric, hyphen or underscore run name. Scenarios are complete, abnormal, missing, missing-height, partial, failure, invalid, duplicate and conflict. Use separate Visits for incompatible demonstrations. UUIDv5 uses Visit, gateway, scenario, run and parameter or family. The measurement time is the Visit start.
3. `SimulateMeasurements` starts an ephemeral 127.0.0.1 PHP child with `Services/Measurement/server.php`, verifies a per-run digest and uses Laravel HTTP with proxies and redirects disabled. The private router restricts path and run, checks SeedSafety independently and boots the real HTTP kernel with database counters. Readiness is internal to this process. No application route is added.
4. Only a two-minute measurement credential is issued through DeviceTokenService under lock. Only statuses and parameter names are printed. The command revokes its own credential and stops its child on normal and controlled failure paths. A hard kill can interrupt finally. In that case isolate the test runner, confirm ownership of any orphan worker, allow credential expiry, verify its exact Device and token ID before guarded revocation, and reconcile only known fixture rows. Never reset history. Test teardown covers only owned fixture scopes.

Frontend owners must integrate durable binding and reauthentication, session expiry, sensitive cache clearing, uncertain delivery, partial and failed states and simulation labels. F4 owns EWS and clinical interpretation. F7 owns sync. Browser, device calibration, production capacity, clinical and real assistance validation are outside this evidence.

## Original verification and historical reconciliation

Final targeted selection included all measurement tests plus TechnicalSecurityTest, FoundationSecurityGateTest and ResourceAuthorizationTest. 76 tests passed with 7,793 assertions. The 36 new cases comprise MeasurementTest (9 / 1,007), MeasurementRaceTest (17 / 1,381), MeasurementSimulatorTest (9 / 706) and MeasurementProgressTest (1 / 10). The other 40 cases contributed 4,689 assertions.

Legacy scoped sensor or gateway calls used to expect 501 even with no consented F3.1 transfer. TechnicalSecurityTest now supplies pair UUIDs, distinguishes 403 ineligible scope from 422 invalid quality, retains both IP and Device budgets, and preserves the timezone cases. FoundationSecurityGateTest checks mixed human cookies and bearer denial without clinical writes. ResourceAuthorizationTest requires 401 on the two active reads with an array-only session. Other placeholders retain their 501 expectations. Positive counterparts use committed F3.1 scenarios in MeasurementTest, including three PostgreSQL time zones and real encrypted database-backed web sessions.

ScreeningContention extracts the existing ScreeningRaceTest barrier. Each screening_worker boots a separate kernel, verifies testing isolation and receives transient credentials through stdin. A peer holds a selected row until pg_blocking_pids confirms each worker is waiting. Committed rows and audit counts are inspected after release. Authority-loss cases commit fixture changes through the locking peer. The counter and timeout tests hold independent locks. Atomicity separately injects a duplicate fixture audit primary key at the insert boundary, throws after audit insertion and throws after commit. These are controlled failures, not an actual network outage. PatientScenario deletes owned rows and technical counter keys after each committed fixture. No global reset.

The nine simulator datasets executed 11 Artisan invocations in the targeted selection. The complete, abnormal, missing, missing-height, partial and failure scenarios commit 7, 7, 6, 6, 1 and 1 events respectively. Invalid returns 422 with zero events. Duplicate and conflict each persist one. The duplicate run repeats successfully and a distinct namespace intentionally fails on the already occupied slot. Each invocation compares the exact credential ID inventory before and after.

## Acceptance register

Each evidence abbreviation resolves to a method under tests/Feature with the prefix `test_` restored. M denotes MeasurementTest, R MeasurementRaceTest, S MeasurementSimulatorTest and T TechnicalSecurityTest. U denotes tests/Unit/MeasurementProgressTest. Words after the method identify applicable datasets. All PASS results are scoped to synthetic backend behavior. F3.2 review owns residual backend test gaps. The browser scenario belongs to the frontend owner.

| ID | Expected behavior | Disposition | Evidence | Observation or limit |
|---|---|---|---|---|
| F32-T001 | Missing or malformed bearer denied | PASS | T.missing_malformed_and_invalid_bearers_fail_closed | 401 before body handling |
| F32-T002 | Expired, permanent, overlong or revoked credential denied | PASS | T.expired_missing_and_overlong_expiry_are_rejected, T.revocation_is_device_scoped_and_replay_is_rejected | No successful replay |
| F32-T003 | Human cookie or human bearer cannot authorize Device | PASS | T.human_session_and_human_tokens_cannot_access_technical_endpoints | Human and technical principals stay separate |
| F32-T004 | Only explicit allowed abilities | PASS | T.ability_whitelist_and_gateway_only_sync | No wildcard or sync-only write |
| F32-T005 | Eligible mapped sensor commits | PASS | M.four_devices | Four sensor categories through real middleware |
| F32-T006 | Reject Device or kiosk spoofing | PASS | M.scope | 403 with valid credential |
| F32-T007 | Cross-kiosk isolation | PASS | MeasurementReviewTest::test_two_active_workflows | Two eligible adult synthetic workflows, own-Visit positive controls and concurrent acquisition isolation. Reassigned Device retains prior provenance and requires new credential. |
| F32-T008 | Unauthorized Device or inactive kiosk denied | PASS | T.device_status_kiosk_status_and_reassignment_are_rechecked, R.authority | Includes locked deauthorization |
| F32-T009 | Credential invalid after reassignment | PASS | MeasurementReviewTest::test_two_active_workflows | Two eligible adult synthetic workflows, own-Visit positive controls and concurrent acquisition isolation. Reassigned Device retains prior provenance and requires new credential. |
| F32-T010 | Gateway acts as itself | PASS | M.complete, M.four_devices | Includes HEIGHT and wrong principal rejection |
| F32-T011 | PENDING Visit blocked | PASS | M.scope | 403 before start |
| F32-T012 | Authorized started Visit accepted | PASS | M.complete | Seven committed initial components |
| F32-T013 | Missing or inconsistent usage blocked | BOUNDED | M.scope, T.cross_resource_and_closed_screening_session_are_denied | Missing locator, closed usage and missing transfer tested. Not every inconsistent graph injected |
| F32-T014 | Missing or substituted screening consent blocked | PASS | MeasurementReviewTest::test_missing_consent_and_future_times | Screening consent removed and restored with existing constraints enabled. Zero additional events or audits on denial. |
| F32-T015 | Identity revocation blocks ingestion | PASS | M.scope | Controlled persisted revocation |
| F32-T016 | Screening withdrawal blocks delivery and replay | PASS | M.replay, R.release | Accepted evidence retained |
| F32-T017 | Cancellation, closure and handover block delivery | BOUNDED | R.release, T.cross_resource_and_closed_screening_session_are_denied | Cancellation and handover both orders. No live completed-Visit workflow in F3.1 |
| F32-T018 | Unsupported frozen plan fails closed | PASS | M.scope | Changed version blocks submit and validation |
| F32-T019 | Active screening continues past noon | PASS | M.noon | Controlled clock moves from 08:30 to 12:30 WIB |
| F32-T020 | Technical delivery independent of browser expiry | BOUNDED | M.noon | Idle expiry and unchanged binding proven. Logout and rotation not separately raced |
| F32-T021 | Blood pressure translation | PASS | M.four_devices, M.complete | Both mmHg components |
| F32-T022 | Oximetry translation | PASS | M.complete | Sensor pulse then saturation |
| F32-T023 | Temperature translation | PASS | M.four_devices | THERMOMETER °C |
| F32-T024 | Weight translation | PASS | M.four_devices | SCALE kg |
| F32-T025 | Height translation | PASS | M.four_devices | Gateway cm, SCALE rejected |
| F32-T026 | Invalid parameter or unit | PASS | M.strict | 422 before insertion |
| F32-T027 | Strict JSON and unique decoded keys | PASS | M.strict, T.measurement_envelope_validates_body_units_time_and_quality | Includes escaped duplicate and query substitution |
| F32-T028 | Exact precision and range | PASS | M.strict | Excess precision, exponent, overflow and largest positive decimal |
| F32-T029 | Structurally valid abnormal reading | PASS | M.complete, S.loopback abnormal | 210.0000 retained |
| F32-T030 | Impossible VALID SpO2 | PASS | M.strict, S.loopback invalid | 422 and no insertion |
| F32-T031 | Null VALID value | PASS | M.strict | 422 |
| F32-T032 | Device failure remains an attempt | PASS | S.loopback failure | DEVICE_ERROR stored |
| F32-T033 | Poor signal retains null | PASS | M.pair_failure | POOR_SIGNAL and RETRY_REQUIRED |
| F32-T034 | Missing required readings stay incomplete | PASS | S.loopback missing, M.complete | Weight or height missing |
| F32-T035 | Reject premature UNAVAILABLE | PASS | M.strict, U.optional_and_bmi | 422 on write, existing unavailable represented in projection unit test |
| F32-T036 | Eligible BMI presentation | PASS | M.complete | 63 kg and 170 cm yield 21.80 |
| F32-T037 | Correlated pressure components | PASS | M.complete, R.serialize pair | Both arrival orders |
| F32-T038 | Correlated oximeter components | PASS | M.complete, M.pair_failure | Shared Device, UUID and instant |
| F32-T039 | Partial acquisition incomplete | PASS | M.pair_failure, S.loopback partial | Explicit family flag |
| F32-T040 | Reject cross-Visit, Device, family or time mismatch | PASS | MeasurementReviewTest::test_two_active_workflows | Two eligible adult synthetic workflows, own-Visit positive controls and concurrent acquisition isolation. Reassigned Device retains prior provenance and requires new credential. |
| F32-T041 | Identical event is idempotent | PASS | M.replay | One event and one DEVICE audit |
| F32-T042 | Changed event conflicts | PASS | M.replay | 409, original preserved |
| F32-T043 | Equivalent numeric and offset representations | PASS | M.replay, M.database_zones | 36.5 and 36.5000, UTC zero fraction and three PostgreSQL zones |
| F32-T044 | No unauthorized replay acknowledgment | PASS | M.replay, R.release | 403 after withdrawal |
| F32-T045 | Out-of-order eligible delivery | PASS | M.noon | Earlier weight accepted after later height |
| F32-T046 | Immutability and lineage | PASS | M.replay | prior_event_id rejected, initial value unchanged |
| F32-T047 | Concurrent identical UUID | PASS | R.serialize same | 201 and 200, one audit |
| F32-T048 | Concurrent conflicting UUID | PASS | R.serialize conflict | 201 and 409 |
| F32-T049 | Concurrent different parameters | PASS | R.serialize different | Two 201 responses |
| F32-T050 | Concurrent paired arrivals and competing membership | PASS | R.serialize pair and competing | 201 then 201 for siblings, 409 for competing acquisition |
| F32-T051 | Withdrawal versus ingestion | PASS | R.release withdraw first and last | 200 then 409 or 201 then 200 |
| F32-T052 | Cancellation and handover versus ingestion | PASS | R.release cancel and handover | Both serialization orders and no late replay |
| F32-T053 | Revoked credential or lost Device or assignment | PASS | R.authority | Committed peer changes while writer waits |
| F32-T054 | Atomic audit rollback | PASS | R.atomicity | Injected PostgreSQL 23505 and exception after insert, both leave zero |
| F32-T055 | Lost response after commit | PASS | R.atomicity | Injected exception then 200 with one event and one audit |
| F32-T056 | Rate counter contention and lock timeout | PASS | R.counter_and_lock_timeout, T.rate_limit_is_shared_per_device_not_per_token | 503 on busy counter, 409 on row timeout, then 201 |
| F32-T057 | Deterministic HTTP simulation | PASS | S.loopback | Nine scenarios including same-run repeat and distinct run |
| F32-T058 | Scoped simulator and credential hygiene | BOUNDED | S.loopback, SimulateMeasurements::handle | Allowlisted output and token inventory checked. Forced kill and hostile redirect infrastructure not exercised |
| F32-T059 | Authorized human retrieval and revocation | PASS | M.projections, R.read_revocation, M.replay | Bound Warga, assigned Kader, explicit Dokter and denials. No positive child authority exists |
| F32-T060 | Plan-derived progress | PASS | M.complete, U.optional_and_bmi | Live required plan plus unit-only optional and unavailable states |
| F32-T061 | Minimal audit and private errors | PASS | M.replay, M.strict, R.atomicity, MeasurementScenario::submit | Metadata and no-store checked, CANARY omitted |
| F32-T062 | Historical regression | PASS | Full suite reconciliation below | Exact historical case names including datasets |
| F32-T063 | No downstream transition | PASS | M.complete | Visit remains active, kiosk occupied, no EWS, assistance, appointment or sync |
| F32-T064 | Browser interaction | DEFERRED | Frontend integration owner | Needs actual browser evidence across rotation, status rendering and cache clearing |
| F32-T065 | New UUID cannot replace initial parameter | PASS | M.replay, M.pair_failure, R.serialize replacement | Sequential and concurrent rejection |
| F32-T066 | Legitimate second component survives first commit | PASS | M.complete, M.pair_failure | Either order |
| F32-T067 | Failed component prevents valid pair | PASS | M.pair_failure | Incomplete oximetry family, no replacement |
| F32-T068 | Four primary categories without HEIGHT | PASS | M.four_devices | Six valid readings incomplete until gateway HEIGHT |
| F32-T069 | Revoke simulator credential after failure | PASS | S.loopback duplicate | Different namespace on occupied slot returns 409 and exit 1 with unchanged token inventory |
| F32-T070 | BMI requires same-Visit valid inputs | PASS | U.optional_and_bmi, M.complete | No cross-Visit or failed input calculation, seven events only and no classification |

**70 scenarios** • 65 PASS, 4 BOUNDED, 1 DEFERRED, 0 FAIL.

## Original archive verification

- PHP 8.4.28, PHPUnit 12.5.48, full local run 08:13.590. 510 tests and 29,619 assertions, zero failures, errors, risky tests or skips. All 474 historical class, method and dataset identities were present with 26,515 assertions. The additional 36 cases contributed 3,104 assertions. All 76 targeted cases had identical assertion counts in the full run. The unchanged GuardianHttpTest cancellation versus completion race has different assertion counts for its permitted outcomes. Historical assertion totals are not fixed.
- Node 22.24.0 ran 28 JavaScript tests with 28 passes and no failures, skips, cancellations or TODOs. Vite production build passed in a fresh external directory. No tracked build output changed.
- Runtime comparison against the unchanged fixture found exactly 105 application routes. PostgreSQL 16.16 on loopback, public schema, sehati_test, 32 application tables plus migrations, 354 application columns, eight migration records matching source, zero application rows including credentials, zero other clients. No simulator process remained.
- All 25 PHP candidate files passed lint and matched hashes recorded before the final targeted and full runs. The preliminary full-content redacted Gitleaks check found zero findings. Packaging repeats this check for final candidate bytes and review supplements. The archive guide lists all files, changes and unchanged dependencies.
- Decision for F3.2.2 only is PASS WITH QUALIFICATIONS — READY FOR INDEPENDENT SOURCE REVIEW. No publication, integration, live hardware, clinical or production approval.

## Independent review corrections

R32-01 explicitly catches the global Throwable interface in the actual simulator router. MeasurementSimulatorTest::test_router_exception starts that router with a child-only debug configuration rejected by SeedSafety before readiness. It checks 503 with an empty body, unchanged credential inventory and stopped child process. There is no HTTP fault switch.

R32-02 adds MeasurementReviewTest. P02 has no birth date in the application catalog. The test copies the synthetic catalog into a private temporary directory, supplies an adult birth date consistently in OCR, reference and its owned patient row, and uses the standard F3.1 HTTP workflow for two patients at two kiosks. Only the CLI testing worker accepts this temporary catalog path. Canonical JSON and actual database guards remain enforced. Temporary catalogs are removed during teardown. Production catalogs and migrations remain unchanged.

Both workflows first commit temperature through their own Device. Cross-kiosk attempts leave exactly two measurements and two ingestion audits. Independently connected workers contend on the existing barrier for a shared acquisition, returning 201 and 403 with exactly one acquisition owner and three total measurements/audits. Reassignment rejects the old credential, accepts a newly provisioned credential at the second eligible Visit, preserves previous rows byte-for-byte and leaves four measurements/audits.

The second test starts with a successful event, removes only the fixture screening consent, verifies denial with no new event/audit, then restores it. Future usage opening and future Visit start are tested separately with state restoration. The legitimate event then commits. Existing consent-substitution coverage is retained.

F32-T007, T009, T014 and T040 now PASS under these isolated synthetic conditions. Remaining BOUNDED IDs are T013, T017, T020 and T058. T064 remains DEFERRED for actual browser evidence.

The correction's targeted run passed 45 tests and 3,357 assertions with zero failures, errors or skips. It includes both new workflow tests, the actual-router exception test, all simulator scenarios and the existing measurement and screening race groups. The original 28 JavaScript passes and Vite build are reused because resources, scripts and dependency manifests are unchanged. Original executable evidence is retained above as historical evidence. The corrected files require the new full run recorded below.

## Corrected full regression verification

- Execution: 16 December 2026, 15:03:01 to 15:11:07
  local workstation time. PHP 8.4.28 and PHPUnit 12.5.48.
  PHPUnit elapsed time 08:05.330.
- Full PHP regression: 513 tests and 29,873 assertions.
  Exit code 0; zero failures, errors or skipped tests.
  JUnit and console totals agree.
- Corrected targeted execution: 45 tests and 3,357
  assertions, as recorded during the correction.
  The final full-suite selected evidence contains
  79 cases and 8,046 assertions.
  All 76 original selected case identities are retained.
- Database preflight and postflight passed SeedSafety.
  Both reported 33 physical tables, comprising 32
  application tables and one migration metadata table,
  eight migration records and zero residual application rows.
- All 28 candidate source hashes remained unchanged
  throughout the recovered full PHP regression.
  Only this verification documentation was subsequently
  extended during final packaging.
- Original archive preserved with SHA-256:
  `ba92689f9dcbf6c7f49451005f49587b479ed1e525a716feda7675c7f7b53b6a`.
- JavaScript: 28/28 passes and successful Vite build
  retained from the original execution. These were not
  rerun during recovery. Frontend inputs and dependency
  manifests remain unchanged.
- Final register: 70 scenarios, 65 PASS, 4 BOUNDED,
  1 DEFERRED and 0 FAIL. BOUNDED: T013, T017, T020,
  T058. DEFERRED: T064.
- The recovered run reconciles the original selected
  case identities, not a fresh comparison against the
  complete historical 474-case baseline JUnit artifact.
- Decision: PASS WITH QUALIFICATIONS — READY FOR
  INDEPENDENT SOURCE REVIEW. No integration, publication,
  live hardware, clinical or production approval.
