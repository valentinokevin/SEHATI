# SEHATI — Database Architecture & ERD

**Checkpoint:** F1.1.2 | **Status:** F1.1.2 accepted; F1.1.4 consolidated review copy, not implemented\
**Baseline:** `39fd87214bd5fc91483d8865463d129edf83dcf8`\
**Master:** `SEHATI_MASTER.md`, blob `ffa04408f09111546db6fd6e48dc4c78c8a0af6e`, §§10–28, 32–34, 37–38, 41 (PD-01–29), 46–49.\
**Scope:** 32 application tables (10 existing, 22 proposed), excluding Laravel `migrations`. Synthetic academic demonstration only. No clinical validation, real identity, or real external integration. Gate F0 remains open; owner has deferred collaboration work. This draft does not change repository, source code, API contract or database.

## 1. Entity inventory and primary keys

| # | Entity | Proposed primary key | State | Responsibility |
|---:|---|---|---|---|
| 1 | users | bigint id | Existing | Human account, role |
| 2 | password_reset_tokens | string email | Existing | Laravel reset infrastructure |
| 3 | sessions | string id | Existing | Auth session, not clinical session |
| 4 | cache | string key | Existing | Laravel cache |
| 5 | cache_locks | string key | Existing | Laravel cache locks; not booking protection |
| 6 | personal_access_tokens | bigint id | Existing | Sanctum token infrastructure |
| 7 | patient_profiles | UUID id | Existing | Independent patient identity |
| 8 | identity_verifications | UUID id | New | Staged mock verification |
| 9 | patient_guardians | bigint id | New | Verified guardian relationship |
| 10 | patient_health_profiles | bigint id | New | Versioned health context |
| 11 | kiosks | bigint id | Existing | Kiosk/location/status |
| 12 | kader_assignments | bigint id | Existing | Kader location assignment |
| 13 | devices | bigint id | New | Technical principal, device readiness |
| 14 | kiosk_sessions | UUID id | New | Physical occupancy, handover history |
| 15 | visits | UUID id | Existing | Screening encounter |
| 16 | consents | UUID id | New | Purpose-specific staged consent |
| 17 | visit_symptoms | bigint id | New | Versioned symptom observations |
| 18 | measurements | UUID id (event ID) | New | Immutable parameter event |
| 19 | ews_assessments | UUID id | New | Immutable assessment and context snapshot |
| 20 | ews_findings | bigint id | New | Rule-specific findings |
| 21 | assistance_requests | UUID id (event ID) | New | Help and resolution; visit optional |
| 22 | doctor_profiles | bigint user_id | New | Shared PK with doctor user |
| 23 | kiosk_service_days | bigint id | New | Explicit kiosk service date and closure |
| 24 | doctor_availability_slots | bigint id | New | Explicit doctor slot (UTC) |
| 25 | appointments | UUID id | New | Reservation and lifecycle |
| 26 | consultation_records | bigint id | New | Versioned simulated consultation records |
| 27 | doctor_reviews | UUID id | New | Doctor review and revisions |
| 28 | prescriptions | UUID id | New | Explicit doctor-issued synthetic prescription |
| 29 | prescription_items | bigint id | New | Prescription line items |
| 30 | referrals | UUID id | New | Doctor-directed simulated referral |
| 31 | synchronization_records | UUID id (event ID) | New | Idempotent event and distinct mock RME state |
| 32 | audit_logs | bigint id | New | Minimal actor/action/resource trail |

Existing PKs and FKs are preserved. Names of proposed FK columns are design proposals; precise SQL types, sizes, defaults and indexes are F1.1.3. UUID is not authorization. New domain records use timestamps with timezone for events; existing timezone-less timestamps must be interpreted consistently as UTC; any conversion requires explicit review.

## 2. ERD conventions

`||` = exactly one, `o|` = zero or one, `o{` = zero or many. Relationship lines express logical cardinality; actual nullable/required FK and composite invariants are specified below. The four diagrams overlap intentionally on shared entities. No table is duplicated physically. Solid Mermaid lines are reserved for the identifying shared doctor PK; dashed lines are non-identifying. Infrastructure associations explicitly marked logical or morph are not new physical FKs. Secondary actor relationships are included in the relationship register rather than repeated in every diagram.

