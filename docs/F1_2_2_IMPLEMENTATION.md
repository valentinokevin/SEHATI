# F1.2.2 — Eloquent Model & Relationship Implementation

Baseline: `39fd87214bd5fc91483d8865463d129edf83dcf8`. F1.1 accepted; F1.2.1 local evidence: 32 application tables, 354 columns, 195 new named constraints, 73 explicit indexes; 12 tests / 90 assertions. Controlled backend development approved while Gate F0 remains open. This record documents implementation scope; local F1.2.2 test execution pending.

## Implementation decisions

- 27 domain/account models (23 new, 4 exact-baseline updates). Laravel infrastructure tables are not duplicated as domain models. No migration, API route, policy, dependency, master, or environment change.
- 71 FK paths navigable by unique parent primary key (including existing six physical FKs) and 142 typed forward/reverse relationship methods. Composite FK additional columns are enforced by PostgreSQL; Eloquent navigation by globally unique parent PK does not replace multi-column write guards.
- Calendar FK `(kiosk_id, service_date)` has no single matching FK to its bigint PK. `Appointment::serviceDayQuery()` and `KioskServiceDay::appointmentsQuery()` use both keys; these are builders, not eager-loadable relationships. Batch fetching belongs to F5.
- `DoctorProfile.user_id` is shared bigint PK/FK, non-incrementing. UUID model IDs use HasUuids, preserve explicitly supplied event IDs. Created-only models set UPDATED_AT=null; AuditLog disables automatic timestamps (occurred_at DB default). Explicit enum, boolean, integer, decimal, immutable_date/datetime, object/array casts. JSONB object uses stdClass; array uses PHP array; null remains distinct. Decimals remain strings.
- `User` retains HasFactory, HasApiTokens, hashed password, fillable name/email/password, hidden password/remember token; role stays guarded. Other models guarded all. Explicit assignment must occur in validated services, not from request arrays. Guarding is not authorization or append-only enforcement; historical mutation guards belong to later services. Do not return raw models as API resources. Synthetic identity and event hashes additionally hidden.
- New timestamptz models and Kiosk use offset-preserving serialization. Legacy timestamp-without-timezone columns retain the existing database type; app/services must normalize UTC inputs and display operational dates in WIB. Service-date and birth-date remain calendar dates.
- Nine supporting enum classes are implemented as approved in F1.1.4; existing 18 unchanged. VerificationOutcome validation on the service/API remains F2; not every code has a database CHECK. SyncStatus.LOCAL_SAVED is client-only and DB rejects it. Occupancy derives from session, not a stored FREE field.
- Device uses HasApiTokens and bigint ID, not a human Authenticatable login. Token persistence and ability metadata are tested; actual technical authentication, issuance rules, revocation, expiration, type and resource scope remain F1.3. API stubs unchanged; no credentials printed.
- Dynamic logical resource references (`audit_logs.resource_type/resource_id`, `synchronization_records.target_type/target_id`) intentionally not made unrestricted morphTo. Allowlisted resolution in later service phases.

## Model and relationship register

| Model | Table | Primary key | Key type | Incrementing | Direct relationships |
|---|---|---|---|---|---:|
| `User` | `users` | `id` | int | Yes | 20 |
| `PatientProfile` | `patient_profiles` | `id` | string | No | 8 |
| `IdentityVerification` | `identity_verifications` | `id` | string | No | 4 |
| `PatientGuardian` | `patient_guardians` | `id` | int | Yes | 4 |
| `PatientHealthProfile` | `patient_health_profiles` | `id` | int | Yes | 3 |
| `Kiosk` | `kiosks` | `id` | int | Yes | 7 |
| `KaderAssignment` | `kader_assignments` | `id` | int | Yes | 2 |
| `Device` | `devices` | `id` | int | Yes | 4 |
| `KioskSession` | `kiosk_sessions` | `id` | string | No | 9 |
| `Visit` | `visits` | `id` | string | No | 16 |
| `Consent` | `consents` | `id` | string | No | 7 |
| `VisitSymptom` | `visit_symptoms` | `id` | int | Yes | 2 |
| `Measurement` | `measurements` | `id` | string | No | 5 |
| `EwsAssessment` | `ews_assessments` | `id` | string | No | 2 |
| `EwsFinding` | `ews_findings` | `id` | int | Yes | 1 |
| `AssistanceRequest` | `assistance_requests` | `id` | string | No | 6 |
| `DoctorProfile` | `doctor_profiles` | `user_id` | int | No | 8 |
| `KioskServiceDay` | `kiosk_service_days` | `id` | int | Yes | 1 |
| `DoctorAvailabilitySlot` | `doctor_availability_slots` | `id` | int | Yes | 2 |
| `Appointment` | `appointments` | `id` | string | No | 9 |
| `ConsultationRecord` | `consultation_records` | `id` | int | Yes | 2 |
| `DoctorReview` | `doctor_reviews` | `id` | string | No | 6 |
| `Prescription` | `prescriptions` | `id` | string | No | 6 |
| `PrescriptionItem` | `prescription_items` | `id` | int | Yes | 1 |
| `Referral` | `referrals` | `id` | string | No | 3 |
| `SynchronizationRecord` | `synchronization_records` | `id` | string | No | 2 |
| `AuditLog` | `audit_logs` | `id` | int | Yes | 2 |

