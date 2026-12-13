<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// F1.2.1: approved DATA_DICTIONARY.md; PostgreSQL-specific DDL.
return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
CREATE TABLE "appointments" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "patient_profile_id" uuid NOT NULL,
    "kiosk_id" bigint NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "availability_slot_id" bigint NOT NULL,
    "service_date" date NOT NULL,
    "booked_by_user_id" bigint NOT NULL,
    "cancelled_by_user_id" bigint,
    "start_at" timestamptz(0) NOT NULL,
    "end_at" timestamptz(0) NOT NULL,
    "status" varchar(16) NOT NULL DEFAULT 'BOOKED',
    "booked_at" timestamptz(0) NOT NULL,
    "joined_at" timestamptz(0),
    "completed_at" timestamptz(0),
    "cancelled_at" timestamptz(0),
    "cancellation_reason" varchar(255),
    "no_show_at" timestamptz(0),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_appointments_01" ON "appointments" ("doctor_user_id","start_at") WHERE status IN ('BOOKED','IN_PROGRESS')
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_appointments_02" ON "appointments" ("kiosk_id","start_at") WHERE status IN ('BOOKED','IN_PROGRESS')
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_appointments_03" ON "appointments" ("patient_profile_id","start_at") WHERE status IN ('BOOKED','IN_PROGRESS')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_01" CHECK (status IN ('BOOKED','IN_PROGRESS','COMPLETED','CANCELLED','NO_SHOW'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_02" CHECK (end_at = start_at + interval '30 minutes')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_03" CHECK (service_date = (start_at AT TIME ZONE 'Asia/Jakarta')::date)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_04" CHECK (booked_at <= start_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_05" CHECK (status NOT IN ('IN_PROGRESS','COMPLETED') OR joined_at IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_06" CHECK ((status = 'COMPLETED' AND completed_at IS NOT NULL AND completed_at >= joined_at) OR (status <> 'COMPLETED' AND completed_at IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_07" CHECK ((status = 'CANCELLED' AND cancelled_at IS NOT NULL AND cancelled_by_user_id IS NOT NULL AND cancellation_reason IS NOT NULL) OR (status <> 'CANCELLED' AND cancelled_at IS NULL AND cancelled_by_user_id IS NULL AND cancellation_reason IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_08" CHECK ((status = 'NO_SHOW' AND no_show_at IS NOT NULL AND no_show_at >= start_at + interval '10 minutes') OR (status <> 'NO_SHOW' AND no_show_at IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "ck_appointments_09" CHECK (status NOT IN ('BOOKED','CANCELLED','NO_SHOW') OR joined_at IS NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_01" FOREIGN KEY ("visit_id","patient_profile_id") REFERENCES "visits" ("id","patient_profile_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_02" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_03" FOREIGN KEY ("kiosk_id") REFERENCES "kiosks" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_04" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_05" FOREIGN KEY ("availability_slot_id","doctor_user_id","start_at") REFERENCES "doctor_availability_slots" ("id","doctor_user_id","start_at") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_06" FOREIGN KEY ("kiosk_id","service_date") REFERENCES "kiosk_service_days" ("kiosk_id","service_date") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_07" FOREIGN KEY ("booked_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "appointments" ADD CONSTRAINT "fk_appointments_08" FOREIGN KEY ("cancelled_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_01" ON "appointments" ("visit_id","booked_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_02" ON "appointments" ("patient_profile_id","start_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_03" ON "appointments" ("doctor_user_id","start_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_04" ON "appointments" ("kiosk_id","start_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_05" ON "appointments" ("availability_slot_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_06" ON "appointments" ("booked_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_07" ON "appointments" ("cancelled_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_appointments_08" ON "appointments" ("kiosk_id","service_date")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "kiosk_sessions" (
    "id" uuid NOT NULL,
    "kiosk_id" bigint NOT NULL,
    "opened_by_user_id" bigint NOT NULL,
    "closed_by_user_id" bigint,
    "patient_profile_id" uuid,
    "visit_id" uuid,
    "appointment_id" uuid,
    "kind" varchar(16) NOT NULL,
    "opened_at" timestamptz(0) NOT NULL,
    "closed_at" timestamptz(0),
    "close_reason" varchar(32),
    "handover_note" text,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_kiosk_sessions_01" ON "kiosk_sessions" ("kiosk_id") WHERE closed_at IS NULL
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "ck_kiosk_sessions_01" CHECK (kind IN ('SCREENING','CONSULTATION'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "ck_kiosk_sessions_02" CHECK ((kind = 'SCREENING' AND appointment_id IS NULL) OR (kind = 'CONSULTATION' AND appointment_id IS NOT NULL AND visit_id IS NOT NULL AND patient_profile_id IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "ck_kiosk_sessions_03" CHECK (visit_id IS NULL OR patient_profile_id IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "ck_kiosk_sessions_04" CHECK ((closed_at IS NULL AND closed_by_user_id IS NULL AND close_reason IS NULL) OR (closed_at IS NOT NULL AND closed_at >= opened_at AND closed_by_user_id IS NOT NULL AND close_reason IN ('COMPLETED','CANCELLED','HANDOVER') AND close_reason IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "ck_kiosk_sessions_05" CHECK (close_reason IS DISTINCT FROM 'HANDOVER' OR handover_note IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_01" FOREIGN KEY ("kiosk_id") REFERENCES "kiosks" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_02" FOREIGN KEY ("opened_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_03" FOREIGN KEY ("closed_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_04" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_05" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_sessions" ADD CONSTRAINT "fk_kiosk_sessions_06" FOREIGN KEY ("appointment_id") REFERENCES "appointments" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_01" ON "kiosk_sessions" ("kiosk_id","opened_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_02" ON "kiosk_sessions" ("patient_profile_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_03" ON "kiosk_sessions" ("visit_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_04" ON "kiosk_sessions" ("appointment_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_05" ON "kiosk_sessions" ("opened_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosk_sessions_06" ON "kiosk_sessions" ("closed_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "consents" (
    "id" uuid NOT NULL,
    "kiosk_session_id" uuid NOT NULL,
    "actor_user_id" bigint NOT NULL,
    "consenter_user_id" bigint,
    "consenter_capacity" varchar(24) NOT NULL,
    "patient_profile_id" uuid,
    "visit_id" uuid,
    "purpose" varchar(24) NOT NULL,
    "policy_version" varchar(40) NOT NULL,
    "accepted" boolean NOT NULL,
    "decided_at" timestamptz(0) NOT NULL,
    "revoked_at" timestamptz(0),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "ck_consents_01" CHECK (purpose IN ('IDENTITY','SCREENING','GUARDIAN'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "ck_consents_02" CHECK (consenter_capacity IN ('SELF','GUARDIAN','RECORDED_SUBJECT'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "ck_consents_03" CHECK ((consenter_capacity IN ('SELF','GUARDIAN') AND consenter_user_id IS NOT NULL) OR (consenter_capacity = 'RECORDED_SUBJECT' AND consenter_user_id IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "ck_consents_04" CHECK (visit_id IS NULL OR (patient_profile_id IS NOT NULL AND accepted = true))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "ck_consents_05" CHECK (revoked_at IS NULL OR (accepted = true AND revoked_at >= decided_at))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "fk_consents_01" FOREIGN KEY ("kiosk_session_id") REFERENCES "kiosk_sessions" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "fk_consents_02" FOREIGN KEY ("actor_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "fk_consents_03" FOREIGN KEY ("consenter_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "fk_consents_04" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consents" ADD CONSTRAINT "fk_consents_05" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consents_01" ON "consents" ("kiosk_session_id","purpose","decided_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consents_02" ON "consents" ("visit_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consents_03" ON "consents" ("patient_profile_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consents_04" ON "consents" ("actor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consents_05" ON "consents" ("consenter_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "identity_verifications" (
    "id" uuid NOT NULL,
    "patient_profile_id" uuid,
    "actor_user_id" bigint NOT NULL,
    "kiosk_session_id" uuid NOT NULL,
    "consent_id" uuid NOT NULL,
    "fixture_key" varchar(100) NOT NULL,
    "method" varchar(32) NOT NULL,
    "status" varchar(16) NOT NULL DEFAULT 'PENDING',
    "outcome_code" varchar(40),
    "synthetic_identity" varchar(255),
    "verified_at" timestamptz(0),
    "expires_at" timestamptz(0) NOT NULL,
    "consumed_at" timestamptz(0),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_01" CHECK (status IN ('PENDING','VERIFIED','FAILED','EXPIRED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_02" CHECK (method IN ('MOCK_OCR','GUARDIAN'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_03" CHECK (expires_at = created_at + interval '15 minutes')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_04" CHECK (verified_at IS NULL OR (verified_at >= created_at AND verified_at < expires_at))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_05" CHECK (status NOT IN ('VERIFIED','EXPIRED') OR verified_at IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "ck_identity_verifications_06" CHECK (consumed_at IS NULL OR (verified_at IS NOT NULL AND consumed_at >= verified_at AND consumed_at < expires_at))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "fk_identity_verifications_01" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "fk_identity_verifications_02" FOREIGN KEY ("actor_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "fk_identity_verifications_03" FOREIGN KEY ("kiosk_session_id") REFERENCES "kiosk_sessions" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "identity_verifications" ADD CONSTRAINT "fk_identity_verifications_04" FOREIGN KEY ("consent_id") REFERENCES "consents" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_identity_verifications_01" ON "identity_verifications" ("kiosk_session_id","status")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_identity_verifications_02" ON "identity_verifications" ("status","expires_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_identity_verifications_03" ON "identity_verifications" ("patient_profile_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_identity_verifications_04" ON "identity_verifications" ("consent_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_identity_verifications_05" ON "identity_verifications" ("actor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "patient_guardians" (
    "id" bigserial NOT NULL,
    "patient_profile_id" uuid NOT NULL,
    "guardian_user_id" bigint NOT NULL,
    "verified_by_user_id" bigint NOT NULL,
    "consent_id" uuid NOT NULL,
    "relationship" varchar(80) NOT NULL,
    "verified_at" timestamptz(0) NOT NULL,
    "revoked_at" timestamptz(0),
    "revocation_reason" varchar(255),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_patient_guardians_01" ON "patient_guardians" ("patient_profile_id","guardian_user_id") WHERE revoked_at IS NULL
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_guardians" ADD CONSTRAINT "ck_patient_guardians_01" CHECK (revoked_at IS NULL OR (revoked_at >= verified_at AND revocation_reason IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_guardians" ADD CONSTRAINT "fk_patient_guardians_01" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_guardians" ADD CONSTRAINT "fk_patient_guardians_02" FOREIGN KEY ("guardian_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_guardians" ADD CONSTRAINT "fk_patient_guardians_03" FOREIGN KEY ("verified_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_guardians" ADD CONSTRAINT "fk_patient_guardians_04" FOREIGN KEY ("consent_id") REFERENCES "consents" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_patient_guardians_01" ON "patient_guardians" ("guardian_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_patient_guardians_02" ON "patient_guardians" ("verified_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_patient_guardians_03" ON "patient_guardians" ("consent_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_patient_guardians_04" ON "patient_guardians" ("patient_profile_id")
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP TABLE "patient_guardians"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "identity_verifications"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "consents"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "kiosk_sessions"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "appointments"
SQL
        );
    }
};