### 2.1 Accounts, patient identity and authorization

```mermaid
erDiagram
    USERS o|..o| PATIENT_PROFILES : owns
    USERS ||--o| DOCTOR_PROFILES : owns
    USERS ||..o{ KADER_ASSIGNMENTS : assigned
    KIOSKS ||..o{ KADER_ASSIGNMENTS : covers
    USERS ||..o{ PATIENT_GUARDIANS : guardian
    PATIENT_PROFILES ||..o{ PATIENT_GUARDIANS : child
    USERS ||..o{ PATIENT_GUARDIANS : verifies
    CONSENTS ||..o{ PATIENT_GUARDIANS : authorizes
    PATIENT_PROFILES ||..o{ PATIENT_HEALTH_PROFILES : versions
    USERS ||..o{ PATIENT_HEALTH_PROFILES : records
    PATIENT_PROFILES o|..o{ IDENTITY_VERIFICATIONS : matched
    USERS ||..o{ IDENTITY_VERIFICATIONS : initiates
    KIOSK_SESSIONS ||..o{ IDENTITY_VERIFICATIONS : context
    CONSENTS ||..o{ IDENTITY_VERIFICATIONS : authorizes
```

### 2.2 Kiosk, screening, measurement, EWS and assistance

```mermaid
erDiagram
    KIOSKS ||..o{ DEVICES : contains
    KIOSKS ||..o{ KIOSK_SESSIONS : hosts
    USERS ||..o{ KIOSK_SESSIONS : opens
    PATIENT_PROFILES o|..o{ KIOSK_SESSIONS : identified
    VISITS o|..o{ KIOSK_SESSIONS : associated
    APPOINTMENTS o|..o{ KIOSK_SESSIONS : consultation
    PATIENT_PROFILES ||..o{ VISITS : has
    KIOSKS ||..o{ VISITS : screening_location
    DOCTOR_PROFILES o|..o{ VISITS : assigned
    PATIENT_HEALTH_PROFILES o|..o{ VISITS : context_version
    KIOSK_SESSIONS ||..o{ CONSENTS : records
    USERS ||..o{ CONSENTS : actor
    USERS o|..o{ CONSENTS : consenter
    PATIENT_PROFILES o|..o{ CONSENTS : subject
    VISITS o|..o{ CONSENTS : linked_after_start
    VISITS ||..o{ VISIT_SYMPTOMS : records
    USERS ||..o{ VISIT_SYMPTOMS : enters
    VISITS ||..o{ MEASUREMENTS : contains
    DEVICES o|..o{ MEASUREMENTS : source
    USERS o|..o{ MEASUREMENTS : manual_actor
    MEASUREMENTS o|..o{ MEASUREMENTS : prior_event
    VISITS ||..o{ EWS_ASSESSMENTS : evaluates
    EWS_ASSESSMENTS ||..o{ EWS_FINDINGS : explains
    KIOSKS ||..o{ ASSISTANCE_REQUESTS : location
    KIOSK_SESSIONS o|..o{ ASSISTANCE_REQUESTS : context
    VISITS o|..o{ ASSISTANCE_REQUESTS : links
```

### 2.3 Availability, booking and clinical services

```mermaid
erDiagram
    KIOSKS ||..o{ KIOSK_SERVICE_DAYS : calendar
    DOCTOR_PROFILES ||..o{ DOCTOR_AVAILABILITY_SLOTS : calendar
    DOCTOR_AVAILABILITY_SLOTS ||..o{ APPOINTMENTS : reserves
    KIOSK_SERVICE_DAYS ||..o{ APPOINTMENTS : service_date
    DOCTOR_PROFILES ||..o{ APPOINTMENTS : serves
    KIOSKS ||..o{ APPOINTMENTS : hosts
    PATIENT_PROFILES ||..o{ APPOINTMENTS : attends
    VISITS ||..o{ APPOINTMENTS : schedules
    APPOINTMENTS ||..o{ CONSULTATION_RECORDS : documents
    DOCTOR_PROFILES ||..o{ CONSULTATION_RECORDS : authors
    VISITS ||..o{ DOCTOR_REVIEWS : reviewed
    DOCTOR_PROFILES ||..o{ DOCTOR_REVIEWS : authors
    DOCTOR_REVIEWS o|..o{ DOCTOR_REVIEWS : prior_revision
    VISITS ||..o{ PRESCRIPTIONS : records
    DOCTOR_REVIEWS ||..o{ PRESCRIPTIONS : supports
    DOCTOR_PROFILES ||..o{ PRESCRIPTIONS : issues
    PRESCRIPTIONS o|..o{ PRESCRIPTIONS : prior_version
    PRESCRIPTIONS ||..o{ PRESCRIPTION_ITEMS : contains
    VISITS ||..o{ REFERRALS : records
    DOCTOR_PROFILES ||..o{ REFERRALS : authors
    DOCTOR_REVIEWS o|..o{ REFERRALS : supports
```