### User

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `patientProfile()` | HasOne | `PatientProfile` | `user_id` | `id` |
| `kaderAssignments()` | HasMany | `KaderAssignment` | `user_id` | `id` |
| `doctorVisitRecords()` | HasMany | `Visit` | `doctor_user_id` | `id` |
| `doctorProfile()` | HasOne | `DoctorProfile` | `user_id` | `id` |
| `recordedByPatientHealthProfileRecords()` | HasMany | `PatientHealthProfile` | `recorded_by_user_id` | `id` |
| `bookedByAppointmentRecords()` | HasMany | `Appointment` | `booked_by_user_id` | `id` |
| `cancelledByAppointmentRecords()` | HasMany | `Appointment` | `cancelled_by_user_id` | `id` |
| `openedByKioskSessionRecords()` | HasMany | `KioskSession` | `opened_by_user_id` | `id` |
| `closedByKioskSessionRecords()` | HasMany | `KioskSession` | `closed_by_user_id` | `id` |
| `actorConsentRecords()` | HasMany | `Consent` | `actor_user_id` | `id` |
| `consenterConsentRecords()` | HasMany | `Consent` | `consenter_user_id` | `id` |
| `actorIdentityVerificationRecords()` | HasMany | `IdentityVerification` | `actor_user_id` | `id` |
| `guardianPatientGuardianRecords()` | HasMany | `PatientGuardian` | `guardian_user_id` | `id` |
| `verifiedByPatientGuardianRecords()` | HasMany | `PatientGuardian` | `verified_by_user_id` | `id` |
| `recordedByVisitSymptomRecords()` | HasMany | `VisitSymptom` | `recorded_by_user_id` | `id` |
| `recordedByMeasurementRecords()` | HasMany | `Measurement` | `recorded_by_user_id` | `id` |
| `requestedByAssistanceRequestRecords()` | HasMany | `AssistanceRequest` | `requested_by_user_id` | `id` |
| `acknowledgedByAssistanceRequestRecords()` | HasMany | `AssistanceRequest` | `acknowledged_by_user_id` | `id` |
| `resolvedByAssistanceRequestRecords()` | HasMany | `AssistanceRequest` | `resolved_by_user_id` | `id` |
| `actorAuditLogRecords()` | HasMany | `AuditLog` | `actor_user_id` | `id` |

### PatientProfile

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `user()` | BelongsTo | `User` | `user_id` | `id` |
| `visits()` | HasMany | `Visit` | `patient_profile_id` | `id` |
| `patientHealthProfiles()` | HasMany | `PatientHealthProfile` | `patient_profile_id` | `id` |
| `appointments()` | HasMany | `Appointment` | `patient_profile_id` | `id` |
| `kioskSessions()` | HasMany | `KioskSession` | `patient_profile_id` | `id` |
| `consents()` | HasMany | `Consent` | `patient_profile_id` | `id` |
| `identityVerifications()` | HasMany | `IdentityVerification` | `patient_profile_id` | `id` |
| `patientGuardians()` | HasMany | `PatientGuardian` | `patient_profile_id` | `id` |

### IdentityVerification

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `actorUser()` | BelongsTo | `User` | `actor_user_id` | `id` |
| `kioskSession()` | BelongsTo | `KioskSession` | `kiosk_session_id` | `id` |
| `consent()` | BelongsTo | `Consent` | `consent_id` | `id` |

### PatientGuardian

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `guardianUser()` | BelongsTo | `User` | `guardian_user_id` | `id` |
| `verifiedByUser()` | BelongsTo | `User` | `verified_by_user_id` | `id` |
| `consent()` | BelongsTo | `Consent` | `consent_id` | `id` |

