# F4.2 EWS assessment engine

The synthetic engine consumes the immutable ews-demo-2 catalog. The F3 screening and measurement graph remains the authority for Visit admission and evidence.

## Guard membership

| Guard | Source | Inputs |
|---|---|---|
| global_red | CF-12 and EWS-36-02/05/07/14/16 and EWS-37-10 | Eligibility of every RED rule |
| danger_signs | EWS-36-03/09 and Table 3.7 | EWS-37-01–06 plus explicitly reported danger context |
| age_or_complaint_red | EWS-36-22 | Age and maternal fever rules EWS-36-19–21 and the complaint/observation RED rules EWS-37-01–06 |
| urgent_trigger | EWS-37-07 | Eligible RED or a explicit operational observation of a need for immediate assistance. An unresolved urgency observation leaves the guard unknown. |

RED eligibility is known true on any eligible RED, known false only once the relevant rules resolve, and otherwise unknown. The guard facts feed YELLOW only. The GREEN gate consumes the completed RED and YELLOW results last.

## Evidence and authority

The Visit evidence adapter reads effective heads through `Attempts::effective()`, validates original unit, event time, provenance and attempt state, and shares `Progress::validPair()`. An incomplete or invalid acquisition suppresses both components for EWS, including legacy acquisitions. Manual records retain their recorder and exhaustion predecessor. The snapshot keeps the original rows and does not use the progress response or display BMI as evaluator input.

The engine stores canonical DOB and sex from the first assessment for that Visit, the frozen health-profile ID and version once the Visit starts, and the latest persisted symptom revision. The Jakarta date of Visit creation applies to early PENDING evidence. The Jakarta start date applies to the routine plan. The record includes the date basis. PENDING has no routine measurement checklist. Demographics and persisted answers supply the catalog facts defined by the adapter. A direct affirmative answer about absence of a prescribed individual oxygen target is separately attributable to that symptom revision. Null oxygen bounds do not supply that answer. Recorded individual bounds take precedence and the individual pathway remains unavailable.

| Authority | Evidence accepted | Scope |
|---|---|---|
| Warga | Canonical symptom, danger and explicit oxygen-target reports | Authorized self-screening symptom revision. A generic severity, general danger report or free text supplies no exact RED operand. |
| Assigned Kader | Resting observation, operational pulse/oxygen/temperature profile suitability, probe setup, temperature method and scale suitability | Exact effective event and acquisition. Profile suitability also binds the profile and symptom evidence listed in the dependency matrix below. |
| Assigned Kader | Observed concern and observed need for immediate assistance | Same Visit, context, profile, symptom revision and set of effective events. A positive observation holds the applicable gate; a negative observation only describes that observation. |
| System | Canonical age, frozen plan and health-profile facts; accepted acquisition status, provenance and rule outcomes | Locked Visit evidence. Unsupported reference and special-profile coverage remain unavailable. |

The Kader route has an explicit observation allowlist. It accepts the expected assessment revision and server-issued evidence scopes plus Boolean observations. It derives the actor from the authenticated web session. No actor, timestamp, color, catalog, clinical reference or special-profile clearance fields are accepted. The stored history retains prior confirmations. A stale request cannot append another revision.

## Lifecycle and persistence

The assessment service runs synchronously under the caller-owned Visit graph, after accepted symptom evidence, routine start, reconciled effective measurements, timeouts, manual recovery or a staff attestation. Device requests authorize only acquisition and receive no EWS result. The assessment service uses the graph already held by its caller, preserving the session/receipt and acquisition/Device ordering before kiosk, patient and Visit locks.

A canonical fingerprint covers the evidence identities, rule release digest, reference basis, profile, plan, symptoms, measurement heads, attempt state and scoped observations. The service compares against the latest revision while the Visit lock is held. Transport retries and assessment processing time do not add revisions. Historical rows are append-only. Each colored local match receives a finding row, including a guarded CF-12 finding. The snapshot retains every rule outcome and its applicability, local match, guard, eligibility and reasons.

Routine evidence, assessment, findings and audit are atomic. When the established F3.3 exhaustion path creates a measurement assistance request, the EWS write uses a savepoint so an assessment failure can leave the existing assistance committed. The same outer transaction records `EWS_REEVALUATION_REQUIRED` and a current read shows unavailable assessment evidence until a later successful revision. Explicit assistance requests are independent of EWS. Failures never synthesize a color, change the catalog or claim dispatch.

## API and browser scope