### 2.4 Infrastructure, synchronization and auditing

```mermaid
erDiagram
    USERS o|..o{ SESSIONS : logical_session_user
    USERS o|..o| PASSWORD_RESET_TOKENS : logical_email
    USERS o|..o{ PERSONAL_ACCESS_TOKENS : existing_morph
    DEVICES o|..o{ PERSONAL_ACCESS_TOKENS : proposed_morph
    VISITS ||..o{ SYNCHRONIZATION_RECORDS : tracks
    DEVICES o|..o{ SYNCHRONIZATION_RECORDS : sender
    USERS o|..o{ AUDIT_LOGS : human_actor
    DEVICES o|..o{ AUDIT_LOGS : technical_actor
    CACHE {
        string key PK
    }
    CACHE_LOCKS {
        string key PK
    }
```

The existing Sanctum morph is not a physical FK and does not grant humans technical endpoint access. Only authorized Device principals with required abilities and resource scope may access the technical APIs after F1.3. Device uses bigint to remain compatible with existing morph column. Audit actors may be human, device, or system; enforce coherent actor fields. Target reference is typed and not a polymorphic physical FK; do not cascade audit deletion. Cache and cache_locks are independent infrastructure.

## 3. Relationship register (child → parent)

All new domain FKs default to restrictive deletion, unless separately approved. N = mandatory parent FK; Y = nullable parent FK. Historical audit actor links are nullable for system events; actor-type consistency remains required. Relation labels in the ERD do not authorize access. The following is the planned physical relationship inventory; secondary actor columns may be refined in F1.1.3.