### PatientHealthProfile

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `recordedByUser()` | BelongsTo | `User` | `recorded_by_user_id` | `id` |
| `visits()` | HasMany | `Visit` | `patient_health_profile_id` | `id` |

### Kiosk

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kaderAssignments()` | HasMany | `KaderAssignment` | `kiosk_id` | `id` |
| `visits()` | HasMany | `Visit` | `kiosk_id` | `id` |
| `devices()` | HasMany | `Device` | `kiosk_id` | `id` |
| `kioskServiceDays()` | HasMany | `KioskServiceDay` | `kiosk_id` | `id` |
| `appointments()` | HasMany | `Appointment` | `kiosk_id` | `id` |
| `kioskSessions()` | HasMany | `KioskSession` | `kiosk_id` | `id` |
| `assistanceRequests()` | HasMany | `AssistanceRequest` | `kiosk_id` | `id` |

### KaderAssignment

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `user()` | BelongsTo | `User` | `user_id` | `id` |
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |

### Device

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |
| `measurements()` | HasMany | `Measurement` | `device_id` | `id` |
| `synchronizationRecords()` | HasMany | `SynchronizationRecord` | `device_id` | `id` |
| `auditLogs()` | HasMany | `AuditLog` | `actor_device_id` | `id` |

### KioskSession

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |
| `openedByUser()` | BelongsTo | `User` | `opened_by_user_id` | `id` |
| `closedByUser()` | BelongsTo | `User` | `closed_by_user_id` | `id` |
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `appointment()` | BelongsTo | `Appointment` | `appointment_id` | `id` |
| `consents()` | HasMany | `Consent` | `kiosk_session_id` | `id` |
| `identityVerifications()` | HasMany | `IdentityVerification` | `kiosk_session_id` | `id` |
| `assistanceRequests()` | HasMany | `AssistanceRequest` | `kiosk_session_id` | `id` |

### Visit

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |
| `doctorUser()` | BelongsTo | `User` | `doctor_user_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `patientHealthProfile()` | BelongsTo | `PatientHealthProfile` | `patient_health_profile_id` | `id` |
| `appointments()` | HasMany | `Appointment` | `visit_id` | `id` |
| `kioskSessions()` | HasMany | `KioskSession` | `visit_id` | `id` |
| `consents()` | HasMany | `Consent` | `visit_id` | `id` |
| `visitSymptoms()` | HasMany | `VisitSymptom` | `visit_id` | `id` |
| `measurements()` | HasMany | `Measurement` | `visit_id` | `id` |
| `ewsAssessments()` | HasMany | `EwsAssessment` | `visit_id` | `id` |
| `assistanceRequests()` | HasMany | `AssistanceRequest` | `visit_id` | `id` |
| `doctorReviews()` | HasMany | `DoctorReview` | `visit_id` | `id` |
| `prescriptions()` | HasMany | `Prescription` | `visit_id` | `id` |
| `referrals()` | HasMany | `Referral` | `visit_id` | `id` |
| `synchronizationRecords()` | HasMany | `SynchronizationRecord` | `visit_id` | `id` |

