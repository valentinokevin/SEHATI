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
CREATE TABLE "visit_symptoms" (
    "id" bigserial NOT NULL,
    "visit_id" uuid NOT NULL,
    "recorded_by_user_id" bigint NOT NULL,
    "revision" integer NOT NULL,
    "chief_complaint" text,
    "onset_at" timestamptz(0),
    "duration_text" varchar(120),
    "severity" varchar(40),
    "condition_change" varchar(80),
    "symptoms" jsonb,
    "danger_signs" jsonb,
    "kader_observations" text,
    "observed_at" timestamptz(0) NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "uq_visit_symptoms_01" UNIQUE ("visit_id","revision")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "ck_visit_symptoms_01" CHECK (revision > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "ck_visit_symptoms_02" CHECK (onset_at IS NULL OR onset_at <= observed_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "ck_visit_symptoms_03" CHECK (symptoms IS NULL OR jsonb_typeof(symptoms) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "ck_visit_symptoms_04" CHECK (danger_signs IS NULL OR jsonb_typeof(danger_signs) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "fk_visit_symptoms_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visit_symptoms" ADD CONSTRAINT "fk_visit_symptoms_02" FOREIGN KEY ("recorded_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_visit_symptoms_01" ON "visit_symptoms" ("recorded_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "measurements" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "device_id" bigint,
    "recorded_by_user_id" bigint,
    "prior_event_id" uuid,
    "acquisition_id" uuid,
    "parameter" varchar(32) NOT NULL,
    "value" numeric(12,4),
    "unit" varchar(16) NOT NULL,
    "source" varchar(16) NOT NULL,
    "method" varchar(80) NOT NULL,
    "quality" varchar(20) NOT NULL DEFAULT 'RETRY_REQUIRED',
    "error_reason" varchar(255),
    "measured_at" timestamptz(0) NOT NULL,
    "received_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "payload_hash" varchar(64) NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "uq_measurements_01" UNIQUE ("id","visit_id","parameter")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_01" CHECK (source IN ('IOT','MANUAL','SIMULATED','EXTERNAL'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_02" CHECK (quality IN ('VALID','RETRY_REQUIRED','UNAVAILABLE'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_03" CHECK (quality <> 'VALID' OR value IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_04" CHECK (quality = 'VALID' OR error_reason IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_05" CHECK (quality <> 'UNAVAILABLE' OR value IS NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_06" CHECK (source NOT IN ('IOT','SIMULATED') OR device_id IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_07" CHECK (source NOT IN ('MANUAL','EXTERNAL') OR recorded_by_user_id IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_08" CHECK (prior_event_id IS NULL OR prior_event_id <> id)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "ck_measurements_09" CHECK (payload_hash ~ '^[0-9a-f]{64}$')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "fk_measurements_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "fk_measurements_02" FOREIGN KEY ("device_id") REFERENCES "devices" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "fk_measurements_03" FOREIGN KEY ("recorded_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "measurements" ADD CONSTRAINT "fk_measurements_04" FOREIGN KEY ("prior_event_id","visit_id","parameter") REFERENCES "measurements" ("id","visit_id","parameter") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_measurements_01" ON "measurements" ("visit_id","parameter","measured_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_measurements_02" ON "measurements" ("acquisition_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_measurements_03" ON "measurements" ("device_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_measurements_04" ON "measurements" ("recorded_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_measurements_05" ON "measurements" ("prior_event_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "ews_assessments" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "revision" integer NOT NULL,
    "rule_version" varchar(40) NOT NULL,
    "completeness" varchar(16) NOT NULL DEFAULT 'INCOMPLETE',
    "evaluation_status" varchar(20) NOT NULL DEFAULT 'NOT_EVALUATED',
    "level" varchar(8),
    "input_snapshot" jsonb NOT NULL,
    "missing_data" jsonb NOT NULL DEFAULT '[]'::jsonb,
    "clinical_validation" boolean NOT NULL DEFAULT false,
    "assessed_at" timestamptz(0) NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "uq_ews_assessments_01" UNIQUE ("visit_id","revision")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_01" CHECK (revision > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_02" CHECK (completeness IN ('INCOMPLETE','COMPLETE'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_03" CHECK (evaluation_status IN ('NOT_EVALUATED','PARTIAL','EVALUATED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_04" CHECK (level IS NULL OR level IN ('RED','YELLOW','GREEN'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_05" CHECK (evaluation_status <> 'NOT_EVALUATED' OR level IS NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_06" CHECK (level IS DISTINCT FROM 'GREEN' OR (completeness = 'COMPLETE' AND evaluation_status = 'EVALUATED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_07" CHECK (jsonb_typeof(input_snapshot) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_08" CHECK (jsonb_typeof(missing_data) = 'array')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "ck_ews_assessments_09" CHECK (clinical_validation = false)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_assessments" ADD CONSTRAINT "fk_ews_assessments_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "ews_findings" (
    "id" bigserial NOT NULL,
    "ews_assessment_id" uuid NOT NULL,
    "rule_code" varchar(40) NOT NULL,
    "level" varchar(8) NOT NULL,
    "evidence_snapshot" jsonb NOT NULL,
    "message" text NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_findings" ADD CONSTRAINT "uq_ews_findings_01" UNIQUE ("ews_assessment_id","rule_code")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_findings" ADD CONSTRAINT "ck_ews_findings_01" CHECK (level IN ('RED','YELLOW','GREEN'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_findings" ADD CONSTRAINT "ck_ews_findings_02" CHECK (jsonb_typeof(evidence_snapshot) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "ews_findings" ADD CONSTRAINT "fk_ews_findings_01" FOREIGN KEY ("ews_assessment_id") REFERENCES "ews_assessments" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "assistance_requests" (
    "id" uuid NOT NULL,
    "kiosk_id" bigint NOT NULL,
    "kiosk_session_id" uuid,
    "visit_id" uuid,
    "requested_by_user_id" bigint,
    "acknowledged_by_user_id" bigint,
    "resolved_by_user_id" bigint,
    "reason" text NOT NULL,
    "status" varchar(20) NOT NULL DEFAULT 'REQUESTED',
    "requested_at" timestamptz(0) NOT NULL,
    "received_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "acknowledged_at" timestamptz(0),
    "resolved_at" timestamptz(0),
    "resolution_note" text,
    "payload_hash" varchar(64) NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_01" CHECK (status IN ('REQUESTED','ACKNOWLEDGED','RESOLVED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_02" CHECK ((acknowledged_at IS NULL) = (acknowledged_by_user_id IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_03" CHECK ((resolved_at IS NULL) = (resolved_by_user_id IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_04" CHECK ((status = 'REQUESTED' AND acknowledged_at IS NULL AND resolved_at IS NULL) OR (status = 'ACKNOWLEDGED' AND acknowledged_at IS NOT NULL AND resolved_at IS NULL) OR (status = 'RESOLVED' AND acknowledged_at IS NOT NULL AND resolved_at IS NOT NULL AND resolution_note IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_05" CHECK (resolved_at IS NULL OR resolved_at >= acknowledged_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_06" CHECK (acknowledged_at IS NULL OR acknowledged_at >= received_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "ck_assistance_requests_07" CHECK (payload_hash ~ '^[0-9a-f]{64}$')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_01" FOREIGN KEY ("kiosk_id") REFERENCES "kiosks" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_02" FOREIGN KEY ("kiosk_session_id") REFERENCES "kiosk_sessions" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_03" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_04" FOREIGN KEY ("requested_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_05" FOREIGN KEY ("acknowledged_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "assistance_requests" ADD CONSTRAINT "fk_assistance_requests_06" FOREIGN KEY ("resolved_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_01" ON "assistance_requests" ("kiosk_id","status","requested_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_02" ON "assistance_requests" ("kiosk_session_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_03" ON "assistance_requests" ("visit_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_04" ON "assistance_requests" ("requested_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_05" ON "assistance_requests" ("acknowledged_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_assistance_requests_06" ON "assistance_requests" ("resolved_by_user_id")
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP TABLE "assistance_requests"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "ews_findings"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "ews_assessments"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "measurements"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "visit_symptoms"
SQL
        );
    }
};