| Child | FK / logical reference | Parent | Nullable | Integrity or purpose |
|---|---|---|---|---|
| patient_profiles | user_id | users.id | Y | Existing unique; child patient may have no account |
| doctor_profiles | user_id | users.id | N | Shared bigint PK; DOKTER only |
| kader_assignments | user_id | users.id | N | Existing; KADER only |
| kader_assignments | kiosk_id | kiosks.id | N | Existing unique pair |
| patient_guardians | patient_profile_id | patient_profiles.id | N | Child identity |
| patient_guardians | guardian_user_id | users.id | N | WARGA authenticated |
| patient_guardians | verified_by_user_id | users.id | N | Authorized KADER; verified row only; pending context staged outside grants |
| patient_guardians | consent_id | consents.id | N | Guardian scope, same subject and actor/context validated |
| patient_health_profiles | patient_profile_id | patient_profiles.id | N | Unique patient + version |
| patient_health_profiles | recorded_by_user_id | users.id | N | Authorized author |
| identity_verifications | patient_profile_id | patient_profiles.id | Y | No match/new patient initially |
| identity_verifications | actor_user_id | users.id | N | WARGA/KADER in authorized context |
| identity_verifications | kiosk_session_id | kiosk_sessions.id | N | Scope and expiration |
| identity_verifications | consent_id | consents.id | N | Identity purpose, accepted before provider call; same session |
| devices | kiosk_id | kiosks.id | N | Unique device code; scoped token |
| kiosk_sessions | kiosk_id | kiosks.id | N | At most one open usage session per kiosk |
| kiosk_sessions | opened_by_user_id | users.id | N | Authorized actor for usage |
| kiosk_sessions | closed_by_user_id | users.id | Y | Closure/handover actor |
| kiosk_sessions | patient_profile_id | patient_profiles.id | Y | Identified later; no fictitious identity |
| kiosk_sessions | visit_id | visits.id | Y | Routine visit attached atomically; consultation may refer to same visit |
| kiosk_sessions | appointment_id | appointments.id | Y | Mandatory for consultation, null for screening |
| visits | patient_profile_id | patient_profiles.id | N | Existing FK; immutable patient link after start |
| visits | kiosk_id | kiosks.id | N | Existing screening location |
| visits | doctor_user_id | users.id + doctor_profiles.user_id | Y | Existing user FK retained; additional profile FK proposed; assignment nullable |
| visits | patient_health_profile_id | patient_health_profiles.id | Y | Selected context version; same patient, required if applicable before start |
| consents | kiosk_session_id | kiosk_sessions.id | N | Staged scope |
| consents | actor_user_id | users.id | N | WARGA or authorized KADER recording consent; distinguish subject/consenter |
| consents | consenter_user_id | users.id | Y | DD-01 accepted: actual consenting account, capacity and scope enforced by service |
| consents | patient_profile_id | patient_profiles.id | Y | Unknown before identity verification |
| consents | visit_id | visits.id | Y | Required for accepted routine consent at start; may be null while staged |
| visit_symptoms | visit_id | visits.id | N | No routine permanent storage before consent |
| visit_symptoms | recorded_by_user_id | users.id | N | Scoped author |
| measurements | visit_id | visits.id | N | Event belongs to one visit |
| measurements | device_id | devices.id | Y | Required for device-origin events |
| measurements | recorded_by_user_id | users.id | Y | Required for manual actor; source-specific validation |
| measurements | prior_event_id | measurements.id | Y | Same visit/parameter; no overwrite or cycle |
| ews_assessments | visit_id | visits.id | N | Unique visit + revision; versioned snapshot |
| ews_findings | ews_assessment_id | ews_assessments.id | N | Rule ID and evidence snapshot |
| assistance_requests | kiosk_id | kiosks.id | N | Works before patient/visit exists |
| assistance_requests | kiosk_session_id | kiosk_sessions.id | Y | Same kiosk when present |
| assistance_requests | visit_id | visits.id | Y | If present must match context; consultation kiosk may differ from original screening kiosk |
| assistance_requests | requested_by_user_id | users.id | Y | Authorized user or service request |
| assistance_requests | acknowledged_by_user_id | users.id | Y | Scoped KADER/DOKTER |
| assistance_requests | resolved_by_user_id | users.id | Y | Scoped KADER/DOKTER |
| kiosk_service_days | kiosk_id | kiosks.id | N | Unique kiosk + service_date |
| doctor_availability_slots | doctor_user_id | doctor_profiles.user_id | N | Unique doctor + UTC start |
| appointments | visit_id | visits.id | N | Composite with patient ID ensures same patient |
| appointments | patient_profile_id | patient_profiles.id | N | Copied only for reservation constraint, not another identity source |
| appointments | kiosk_id | kiosks.id | N | Actual consultation kiosk |
| appointments | doctor_user_id | doctor_profiles.user_id | N | Doctor of this booking, immutable historical attribution |
| appointments | availability_slot_id | doctor_availability_slots.id | N | Composite FK binds doctor and start_at |
| appointments | kiosk_id + service_date | kiosk_service_days.(kiosk_id,service_date) | N | Local WIB date matches actual slot; service enabled |
| appointments | booked_by_user_id | users.id | N | Scoped booking actor |
| appointments | cancelled_by_user_id | users.id | Y | Reason/time mandatory when cancelled |
| consultation_records | appointment_id | appointments.id | N | Multiple revisions allowed |
| consultation_records | doctor_user_id | doctor_profiles.user_id | N | Same doctor as appointment |
| doctor_reviews | visit_id | visits.id | N | Assigned doctor at creation, history kept |
| doctor_reviews | doctor_user_id | doctor_profiles.user_id | N | Author, not inferred from current assignment |
| doctor_reviews | prior_review_id | doctor_reviews.id | Y | Same visit, new revision |
| prescriptions | visit_id | visits.id | N | Same visit as supporting review |
| prescriptions | doctor_review_id | doctor_reviews.id | N | Review required before issue |
| prescriptions | doctor_user_id | doctor_profiles.user_id | N | Explicit author/issuer; same scoped review at issue |
| prescriptions | prior_prescription_id | prescriptions.id | Y | Same visit, revision lineage |
| prescription_items | prescription_id | prescriptions.id | N | Unique prescription + line number |
| referrals | visit_id | visits.id | N | Scoped record |
| referrals | doctor_user_id | doctor_profiles.user_id | N | Doctor author |
| referrals | doctor_review_id | doctor_reviews.id | Y | Same visit and authorized context, if linked |
| synchronization_records | visit_id | visits.id | N | Existing sync contract requires visit; pre-visit help uses separate flow |
| synchronization_records | device_id | devices.id | Y | Required for technical ingestion; service records may be internal |
| audit_logs | actor_user_id | users.id | Y | Exclusive human/device/system actor type |
| audit_logs | actor_device_id | devices.id | Y | Exclusive human/device/system actor type |
| sessions | user_id | users.id | Y | Existing logical indexed association, no FK change proposed |
| password_reset_tokens | email | users.email | N | Existing logical association, no FK change proposed |
| personal_access_tokens | tokenable_type + tokenable_id | users or devices | N | Existing polymorphic relation; enforce technical type/ability in application |

