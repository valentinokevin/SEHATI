<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\{Appointment, AssistanceRequest, AuditLog, Consent, ConsultationRecord, Device, DoctorAvailabilitySlot, DoctorProfile, DoctorReview, EwsAssessment, EwsFinding, IdentityVerification, KaderAssignment, Kiosk, KioskServiceDay, KioskSession, Measurement, PatientGuardian, PatientHealthProfile, PatientProfile, Prescription, PrescriptionItem, Referral, SynchronizationRecord, User, Visit, VisitSymptom};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany, HasOne};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** Synthetic persistence/relationship tests only; no clinical or authorization claims. */
final class ModelRelationshipTest extends TestCase
{
    private bool $transactionStarted = false;

    protected function setUp(): void
    {
        parent::setUp();
        $c = config('database.connections.pgsql');
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('pgsql', config('database.default'));
        $this->assertSame('pgsql', $c['driver']);
        $this->assertSame('127.0.0.1', $c['host']);
        $this->assertSame('5432', (string) $c['port']);
        $this->assertSame('sehati_test', $c['database']);
        $this->assertSame('postgres', $c['username']);
        $this->assertEmpty($c['url']);
        $this->assertSame('disable', $c['sslmode']);
        $this->assertSame('array', config('session.driver'));
        $this->assertSame('array', config('cache.default'));
        $this->assertSame('sync', config('queue.default'));
        $address = '127.0.0.1';
        if (getenv('GITHUB_ACTIONS') === 'true') {
            $address = getenv('SEHATI_CI_DB_SERVER_ADDR');
            $this->assertNotFalse(filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4));
        }
        $actual = DB::selectOne("SELECT current_database() AS db, current_user AS role, host(inet_server_addr()) AS addr, inet_server_port() AS port, current_schema() AS schema, current_setting('server_version_num')::int AS version, pg_is_in_recovery() AS recovery");
        $this->assertSame('sehati_test', $actual->db);
        $this->assertSame('postgres', $actual->role);
        $this->assertSame($address, $actual->addr);
        $this->assertSame(5432, (int) $actual->port);
        $this->assertSame('public', $actual->schema);
        $this->assertGreaterThanOrEqual(160000, (int) $actual->version);
        $this->assertLessThan(170000, (int) $actual->version);
        $this->assertFalse((bool) $actual->recovery);
        // No RefreshDatabase, migrate:fresh, truncate or persistent seed.
        foreach (array_keys($this->spec()) as $table) {
            $this->assertSame(0, DB::table($table)->count(), "Nonempty isolated table: $table");
        }
        DB::beginTransaction();
        $this->transactionStarted = true;
    }

    protected function tearDown(): void
    {
        try {
            if ($this->transactionStarted) {
                DB::rollBack();
            }
        } finally {
            parent::tearDown();
        }
    }

    private function spec(): array
    {
        return json_decode(<<<'JSON'
{
"users": {"class": "User", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "password": "hashed", "role": "App\\Enums\\Role", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["patientProfile", "HasOne", "PatientProfile", "user_id", "id"], ["kaderAssignments", "HasMany", "KaderAssignment", "user_id", "id"], ["doctorVisitRecords", "HasMany", "Visit", "doctor_user_id", "id"], ["doctorProfile", "HasOne", "DoctorProfile", "user_id", "id"], ["recordedByPatientHealthProfileRecords", "HasMany", "PatientHealthProfile", "recorded_by_user_id", "id"], ["bookedByAppointmentRecords", "HasMany", "Appointment", "booked_by_user_id", "id"], ["cancelledByAppointmentRecords", "HasMany", "Appointment", "cancelled_by_user_id", "id"], ["openedByKioskSessionRecords", "HasMany", "KioskSession", "opened_by_user_id", "id"], ["closedByKioskSessionRecords", "HasMany", "KioskSession", "closed_by_user_id", "id"], ["actorConsentRecords", "HasMany", "Consent", "actor_user_id", "id"], ["consenterConsentRecords", "HasMany", "Consent", "consenter_user_id", "id"], ["actorIdentityVerificationRecords", "HasMany", "IdentityVerification", "actor_user_id", "id"], ["guardianPatientGuardianRecords", "HasMany", "PatientGuardian", "guardian_user_id", "id"], ["verifiedByPatientGuardianRecords", "HasMany", "PatientGuardian", "verified_by_user_id", "id"], ["recordedByVisitSymptomRecords", "HasMany", "VisitSymptom", "recorded_by_user_id", "id"], ["recordedByMeasurementRecords", "HasMany", "Measurement", "recorded_by_user_id", "id"], ["requestedByAssistanceRequestRecords", "HasMany", "AssistanceRequest", "requested_by_user_id", "id"], ["acknowledgedByAssistanceRequestRecords", "HasMany", "AssistanceRequest", "acknowledged_by_user_id", "id"], ["resolvedByAssistanceRequestRecords", "HasMany", "AssistanceRequest", "resolved_by_user_id", "id"], ["actorAuditLogRecords", "HasMany", "AuditLog", "actor_user_id", "id"]]},
"patient_profiles": {"class": "PatientProfile", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "user_id": "integer", "birth_date": "immutable_date", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["user", "BelongsTo", "User", "user_id", "id"], ["visits", "HasMany", "Visit", "patient_profile_id", "id"], ["patientHealthProfiles", "HasMany", "PatientHealthProfile", "patient_profile_id", "id"], ["appointments", "HasMany", "Appointment", "patient_profile_id", "id"], ["kioskSessions", "HasMany", "KioskSession", "patient_profile_id", "id"], ["consents", "HasMany", "Consent", "patient_profile_id", "id"], ["identityVerifications", "HasMany", "IdentityVerification", "patient_profile_id", "id"], ["patientGuardians", "HasMany", "PatientGuardian", "patient_profile_id", "id"]]},
"identity_verifications": {"class": "IdentityVerification", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "patient_profile_id": "string", "actor_user_id": "integer", "kiosk_session_id": "string", "consent_id": "string", "method": "App\\Enums\\VerificationMethod", "status": "App\\Enums\\IdentityStatus", "outcome_code": "App\\Enums\\VerificationOutcome", "verified_at": "immutable_datetime", "expires_at": "immutable_datetime", "consumed_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["actorUser", "BelongsTo", "User", "actor_user_id", "id"], ["kioskSession", "BelongsTo", "KioskSession", "kiosk_session_id", "id"], ["consent", "BelongsTo", "Consent", "consent_id", "id"]]},
"patient_guardians": {"class": "PatientGuardian", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "patient_profile_id": "string", "guardian_user_id": "integer", "verified_by_user_id": "integer", "consent_id": "string", "verified_at": "immutable_datetime", "revoked_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["guardianUser", "BelongsTo", "User", "guardian_user_id", "id"], ["verifiedByUser", "BelongsTo", "User", "verified_by_user_id", "id"], ["consent", "BelongsTo", "Consent", "consent_id", "id"]]},
"patient_health_profiles": {"class": "PatientHealthProfile", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": false, "casts": {"id": "integer", "patient_profile_id": "string", "recorded_by_user_id": "integer", "version": "integer", "conditions": "array", "routine_medications": "array", "allergies": "array", "special_conditions": "array", "is_pregnant": "boolean", "is_postpartum": "boolean", "oxygen_target_min": "decimal:2", "oxygen_target_max": "decimal:2", "recorded_at": "immutable_datetime", "created_at": "immutable_datetime"}, "relationships": [["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["recordedByUser", "BelongsTo", "User", "recorded_by_user_id", "id"], ["visits", "HasMany", "Visit", "patient_health_profile_id", "id"]]},
"kiosks": {"class": "Kiosk", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "status": "App\\Enums\\KioskStatus", "connectivity": "App\\Enums\\Connectivity", "connectivity_observed_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kaderAssignments", "HasMany", "KaderAssignment", "kiosk_id", "id"], ["visits", "HasMany", "Visit", "kiosk_id", "id"], ["devices", "HasMany", "Device", "kiosk_id", "id"], ["kioskServiceDays", "HasMany", "KioskServiceDay", "kiosk_id", "id"], ["appointments", "HasMany", "Appointment", "kiosk_id", "id"], ["kioskSessions", "HasMany", "KioskSession", "kiosk_id", "id"], ["assistanceRequests", "HasMany", "AssistanceRequest", "kiosk_id", "id"]]},
"kader_assignments": {"class": "KaderAssignment", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "user_id": "integer", "kiosk_id": "integer", "is_active": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["user", "BelongsTo", "User", "user_id", "id"], ["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"]]},
"devices": {"class": "Device", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "kiosk_id": "integer", "device_type": "App\\Enums\\DeviceType", "status": "App\\Enums\\DeviceStatus", "is_authorized": "boolean", "last_seen_at": "immutable_datetime", "simulated": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"], ["measurements", "HasMany", "Measurement", "device_id", "id"], ["synchronizationRecords", "HasMany", "SynchronizationRecord", "device_id", "id"], ["auditLogs", "HasMany", "AuditLog", "actor_device_id", "id"]]},
"kiosk_sessions": {"class": "KioskSession", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "kiosk_id": "integer", "opened_by_user_id": "integer", "closed_by_user_id": "integer", "patient_profile_id": "string", "visit_id": "string", "appointment_id": "string", "kind": "App\\Enums\\KioskSessionKind", "opened_at": "immutable_datetime", "closed_at": "immutable_datetime", "close_reason": "App\\Enums\\KioskSessionCloseReason", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"], ["openedByUser", "BelongsTo", "User", "opened_by_user_id", "id"], ["closedByUser", "BelongsTo", "User", "closed_by_user_id", "id"], ["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["visit", "BelongsTo", "Visit", "visit_id", "id"], ["appointment", "BelongsTo", "Appointment", "appointment_id", "id"], ["consents", "HasMany", "Consent", "kiosk_session_id", "id"], ["identityVerifications", "HasMany", "IdentityVerification", "kiosk_session_id", "id"], ["assistanceRequests", "HasMany", "AssistanceRequest", "kiosk_session_id", "id"]]},
"visits": {"class": "Visit", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "patient_profile_id": "string", "kiosk_id": "integer", "doctor_user_id": "integer", "status": "App\\Enums\\ScreeningStatus", "started_at": "immutable_datetime", "completed_at": "immutable_datetime", "patient_health_profile_id": "integer", "screening_plan": "object", "cancelled_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"], ["doctorUser", "BelongsTo", "User", "doctor_user_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["patientHealthProfile", "BelongsTo", "PatientHealthProfile", "patient_health_profile_id", "id"], ["appointments", "HasMany", "Appointment", "visit_id", "id"], ["kioskSessions", "HasMany", "KioskSession", "visit_id", "id"], ["consents", "HasMany", "Consent", "visit_id", "id"], ["visitSymptoms", "HasMany", "VisitSymptom", "visit_id", "id"], ["measurements", "HasMany", "Measurement", "visit_id", "id"], ["ewsAssessments", "HasMany", "EwsAssessment", "visit_id", "id"], ["assistanceRequests", "HasMany", "AssistanceRequest", "visit_id", "id"], ["doctorReviews", "HasMany", "DoctorReview", "visit_id", "id"], ["prescriptions", "HasMany", "Prescription", "visit_id", "id"], ["referrals", "HasMany", "Referral", "visit_id", "id"], ["synchronizationRecords", "HasMany", "SynchronizationRecord", "visit_id", "id"]]},
"consents": {"class": "Consent", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "kiosk_session_id": "string", "actor_user_id": "integer", "consenter_user_id": "integer", "consenter_capacity": "App\\Enums\\ConsenterCapacity", "patient_profile_id": "string", "visit_id": "string", "purpose": "App\\Enums\\ConsentPurpose", "accepted": "boolean", "decided_at": "immutable_datetime", "revoked_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kioskSession", "BelongsTo", "KioskSession", "kiosk_session_id", "id"], ["actorUser", "BelongsTo", "User", "actor_user_id", "id"], ["consenterUser", "BelongsTo", "User", "consenter_user_id", "id"], ["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["visit", "BelongsTo", "Visit", "visit_id", "id"], ["identityVerifications", "HasMany", "IdentityVerification", "consent_id", "id"], ["patientGuardians", "HasMany", "PatientGuardian", "consent_id", "id"]]},
"visit_symptoms": {"class": "VisitSymptom", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": false, "casts": {"id": "integer", "visit_id": "string", "recorded_by_user_id": "integer", "revision": "integer", "onset_at": "immutable_datetime", "symptoms": "object", "danger_signs": "object", "observed_at": "immutable_datetime", "created_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["recordedByUser", "BelongsTo", "User", "recorded_by_user_id", "id"]]},
"measurements": {"class": "Measurement", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": false, "casts": {"id": "string", "visit_id": "string", "device_id": "integer", "recorded_by_user_id": "integer", "prior_event_id": "string", "acquisition_id": "string", "value": "decimal:4", "source": "App\\Enums\\MeasurementSource", "quality": "App\\Enums\\MeasurementQuality", "measured_at": "immutable_datetime", "received_at": "immutable_datetime", "created_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["device", "BelongsTo", "Device", "device_id", "id"], ["recordedByUser", "BelongsTo", "User", "recorded_by_user_id", "id"], ["priorEvent", "BelongsTo", "Measurement", "prior_event_id", "id"], ["retryEvents", "HasMany", "Measurement", "prior_event_id", "id"]]},
"ews_assessments": {"class": "EwsAssessment", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": false, "casts": {"id": "string", "visit_id": "string", "revision": "integer", "completeness": "App\\Enums\\Completeness", "evaluation_status": "App\\Enums\\EvaluationStatus", "level": "App\\Enums\\EwsLevel", "input_snapshot": "object", "missing_data": "array", "clinical_validation": "boolean", "assessed_at": "immutable_datetime", "created_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["ewsFindings", "HasMany", "EwsFinding", "ews_assessment_id", "id"]]},
"ews_findings": {"class": "EwsFinding", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": false, "casts": {"id": "integer", "ews_assessment_id": "string", "level": "App\\Enums\\EwsLevel", "evidence_snapshot": "object", "created_at": "immutable_datetime"}, "relationships": [["ewsAssessment", "BelongsTo", "EwsAssessment", "ews_assessment_id", "id"]]},
"assistance_requests": {"class": "AssistanceRequest", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "kiosk_id": "integer", "kiosk_session_id": "string", "visit_id": "string", "requested_by_user_id": "integer", "acknowledged_by_user_id": "integer", "resolved_by_user_id": "integer", "status": "App\\Enums\\AssistanceStatus", "requested_at": "immutable_datetime", "received_at": "immutable_datetime", "acknowledged_at": "immutable_datetime", "resolved_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"], ["kioskSession", "BelongsTo", "KioskSession", "kiosk_session_id", "id"], ["visit", "BelongsTo", "Visit", "visit_id", "id"], ["requestedByUser", "BelongsTo", "User", "requested_by_user_id", "id"], ["acknowledgedByUser", "BelongsTo", "User", "acknowledged_by_user_id", "id"], ["resolvedByUser", "BelongsTo", "User", "resolved_by_user_id", "id"]]},
"doctor_profiles": {"class": "DoctorProfile", "pk": "user_id", "key_type": "int", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"user_id": "integer", "is_active": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["user", "BelongsTo", "User", "user_id", "id"], ["doctorAvailabilitySlots", "HasMany", "DoctorAvailabilitySlot", "doctor_user_id", "user_id"], ["visits", "HasMany", "Visit", "doctor_user_id", "user_id"], ["appointments", "HasMany", "Appointment", "doctor_user_id", "user_id"], ["consultationRecords", "HasMany", "ConsultationRecord", "doctor_user_id", "user_id"], ["doctorReviews", "HasMany", "DoctorReview", "doctor_user_id", "user_id"], ["prescriptions", "HasMany", "Prescription", "doctor_user_id", "user_id"], ["referrals", "HasMany", "Referral", "doctor_user_id", "user_id"]]},
"kiosk_service_days": {"class": "KioskServiceDay", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "kiosk_id": "integer", "service_date": "immutable_date", "screening_enabled": "boolean", "consultation_enabled": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"]]},
"doctor_availability_slots": {"class": "DoctorAvailabilitySlot", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "doctor_user_id": "integer", "start_at": "immutable_datetime", "end_at": "immutable_datetime", "is_available": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["appointments", "HasMany", "Appointment", "availability_slot_id", "id"]]},
"appointments": {"class": "Appointment", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "visit_id": "string", "patient_profile_id": "string", "kiosk_id": "integer", "doctor_user_id": "integer", "availability_slot_id": "integer", "service_date": "immutable_date", "booked_by_user_id": "integer", "cancelled_by_user_id": "integer", "start_at": "immutable_datetime", "end_at": "immutable_datetime", "status": "App\\Enums\\AppointmentStatus", "booked_at": "immutable_datetime", "joined_at": "immutable_datetime", "completed_at": "immutable_datetime", "cancelled_at": "immutable_datetime", "no_show_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["patientProfile", "BelongsTo", "PatientProfile", "patient_profile_id", "id"], ["kiosk", "BelongsTo", "Kiosk", "kiosk_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["availabilitySlot", "BelongsTo", "DoctorAvailabilitySlot", "availability_slot_id", "id"], ["bookedByUser", "BelongsTo", "User", "booked_by_user_id", "id"], ["cancelledByUser", "BelongsTo", "User", "cancelled_by_user_id", "id"], ["kioskSessions", "HasMany", "KioskSession", "appointment_id", "id"], ["consultationRecords", "HasMany", "ConsultationRecord", "appointment_id", "id"]]},
"consultation_records": {"class": "ConsultationRecord", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": false, "casts": {"id": "integer", "appointment_id": "string", "doctor_user_id": "integer", "revision": "integer", "recorded_at": "immutable_datetime", "simulated": "boolean", "created_at": "immutable_datetime"}, "relationships": [["appointment", "BelongsTo", "Appointment", "appointment_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"]]},
"doctor_reviews": {"class": "DoctorReview", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "visit_id": "string", "doctor_user_id": "integer", "prior_review_id": "string", "revision": "integer", "status": "App\\Enums\\ReviewStatus", "started_at": "immutable_datetime", "completed_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["priorReview", "BelongsTo", "DoctorReview", "prior_review_id", "id"], ["subsequentReviews", "HasMany", "DoctorReview", "prior_review_id", "id"], ["prescriptions", "HasMany", "Prescription", "doctor_review_id", "id"], ["referrals", "HasMany", "Referral", "doctor_review_id", "id"]]},
"prescriptions": {"class": "Prescription", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "visit_id": "string", "doctor_review_id": "string", "doctor_user_id": "integer", "prior_prescription_id": "string", "version": "integer", "status": "App\\Enums\\PrescriptionStatus", "issued_at": "immutable_datetime", "cancelled_at": "immutable_datetime", "simulated": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["doctorReview", "BelongsTo", "DoctorReview", "doctor_review_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["priorPrescription", "BelongsTo", "Prescription", "prior_prescription_id", "id"], ["subsequentVersions", "HasMany", "Prescription", "prior_prescription_id", "id"], ["prescriptionItems", "HasMany", "PrescriptionItem", "prescription_id", "id"]]},
"prescription_items": {"class": "PrescriptionItem", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": true, "updated_at": true, "casts": {"id": "integer", "prescription_id": "string", "line_number": "integer", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["prescription", "BelongsTo", "Prescription", "prescription_id", "id"]]},
"referrals": {"class": "Referral", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "visit_id": "string", "doctor_user_id": "integer", "doctor_review_id": "string", "status": "App\\Enums\\ReferralStatus", "referred_at": "immutable_datetime", "resolved_at": "immutable_datetime", "simulated": "boolean", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["doctorProfile", "BelongsTo", "DoctorProfile", "doctor_user_id", "user_id"], ["doctorReview", "BelongsTo", "DoctorReview", "doctor_review_id", "id"]]},
"synchronization_records": {"class": "SynchronizationRecord", "pk": "id", "key_type": "string", "incrementing": false, "timestamps": true, "updated_at": true, "casts": {"id": "string", "visit_id": "string", "device_id": "integer", "original_at": "immutable_datetime", "received_at": "immutable_datetime", "sync_status": "App\\Enums\\SyncStatus", "synced_at": "immutable_datetime", "attempt_count": "integer", "last_attempt_at": "immutable_datetime", "rme_status": "App\\Enums\\RmeStatus", "rme_attempt_count": "integer", "rme_last_attempt_at": "immutable_datetime", "rme_accepted_at": "immutable_datetime", "created_at": "immutable_datetime", "updated_at": "immutable_datetime"}, "relationships": [["visit", "BelongsTo", "Visit", "visit_id", "id"], ["device", "BelongsTo", "Device", "device_id", "id"]]},
"audit_logs": {"class": "AuditLog", "pk": "id", "key_type": "int", "incrementing": true, "timestamps": false, "updated_at": false, "casts": {"id": "integer", "actor_type": "App\\Enums\\AuditActorType", "actor_user_id": "integer", "actor_device_id": "integer", "correlation_id": "string", "occurred_at": "immutable_datetime", "metadata": "object"}, "relationships": [["actorUser", "BelongsTo", "User", "actor_user_id", "id"], ["actorDevice", "BelongsTo", "Device", "actor_device_id", "id"]]}
}
JSON, true, 512, JSON_THROW_ON_ERROR);
    }

    public function test_model_metadata_and_enum_contracts(): void
    {
        $enums = json_decode(<<<'JSON'
{
  "AuditActorType": [
    "HUMAN",
    "DEVICE",
    "SYSTEM"
  ],
  "VerificationMethod": [
    "MOCK_OCR",
    "GUARDIAN"
  ],
  "ReferralStatus": [
    "RECORDED",
    "RESOLVED",
    "CANCELLED"
  ],
  "KioskSessionCloseReason": [
    "COMPLETED",
    "CANCELLED",
    "HANDOVER"
  ],
  "KioskSessionKind": [
    "SCREENING",
    "CONSULTATION"
  ],
  "VerificationOutcome": [
    "SUCCESS",
    "NOT_FOUND",
    "MISMATCH",
    "OCR_FAILED",
    "TIMEOUT",
    "UNAVAILABLE"
  ],
  "DeviceType": [
    "BLOOD_PRESSURE",
    "PULSE_OXIMETER",
    "THERMOMETER",
    "SCALE",
    "HEIGHT",
    "GATEWAY"
  ],
  "ConsentPurpose": [
    "IDENTITY",
    "SCREENING",
    "GUARDIAN"
  ],
  "ConsenterCapacity": [
    "SELF",
    "GUARDIAN",
    "RECORDED_SUBJECT"
  ],
  "Role": [
    "WARGA",
    "KADER",
    "DOKTER"
  ],
  "IdentityStatus": [
    "PENDING",
    "VERIFIED",
    "FAILED",
    "EXPIRED"
  ],
  "KioskStatus": [
    "INACTIVE",
    "ACTIVE",
    "MAINTENANCE"
  ],
  "DeviceStatus": [
    "DISCONNECTED",
    "READY",
    "ERROR"
  ],
  "Connectivity": [
    "UNKNOWN",
    "ONLINE",
    "OFFLINE"
  ],
  "ScreeningStatus": [
    "PENDING",
    "IN_PROGRESS",
    "COMPLETED",
    "CANCELLED"
  ],
  "MeasurementQuality": [
    "RETRY_REQUIRED",
    "VALID",
    "UNAVAILABLE"
  ],
  "MeasurementSource": [
    "IOT",
    "MANUAL",
    "SIMULATED",
    "EXTERNAL"
  ],
  "Completeness": [
    "INCOMPLETE",
    "COMPLETE"
  ],
  "EvaluationStatus": [
    "NOT_EVALUATED",
    "PARTIAL",
    "EVALUATED"
  ],
  "EwsLevel": [
    "GREEN",
    "YELLOW",
    "RED"
  ],
  "SyncStatus": [
    "LOCAL_SAVED",
    "PENDING",
    "SENDING",
    "SYNCED",
    "FAILED"
  ],
  "ReviewStatus": [
    "PENDING",
    "IN_REVIEW",
    "COMPLETED"
  ],
  "AppointmentStatus": [
    "BOOKED",
    "IN_PROGRESS",
    "COMPLETED",
    "CANCELLED",
    "NO_SHOW"
  ],
  "PrescriptionStatus": [
    "DRAFT",
    "ISSUED",
    "CANCELLED"
  ],
  "AssistanceStatus": [
    "REQUESTED",
    "ACKNOWLEDGED",
    "RESOLVED"
  ],
  "RmeStatus": [
    "NOT_SENT",
    "PENDING",
    "ACCEPTED",
    "FAILED"
  ],
  "Occupancy": [
    "FREE",
    "SCREENING",
    "CONSULTATION"
  ]
}
JSON, true, 512, JSON_THROW_ON_ERROR);
        foreach ($enums as $name => $values) {
            $class = 'App\\Enums\\'.$name;
            $this->assertSame($values, array_map(fn ($case) => $case->value, $class::cases()), $name);
        }
        foreach ($this->spec() as $table => $s) {
            $class = 'App\\Models\\'.$s['class'];
            $m = new $class();
            $this->assertSame($table, $m->getTable());
            $this->assertSame($s['pk'], $m->getKeyName());
            $this->assertSame($s['key_type'], $m->getKeyType());
            $this->assertSame($s['incrementing'], $m->getIncrementing());
            $this->assertSame($s['timestamps'], $m->usesTimestamps());
            if ($s['timestamps']) {
                $this->assertSame($s['updated_at'] ? 'updated_at' : null, $m->getUpdatedAtColumn());
            }
            foreach ($s['casts'] as $field => $cast) {
                $this->assertSame($cast, $m->getCasts()[$field] ?? null, "$table.$field");
            }
            if ($table === 'users') {
                $this->assertSame(['name', 'email', 'password'], $m->getFillable());
                $this->assertFalse($m->isFillable('role'));
                $this->assertContains('password', $m->getHidden());
                $this->assertContains('remember_token', $m->getHidden());
            } else {
                $this->assertSame(['*'], $m->getGuarded());
                $this->assertSame([], $m->getFillable());
                $this->assertFalse($m->isFillable($s['pk']));
            }
            foreach ($s['relationships'] as [$name, $kind, $target, $fk, $key]) {
                $relation = $m->$name();
                $this->assertInstanceOf('Illuminate\\Database\\Eloquent\\Relations\\'.$kind, $relation);
                $this->assertInstanceOf('App\\Models\\'.$target, $relation->getRelated());
                $this->assertSame($fk, $relation->getForeignKeyName());
                $this->assertSame($key, $kind === 'BelongsTo' ? $relation->getOwnerKeyName() : $relation->getLocalKeyName());
            }
        }
    }

    /** Explicit assignment is restricted to this trusted test fixture, not HTTP input. */
    private function make(string $class, array $attrs): Model
    {
        $record = new $class();
        $record->forceFill($attrs);
        $this->assertTrue($record->save());
        $record->refresh();
        return $record;
    }

    public function test_synthetic_graph_roundtrips_and_eager_loads_all_relationships(): void
    {
        $t = '2026-12-11T06:00:00+00:00';
        $slot = '2026-12-14T13:00:00+07:00';
        $end = '2026-12-14T13:30:00+07:00';
        $hash = hash('sha256', 'synthetic-model-test');
        $w = $this->make(User::class, ['name'=>'Test Warga','email'=>'model-w@example.test','password'=>'SyntheticTestPassword123','role'=>'WARGA']);
        $k = $this->make(User::class, ['name'=>'Test Kader','email'=>'model-k@example.test','password'=>'SyntheticTestPassword123','role'=>'KADER']);
        $d = $this->make(User::class, ['name'=>'Test Dokter','email'=>'model-d@example.test','password'=>'SyntheticTestPassword123','role'=>'DOKTER']);
        $doctor = $this->make(DoctorProfile::class, ['user_id'=>$d->id,'professional_title'=>'Demo']);
        $patient = $this->make(PatientProfile::class, ['user_id'=>$w->id,'name'=>'Synthetic Adult','sex'=>'F','birth_date'=>'1990-01-01','synthetic_identity'=>'SYNTHETIC-MODEL-001']);
        $child = $this->make(PatientProfile::class, ['name'=>'Synthetic Child','sex'=>'M','birth_date'=>'2020-01-01']);
        $kiosk = $this->make(Kiosk::class, ['code'=>'MODEL-K01','name'=>'Synthetic Kiosk','location'=>'Demo','status'=>'ACTIVE','connectivity'=>'ONLINE','connectivity_observed_at'=>'2026-12-11T13:00:00+07:00']);
        $this->make(KaderAssignment::class, ['user_id'=>$k->id,'kiosk_id'=>$kiosk->id]);
        $device = $this->make(Device::class, ['kiosk_id'=>$kiosk->id,'code'=>'MODEL-D01','device_type'=>'PULSE_OXIMETER','status'=>'READY']);
        $health = $this->make(PatientHealthProfile::class, ['patient_profile_id'=>$patient->id,'recorded_by_user_id'=>$k->id,'version'=>1,'conditions'=>[],'allergies'=>null,'is_pregnant'=>false,'oxygen_target_min'=>'95.00','oxygen_target_max'=>'100.00','recorded_at'=>$t]);
        $day = $this->make(KioskServiceDay::class, ['kiosk_id'=>$kiosk->id,'service_date'=>'2026-12-14','screening_enabled'=>true,'consultation_enabled'=>true]);
        // A second date for the same kiosk must never satisfy the appointment's calendar lookup.
        $otherDay = $this->make(KioskServiceDay::class, ['kiosk_id'=>$kiosk->id,'service_date'=>'2026-12-15','screening_enabled'=>true]);
        $availability = $this->make(DoctorAvailabilitySlot::class, ['doctor_user_id'=>$doctor->user_id,'start_at'=>$slot,'end_at'=>$end,'is_available'=>true]);
        $visit = $this->make(Visit::class, ['patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'patient_health_profile_id'=>$health->id,'screening_plan'=>(object)['parameters'=>['spo2']]]);
        $this->make(Visit::class, ['patient_profile_id'=>$child->id,'kiosk_id'=>$kiosk->id]);
        $session = $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$k->id,'closed_by_user_id'=>$k->id,'patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'kind'=>'SCREENING','opened_at'=>$t,'closed_at'=>'2026-12-11T06:20:00+00:00','close_reason'=>'COMPLETED']);
        $consent = $this->make(Consent::class, ['kiosk_session_id'=>$session->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'SELF','patient_profile_id'=>$patient->id,'purpose'=>'IDENTITY','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $this->make(IdentityVerification::class, ['patient_profile_id'=>$patient->id,'actor_user_id'=>$w->id,'kiosk_session_id'=>$session->id,'consent_id'=>$consent->id,'fixture_key'=>'TEST-FIXTURE','method'=>'MOCK_OCR','status'=>'VERIFIED','outcome_code'=>'SUCCESS','verified_at'=>$t,'created_at'=>$t,'expires_at'=>'2026-12-11T06:15:00+00:00']);
        $guardianSession = $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$k->id,'closed_by_user_id'=>$k->id,'patient_profile_id'=>$child->id,'kind'=>'SCREENING','opened_at'=>$t,'closed_at'=>'2026-12-11T06:20:00+00:00','close_reason'=>'COMPLETED']);
        $guardianConsent = $this->make(Consent::class, ['kiosk_session_id'=>$guardianSession->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'GUARDIAN','patient_profile_id'=>$child->id,'purpose'=>'GUARDIAN','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $this->make(PatientGuardian::class, ['patient_profile_id'=>$child->id,'guardian_user_id'=>$w->id,'verified_by_user_id'=>$k->id,'consent_id'=>$guardianConsent->id,'relationship'=>'Parent','verified_at'=>$t]);
        $this->make(Consent::class, ['kiosk_session_id'=>$session->id,'actor_user_id'=>$k->id,'consenter_user_id'=>$w->id,'consenter_capacity'=>'SELF','patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'purpose'=>'SCREENING','policy_version'=>'demo-1','accepted'=>true,'decided_at'=>$t]);
        $this->make(VisitSymptom::class, ['visit_id'=>$visit->id,'recorded_by_user_id'=>$k->id,'revision'=>1,'symptoms'=>(object)[],'danger_signs'=>(object)['demo'=>false],'observed_at'=>$t]);
        $m1 = $this->make(Measurement::class, ['visit_id'=>$visit->id,'device_id'=>$device->id,'parameter'=>'spo2','unit'=>'%','source'=>'SIMULATED','method'=>'demo','quality'=>'RETRY_REQUIRED','error_reason'=>'synthetic retry','measured_at'=>$t,'payload_hash'=>$hash]);
        $eventId = (string) Str::uuid();
        $m2 = $this->make(Measurement::class, ['id'=>$eventId,'visit_id'=>$visit->id,'device_id'=>$device->id,'recorded_by_user_id'=>$k->id,'prior_event_id'=>$m1->id,'parameter'=>'spo2','value'=>'96.0000','unit'=>'%','source'=>'SIMULATED','method'=>'demo','quality'=>'VALID','measured_at'=>$t,'payload_hash'=>hash('sha256','retry')]);
        $assessment = $this->make(EwsAssessment::class, ['visit_id'=>$visit->id,'revision'=>1,'rule_version'=>'1.0-demo','completeness'=>'INCOMPLETE','evaluation_status'=>'PARTIAL','input_snapshot'=>(object)['rule_evaluations'=>[]],'missing_data'=>['temperature'],'assessed_at'=>$t]);
        $assessment2 = $this->make(EwsAssessment::class, ['visit_id'=>$visit->id,'revision'=>2,'rule_version'=>'1.0-demo','completeness'=>'INCOMPLETE','evaluation_status'=>'PARTIAL','level'=>'YELLOW','input_snapshot'=>(object)[],'missing_data'=>['temperature'],'assessed_at'=>$t]);
        $this->make(EwsFinding::class, ['ews_assessment_id'=>$assessment2->id,'rule_code'=>'MODEL-TEST','level'=>'YELLOW','evidence_snapshot'=>(object)[],'message'=>'Synthetic persistence test only']);
        $this->make(AssistanceRequest::class, ['kiosk_id'=>$kiosk->id,'kiosk_session_id'=>$session->id,'visit_id'=>$visit->id,'requested_by_user_id'=>$w->id,'acknowledged_by_user_id'=>$k->id,'resolved_by_user_id'=>$k->id,'reason'=>'Synthetic test','status'=>'RESOLVED','requested_at'=>$t,'received_at'=>$t,'acknowledged_at'=>$t,'resolved_at'=>$t,'resolution_note'=>'Synthetic test','payload_hash'=>$hash]);
        $this->make(AssistanceRequest::class, ['kiosk_id'=>$kiosk->id,'reason'=>'Synthetic before identification','requested_at'=>$t,'payload_hash'=>hash('sha256','pre-visit')]);
        $booking = $this->make(Appointment::class, ['visit_id'=>$visit->id,'patient_profile_id'=>$patient->id,'kiosk_id'=>$kiosk->id,'doctor_user_id'=>$doctor->user_id,'availability_slot_id'=>$availability->id,'service_date'=>'2026-12-14','booked_by_user_id'=>$w->id,'start_at'=>$slot,'end_at'=>$end,'booked_at'=>$t,'status'=>'IN_PROGRESS','joined_at'=>$slot]);
        $this->make(KioskSession::class, ['kiosk_id'=>$kiosk->id,'opened_by_user_id'=>$w->id,'patient_profile_id'=>$patient->id,'visit_id'=>$visit->id,'appointment_id'=>$booking->id,'kind'=>'CONSULTATION','opened_at'=>$slot]);
        $this->make(ConsultationRecord::class, ['appointment_id'=>$booking->id,'doctor_user_id'=>$doctor->user_id,'revision'=>1,'notes'=>'Synthetic test','recorded_at'=>$slot]);
        $review = $this->make(DoctorReview::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'revision'=>1,'status'=>'COMPLETED','instructions'=>'Synthetic test only','started_at'=>$t,'completed_at'=>$t]);
        $this->make(DoctorReview::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'prior_review_id'=>$review->id,'revision'=>2,'revision_reason'=>'Synthetic correction']);
        $rx = $this->make(Prescription::class, ['visit_id'=>$visit->id,'doctor_review_id'=>$review->id,'doctor_user_id'=>$doctor->user_id,'version'=>1,'status'=>'ISSUED','issued_at'=>$t]);
        $this->make(PrescriptionItem::class, ['prescription_id'=>$rx->id,'line_number'=>1,'medication_name'=>'TEST ITEM — NOT A MEDICATION','dosage_text'=>'Not for use']);
        $this->make(Prescription::class, ['visit_id'=>$visit->id,'doctor_review_id'=>$review->id,'doctor_user_id'=>$doctor->user_id,'prior_prescription_id'=>$rx->id,'version'=>2,'revision_reason'=>'Synthetic correction']);
        $this->make(Referral::class, ['visit_id'=>$visit->id,'doctor_user_id'=>$doctor->user_id,'doctor_review_id'=>$review->id,'facility_name'=>'Synthetic facility','reason'=>'Synthetic test','referred_at'=>$t]);
        $this->make(SynchronizationRecord::class, ['visit_id'=>$visit->id,'device_id'=>$device->id,'event_type'=>'measurement','payload_version'=>'1','target_type'=>'measurement','target_id'=>$m2->id,'payload_hash'=>$hash,'original_at'=>$t]);
        $this->make(AuditLog::class, ['actor_type'=>'HUMAN','actor_user_id'=>$k->id,'action'=>'model.test','resource_type'=>'visit','resource_id'=>$visit->id,'correlation_id'=>(string) Str::uuid(),'metadata'=>(object)['simulated'=>true]]);
        $this->make(AuditLog::class, ['actor_type'=>'DEVICE','actor_device_id'=>$device->id,'action'=>'model.test','resource_type'=>'measurement','resource_id'=>$m2->id,'correlation_id'=>(string) Str::uuid()]);

        // Compare every eager-loaded relation against an independent SQL lookup by the FK.
        foreach ($this->spec() as $table => $s) {
            $class = 'App\\Models\\'.$s['class'];
            $records = $class::with(array_column($s['relationships'], 0))->get();
            $this->assertNotEmpty($records, $table);
            foreach ($records as $record) {
                foreach ($s['relationships'] as [$name, $kind, $target, $fk, $key]) {
                    $this->assertTrue($record->relationLoaded($name));
                    $targetClass = 'App\\Models\\'.$target;
                    $targetModel = new $targetClass();
                    $match = $kind === 'BelongsTo' ? $record->getAttribute($fk) : $record->getAttribute($key);
                    $expected = $match === null ? [] : DB::table($targetModel->getTable())->where($kind === 'BelongsTo' ? $key : $fk, $match)->pluck($targetModel->getKeyName())->map(fn ($id)=>(string)$id)->all();
                    $loaded = $record->getRelation($name);
                    $actual = $kind === 'HasMany' ? $loaded->map(fn ($m)=>(string)$m->getKey())->all() : ($loaded === null ? [] : [(string)$loaded->getKey()]);
                    sort($expected); sort($actual);
                    $this->assertSame($expected, $actual, "$table.$name");
                }
            }
        }
        $this->assertSame($day->id, $booking->serviceDayQuery()->sole()->id);
        $this->assertSame($booking->id, $day->appointmentsQuery()->sole()->id);
        $this->assertSame(0, $otherDay->appointmentsQuery()->count());
        $this->assertSame($d->id, $doctor->getKey());
        $this->assertSame($eventId, $m2->id);
        $this->assertTrue(Str::isUuid($visit->id));
        $this->assertSame('96.0000', $m2->value);
        $this->assertSame(\App\Enums\MeasurementQuality::VALID, $m2->quality);
        $this->assertSame(\App\Enums\ScreeningStatus::PENDING, $visit->status);
        $this->assertNull($m1->value);
        $this->assertNull($assessment->level);
        $this->assertSame([], $health->conditions);
        $this->assertNull($health->allergies);
        $this->assertFalse($health->is_pregnant);
        $this->assertSame('95.00', $health->oxygen_target_min);
        $this->assertInstanceOf(\stdClass::class, $visit->screening_plan);
        $this->assertSame(['temperature'], $assessment->missing_data);
        $this->assertSame('2026-12-14', $booking->service_date->toDateString());
        $this->assertSame('06:00', $booking->start_at->utc()->format('H:i'));
        $this->assertSame('06:00', $kiosk->connectivity_observed_at->utc()->format('H:i'));
        $this->assertInstanceOf(\Carbon\CarbonImmutable::class, $m2->measured_at);
        $this->assertNull($child->user);
        $this->assertArrayNotHasKey('password', $w->toArray());
        $this->assertArrayNotHasKey('payload_hash', $m2->toArray());
        $this->assertArrayNotHasKey('synthetic_identity', $patient->toArray());
    }

    public function test_device_token_persistence_without_enabling_api_access(): void
    {
        $kiosk = $this->make(Kiosk::class, ['code'=>'MODEL-TOKEN','name'=>'Synthetic Kiosk','location'=>'Demo']);
        $device = $this->make(Device::class, ['kiosk_id'=>$kiosk->id,'code'=>'MODEL-TOKEN','device_type'=>'GATEWAY']);
        // Only the isolated test mints a synthetic token. Real issuance/ability enforcement is F1.3.
        $issued = $device->createToken('synthetic-test', ['measurements:write'], now()->addMinutes(5));
        $stored = $issued->accessToken->fresh();
        $this->assertInstanceOf(Device::class, $stored->tokenable);
        $this->assertSame($device->id, $stored->tokenable->id);
        $this->assertTrue($stored->can('measurements:write'));
        $this->assertFalse($stored->can('sync:write'));
        $this->assertSame(1, $device->tokens()->count());
        $this->assertSame(64, strlen($stored->token));
        $this->assertNotSame($issued->plainTextToken, $stored->token);
        $this->assertFalse($device->is_authorized);
    }
}