The existing GET `/api/v1/visits/{visit}/ews` is read-only. The one new route is `POST /api/v1/visits/{visit}/ews/confirmations`. Responses use private, no-store headers. Warga requires active binding for a live result and history proof for revision selection or completed Visits. Kader sees a minimal assigned live projection and current confirmation scopes. Dokter sees assigned result details and the clinical rule trace. Completed Visits are read-only and current authority and consent are rechecked. Cancelled, withdrawn and expired contexts cannot author new assessments.

The browser uses the shared same-origin API transport and session guard. Live results resolve the Visit from the bound context. History uses authorized Visit and revision locators. The active renderer clears prior results before fetching, aborts superseded requests, tests identity and generation and renders using text nodes. URL color and stored mock colors and vitals have no authority. Existing forms for review, telemedicine and emergency dispatch are outside the assessment result path.

## Browser acceptance fixture

The normal P02 OCR and reference rows continue to have `birth_date=null`. The dedicated P02 adult browser fixture uses a distinct canonical identity and explicit synthetic DOB. The harness creates a private temporary application copy, adds only the test subject to the copied trusted catalogs and copied fixture allowlists, and validates the copy under `SeedSafety::testing()`. Runtime checkout fixture files and the pinned EWS evaluator are untouched. No product route or request can activate the fixture. The harness serves the copy over loopback, uses actual WebKit browser sessions, exercises the existing enrollment and login contract, and removes the fixture processes and owned database state for each variant. The adult browser variants qualify the P02 workflow; they do not change the master identity's age evidence.

| Variant | Expected evidence |
|---|---|
| P01 | Existing-patient identity workflow. Siti measurement inputs produce YELLOW, with BP, resting pulse and BMI findings. |
| P02-ORIGINAL | Restricted enrollment preserves null DOB. Start reports AGE_UNKNOWN, Visit stays PENDING, no frozen plan and no GREEN. |
| P02-ADULT-GREEN | Actual enrollment of isolated adult identity, canonical DOB persisted, routine plan frozen, BP 118/76 yields GREEN with complete evidence. |
| P02-ADULT-YELLOW | Separate enrolled Visit at 120/80 yields YELLOW and persists EWS-36-02. |
| P02-ADULT-INCOMPLETE | Missing acquisition, failed oximetry and explicitly unsuitable probe each block GREEN. The confirmation route rejects a forged evidence scope and a submitted aggregate guard fact. |
| P03-EARLY | Exact confirmed danger produces RED before any acquisition. Browser shows immediate assistance guidance. |
| P03-MEASUREMENT | Sugeno measurement inputs exercised in an authorized adult Visit, with temperature exhausted and unavailable. RED and additional guarded findings persist. The test does not assert canonical P03 adult admission. |

F41-02 retains the unresolved age-50 boundary. EWS-37-05 remains not evaluable at that boundary, including when both acute complaint facts are false. Routine admission, unavailable references and special-profile qualifications remain in force. The engine retains `clinical_validation=false`. Doctor review, Visit completion, telemedicine, emergency dispatch and acknowledgment, offline handling and downstream workflow closure are deferred.

## F4.2.3 independent review corrections

### F42-01 · Conflicting danger evidence

The symptom parser continues to accept and store both maps independently. The Visit evidence adapter evaluates a field reported in both maps with three-valued OR. A true observation survives a false or null answer. Two negatives resolve false, and an explicit null beside a negative remains unknown. An omitted map member does not replace its counterpart. A true/false contradiction is stored in `danger_conflicts` with both source-map values, alongside the persisted symptom revision identity. Conflicts in the overlapping vocabulary without a direct catalog operand are recorded too. Unresolved contradictions hold completeness and GREEN. A positive can produce RED only through an applicable pinned rule.

The named `test_over_fifty_danger_answers_survive_conflicts_before_measurement` datasets cover both conflict directions, true/null, null/true, false/null and matching values. They exercise EWS-37-05 for acute chest and abdominal pain in the authorized older adult context. `test_existing_contradictory_symptom_row_is_preserved_on_start` covers a persisted row. The complete-evidence integration test reconfirms a conflicting non-RED symptom revision and verifies neither GREEN nor automatic RED is issued.

### F42-02 · Confirmation dependencies

The shared scope hashes are versioned and canonicalized. Every scope contains the observation name, Visit, screening session and screening consent. Stored historical confirmations keep their original payload. A scope from the earlier format cannot be submitted as current evidence.