## 4. Cross-domain invariants and proposals for approval

- **Identity and consent:** staged consent is purpose-specific (identity vs screening vs guardian), scoped to authenticated actor and kiosk usage session. Record subject and actual consent giver; a kader recording consent is not automatically the consenting guardian. Identity verification TTL is 15 minutes. Guardian permission only after verification, consent, and scope checks. Use no real KTP; no invented DOB. A routine visit starts only after accepted consent and links it in the same transaction; temporary pre-consent symptoms are not persisted as routine records.
- **Kiosk sessions:** `sessions` is the Laravel auth store; `kiosk_sessions` is operational usage. Start usage before identity when needed. Partial unique active session by kiosk (`closed_at IS NULL`); occupancy derived from active session kind, not separately mutable. Lock kiosk before creating, ending or handing over session. Optional visit/appointment links obey session kind. Consultation session belongs to its booking and uses its actual kiosk, not necessarily the original screening kiosk. Cross-resource scope checks and active session guard apply to KADER. Auth session lifecycle and operational handover are distinct.
- **Doctor identity and assignment:** shared PK `doctor_profiles.user_id` avoids separate doctor identity mapping. `visits.doctor_user_id` remains current assignment; keep existing users FK and add profile FK only after legacy data preflight. Historical appointment/review/prescription doctor attribution is independent of later assignment. Proposed booking rule: if no doctor assigned, attach selected eligible doctor atomically; if assigned to another doctor, return conflict until an explicit authorized reassignment rule is approved. Do not silently grant another doctor access. F5/F6 review required before enabling.
- **Booking:** explicit kiosk service day and doctor slot are mandatory; missing/closed calendar means unavailable. Default weekday grid 13:00–16:00 WIB, exactly 30 minutes. Store UTC instants; derive local service date. Unique active `(doctor_user_id,start_at)`, `(kiosk_id,start_at)`, `(patient_profile_id,start_at)` for BOOKED/IN_PROGRESS; slot ID alone is insufficient. Bind copied patient to visit via composite FK, bind slot to doctor/start via composite FK, bind kiosk/date to calendar via composite FK. Fixed grid and duration are prerequisite to these unique keys. Lock relevant existing resource rows in deterministic order (proposed kiosk → doctor slot → visit/patient, reviewed against all service paths), recheck calendar, assignments, state, occupancy at join, cancellation and current time. No `resource_locks` table; no booking via cache lock alone. Test two independent PostgreSQL connections in F5.
- **Measurements:** one parameter per immutable event UUID. Optional acquisition/batch UUID groups readings from the same device capture (e.g., systolic/diastolic); use separate parameter event IDs. Do not accept conflicting payload for reused event key. Prior event must share visit/parameter; no cycles. Quality and missing values distinct; abnormal valid values retained. Device and manual provenance validated. Snapshot accepted event IDs in EWS; avoid fabricated findings and clinical conclusions. Rule version 1.0-demo; missing data cannot fabricate GREEN; result nullable.
- **Clinical:** review revisions and prescription versions retain previous rows. Issue only after completed applicable review and explicit authorized doctor confirmation; no automatic prescribing. Consultation and asynchronous review are distinct. Referral is mock, no real dispatch. Constrain same visit/doctor where appropriate by composite FK or transaction checks; do not use current assignment as historical author.
- **Assistance:** `kiosk_id` mandatory; `visit_id` and `kiosk_session_id` optional; retain request context and actor, timestamps/reason/status. For pre-visit emergency, a separate scoped kiosk-level request contract is required in F4; existing visit-level endpoint unchanged. Offline local help is not recorded as server-acknowledged without response. No fake patient or visit required.
- **Sync:** canonical event ID and payload hash, event type/version, original timestamp and server receipt time. Same ID and canonical payload is idempotent; differing payload returns 409. Use consistent event identity across ingestion/retry paths; target type/ID verified by service; no generic target FK. Server receipt and mock RME acknowledgment tracked separately. Client-only LOCAL_SAVED/PENDING states are not evidence of server receipt. Retry metadata and transitions remain traceable via audit. F7 specifies event namespaces/canonicalization and ACK protocol; no full offline EWS.
- **Audit:** minimal actor type, action, resource type/ID, correlation ID, timestamp, safe metadata. No token/password/KTP image/clinical payload in logs. Preserve history with restrictive domain FKs; controlled purge after retention per PD-18 (90 days after final demo), dependency-aware and authorized; no cascade from patient deletion by default.