### Consent

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kioskSession()` | BelongsTo | `KioskSession` | `kiosk_session_id` | `id` |
| `actorUser()` | BelongsTo | `User` | `actor_user_id` | `id` |
| `consenterUser()` | BelongsTo | `User` | `consenter_user_id` | `id` |
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `identityVerifications()` | HasMany | `IdentityVerification` | `consent_id` | `id` |
| `patientGuardians()` | HasMany | `PatientGuardian` | `consent_id` | `id` |

### VisitSymptom

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `recordedByUser()` | BelongsTo | `User` | `recorded_by_user_id` | `id` |

### Measurement

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `device()` | BelongsTo | `Device` | `device_id` | `id` |
| `recordedByUser()` | BelongsTo | `User` | `recorded_by_user_id` | `id` |
| `priorEvent()` | BelongsTo | `Measurement` | `prior_event_id` | `id` |
| `retryEvents()` | HasMany | `Measurement` | `prior_event_id` | `id` |

### EwsAssessment

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `ewsFindings()` | HasMany | `EwsFinding` | `ews_assessment_id` | `id` |

### EwsFinding

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `ewsAssessment()` | BelongsTo | `EwsAssessment` | `ews_assessment_id` | `id` |

### AssistanceRequest

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |
| `kioskSession()` | BelongsTo | `KioskSession` | `kiosk_session_id` | `id` |
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `requestedByUser()` | BelongsTo | `User` | `requested_by_user_id` | `id` |
| `acknowledgedByUser()` | BelongsTo | `User` | `acknowledged_by_user_id` | `id` |
| `resolvedByUser()` | BelongsTo | `User` | `resolved_by_user_id` | `id` |

### DoctorProfile

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `user()` | BelongsTo | `User` | `user_id` | `id` |
| `doctorAvailabilitySlots()` | HasMany | `DoctorAvailabilitySlot` | `doctor_user_id` | `user_id` |
| `visits()` | HasMany | `Visit` | `doctor_user_id` | `user_id` |
| `appointments()` | HasMany | `Appointment` | `doctor_user_id` | `user_id` |
| `consultationRecords()` | HasMany | `ConsultationRecord` | `doctor_user_id` | `user_id` |
| `doctorReviews()` | HasMany | `DoctorReview` | `doctor_user_id` | `user_id` |
| `prescriptions()` | HasMany | `Prescription` | `doctor_user_id` | `user_id` |
| `referrals()` | HasMany | `Referral` | `doctor_user_id` | `user_id` |

### KioskServiceDay

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |

Additional `appointmentsQuery()` uses kiosk_id and service_date.

### DoctorAvailabilitySlot

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `appointments()` | HasMany | `Appointment` | `availability_slot_id` | `id` |

### Appointment

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `patientProfile()` | BelongsTo | `PatientProfile` | `patient_profile_id` | `id` |
| `kiosk()` | BelongsTo | `Kiosk` | `kiosk_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `availabilitySlot()` | BelongsTo | `DoctorAvailabilitySlot` | `availability_slot_id` | `id` |
| `bookedByUser()` | BelongsTo | `User` | `booked_by_user_id` | `id` |
| `cancelledByUser()` | BelongsTo | `User` | `cancelled_by_user_id` | `id` |
| `kioskSessions()` | HasMany | `KioskSession` | `appointment_id` | `id` |
| `consultationRecords()` | HasMany | `ConsultationRecord` | `appointment_id` | `id` |

Additional `serviceDayQuery()` uses kiosk_id and service_date.

### ConsultationRecord

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `appointment()` | BelongsTo | `Appointment` | `appointment_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |

### DoctorReview

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `priorReview()` | BelongsTo | `DoctorReview` | `prior_review_id` | `id` |
| `subsequentReviews()` | HasMany | `DoctorReview` | `prior_review_id` | `id` |
| `prescriptions()` | HasMany | `Prescription` | `doctor_review_id` | `id` |
| `referrals()` | HasMany | `Referral` | `doctor_review_id` | `id` |

### Prescription

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `doctorReview()` | BelongsTo | `DoctorReview` | `doctor_review_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `priorPrescription()` | BelongsTo | `Prescription` | `prior_prescription_id` | `id` |
| `subsequentVersions()` | HasMany | `Prescription` | `prior_prescription_id` | `id` |
| `prescriptionItems()` | HasMany | `PrescriptionItem` | `prescription_id` | `id` |

### PrescriptionItem

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `prescription()` | BelongsTo | `Prescription` | `prescription_id` | `id` |

### Referral

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `doctorProfile()` | BelongsTo | `DoctorProfile` | `doctor_user_id` | `user_id` |
| `doctorReview()` | BelongsTo | `DoctorReview` | `doctor_review_id` | `id` |

### SynchronizationRecord

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `visit()` | BelongsTo | `Visit` | `visit_id` | `id` |
| `device()` | BelongsTo | `Device` | `device_id` | `id` |

### AuditLog

| Method | Type | Related model | FK | Parent key |
|---|---|---|---|---|
| `actorUser()` | BelongsTo | `User` | `actor_user_id` | `id` |
| `actorDevice()` | BelongsTo | `Device` | `actor_device_id` | `id` |

## Validation

Three new Feature tests in `ModelRelationshipTest.php`: metadata/27 enum contracts, synthetic persistence graph and eager loading against independent SQL lookup, and synthetic Sanctum token persistence. Each test confirms actual database identity before starting a rollback-only transaction. Existing test suite remains 12 tests/90 assertions; target combined 15 tests, assertion total reported from actual execution. No RefreshDatabase, reset, truncate, seeding or persistent synthetic records. Test graph is a persistence fixture, not a clinical or workflow acceptance test. Full constraint negative tests F1.2.4; service rules and concurrency remain later phases.

Package authoring static checks: 27 model files, 142 direct relationship methods, 259 declared casts, 9 new enum files, 27 model classes represented in synthetic test graph. Actual Laravel boot, persistence and regression on owner workspace pending.