| Observation | Additional dependencies |
|---|---|
| Resting state and probe suitability | Exact effective oximetry pair including both event and acquisition identities |
| Pulse-profile suitability | Exact oximetry pair, identity and assessment reference basis, frozen profile and plan, and symptom revision |
| Oxygen-profile suitability | Pulse-profile dependencies plus the interpreted oxygen-target context |
| Temperature method | Exact effective temperature event and acquisition identity |
| Temperature-profile suitability | Exact temperature evidence, identity and reference basis, frozen profile and plan, and symptom revision |
| Scale suitability | Exact effective weight event and acquisition identity |
| Staff concern and observed need for immediate assistance | Identity and reference basis, frozen profile and plan, oxygen-target context, symptom revision and facts, conflicts, all effective event rows, measurement quality and attempt state |

The profile context includes the canonical DOB and sex, Jakarta reference date and basis, profile ID and version, pregnancy, postpartum and neonatal states. Profile-dependent observations are reconfirmed on a symptom revision. An unrelated measurement preserves acquisition-only confirmations. `test_exact_confirmation_evidence_dependencies` names each changed dependency. The integration test submits the old oxygen-profile scope against the new revision, verifies rejection, and shows that the probe scope is unchanged. Kader authority remains limited to observations. Neither this scope nor a Boolean attestation grants clinical clearance.

### F42-03 · Visual and navigation preservation

The Warga templates use the integrated baseline banners, mint panels, heading styles, two-column identity and symptoms structures, profile and guidance cards, measurement stepper and device cards, validation grid, processing stages, result hero and vital cards, and follow-up layout. The original preparation audio control uses the bundled recording. The shared logo points to the existing approved logo file. The identity keypad has been replaced with the trusted handoff and verification controls the backend accepts. The registration presentation leads to guest-only pairing and enrollment, with synthetic verification and account credential panels. The profile card displays unavailable fields explicitly, and its edit control remains disabled.

Symptom inputs and the original consent sheet are two views of a single form. This keeps the draft in the document until the authenticated consent submission, with no browser persistence of draft symptoms. The existing consent page remains available to read. Measurement cards use accepted values and omit incomplete pairs. Validation and processing navigation becomes available after the corresponding server result. The restored result cards display server values and findings. BMI formatting for display does not participate in eligibility. Unavailable review, telemedicine and sync controls retain their context and are disabled.

Identity choice, successful binding, the result's return-to-identification control and actual logout emit the context-cleared event. EWS clears the visible result and invalidates an in-flight request. Measurement reads also discard responses after a newer read or context clear. Page navigation clears in-memory state. The WebKit test delays a real EWS GET response, uses the return-to-identification control, releases the response, and checks that the old result stays cleared. It then exercises navigation and logout.

### F42-04 · Browser verification boundaries

The UI runner submits the real login and history proof forms, canonical identity controls, enrollment and staff pairing forms, screening binding, symptom and consent controls, routine start, measurement attempt buttons, validation, Kader confirmation and result navigation. Browser-hosted read checks and the separate API integration run verify API behavior. Device ingestion and identity handoff or binding-code provisioning remain test-harness operations for the simulated Device and assigned staff. Evidence distinguishes those operations from UI interaction.

For rated variants the rendered values, revision, category and finding IDs are compared with the API and persisted assessment. Each result is also checked with a forged URL color and stored color. The images use synthetic values and omit the Visit locator. The acceptance register distinguishes P02-ORIGINAL from the approved synthetic adult fixture and P03-MEASUREMENT from live admission of the canonical P03 identity. Visit completion, doctor review, telemedicine, emergency dispatch and acknowledgment, and offline handling remain deferred.
## Corrected candidate verification

All seven rendered UI variants and the seven separate browser-hosted API variants passed in WebKit against the isolated PostgreSQL 16 environment. Rated results agreed with the stored assessments. The acceptance register records the bounded identity and downstream qualifications. The suite preserved the existing simulation and clinical validation boundaries.

Focused PHP passed 128 tests, 1,958 assertions. Related PHP passed 104 tests, 16,309 assertions. The final guarded regression passed 651 tests, 33,388 assertions in 08:46.103, retaining all 637 reviewed v1 test identities. JavaScript passed 32 tests, retaining all 31 reviewed v1 identities. PHP lint, Vite build, runtime route security and archive secret scanning passed.

Postflight verified 33 application tables, 367 columns, nine migrations and 108 routes. Residual application records, technical tokens, extra database clients, simulator, timeout and browser-test processes were zero.