## 5. Migration dependency plan (proposed, not executed)

Existing migrations remain byte-for-byte intact. New migration groups in F1.2.1, only after F1.1 acceptance:

1. Doctor profiles, devices, patient health profile versions, explicit kiosk calendar and doctor slots.
2. Add compatible constraints/columns to existing users, kiosks, patient profiles, assignments, visits; preflight legacy rows. Add visit profile/version FK and supporting composite unique keys.
3. Appointments (depends on existing visits/patients/kiosks and calendars/doctor profile); kiosk sessions (depends on appointments/visits); staged consents (depends on session/visit), identity verifications and guardian records (depend on consents).
4. Visit symptoms, measurements, EWS assessments/findings, assistance requests.
5. Consultation records, doctor reviews, prescriptions/items, referrals.
6. Synchronization records and audit logs; remaining indexes and cross-domain constraints. Down order reverses dependencies; no destructive test on shared Neon or dev/preview. Test on dedicated PostgreSQL testing environment only.

No FK from visits to consents or kiosk_sessions is required; consent/session point toward visits, preventing a circular mandatory dependency. Application transactions enforce the existence and context of accepted consent. Existing tables with changed constraints require safe preflight and additive migrations, not replacement.

## 6. Verification and remaining work

- F1.1.2 review: entity count, existing vs proposed, cardinality, optionality, no mandatory cycles, consistent ownership, early help, booking, historical attribution, technical principal, and source traceability.
- F1.1.3: exact columns, types, nullable/default, indexes, constraints, status storage, FK names and composite keys; confirm consent actor details, screening context, booking lock order, event hash scope and timestamps. Build full data dictionary.
- F1.1.4: enum/state machine mapping, actor guards, invalid transitions, full design acceptance.
- F1.2: implement/test additive migrations, models, factories, seeds, integrity, rollback in isolated PostgreSQL. F5 concurrency and F7 idempotency remain future execution gates.

**Approval requested:** shared doctor PK, staged consent and verified guardian grant, optional pre-visit session/assistance links, explicit booking calendar/FK design, separate historical physician attribution, event grouping, sync and audit design, migration grouping. This file is an ERD draft, not physical schema final or evidence of runtime correctness. No new dependencies, commits, push, merge, deploy or database changes performed.


## 7. F1.1.4 consolidation note

F1.1.2 was accepted by owner. DD-01 (F1.1.3 accepted) adds the nullable consenter_user_id relationship above; no new entity or change to primary keys. See DATABASE_DESIGN.md for FA-01–07 proposed final refinements; see DATA_DICTIONARY.md for physical constraints and STATE_MACHINE.md for behavior. Original design acceptance language above is historical.
