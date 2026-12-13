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
CREATE TABLE "consultation_records" (
    "id" bigserial NOT NULL,
    "appointment_id" uuid NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "revision" integer NOT NULL,
    "notes" text,
    "follow_up" text,
    "recorded_at" timestamptz(0) NOT NULL,
    "simulated" boolean NOT NULL DEFAULT true,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consultation_records" ADD CONSTRAINT "uq_consultation_records_01" UNIQUE ("appointment_id","revision")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consultation_records" ADD CONSTRAINT "ck_consultation_records_01" CHECK (revision > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consultation_records" ADD CONSTRAINT "ck_consultation_records_02" CHECK (simulated = true)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consultation_records" ADD CONSTRAINT "fk_consultation_records_01" FOREIGN KEY ("appointment_id") REFERENCES "appointments" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "consultation_records" ADD CONSTRAINT "fk_consultation_records_02" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_consultation_records_01" ON "consultation_records" ("doctor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "doctor_reviews" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "prior_review_id" uuid,
    "revision" integer NOT NULL,
    "status" varchar(16) NOT NULL DEFAULT 'PENDING',
    "instructions" text,
    "follow_up" text,
    "revision_reason" varchar(255),
    "started_at" timestamptz(0),
    "completed_at" timestamptz(0),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "uq_doctor_reviews_01" UNIQUE ("visit_id","revision")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "uq_doctor_reviews_02" UNIQUE ("id","visit_id")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "uq_doctor_reviews_03" UNIQUE ("id","visit_id","doctor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_01" CHECK (revision > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_02" CHECK (status IN ('PENDING','IN_REVIEW','COMPLETED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_03" CHECK ((revision = 1 AND prior_review_id IS NULL) OR (revision > 1 AND prior_review_id IS NOT NULL AND revision_reason IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_04" CHECK (prior_review_id IS NULL OR prior_review_id <> id)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_05" CHECK (status <> 'IN_REVIEW' OR started_at IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "ck_doctor_reviews_06" CHECK ((status = 'COMPLETED' AND started_at IS NOT NULL AND completed_at IS NOT NULL AND completed_at >= started_at AND instructions IS NOT NULL) OR (status <> 'COMPLETED' AND completed_at IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "fk_doctor_reviews_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "fk_doctor_reviews_02" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_reviews" ADD CONSTRAINT "fk_doctor_reviews_03" FOREIGN KEY ("prior_review_id","visit_id") REFERENCES "doctor_reviews" ("id","visit_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_doctor_reviews_01" ON "doctor_reviews" ("doctor_user_id","status")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_doctor_reviews_02" ON "doctor_reviews" ("prior_review_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "prescriptions" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "doctor_review_id" uuid NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "prior_prescription_id" uuid,
    "version" integer NOT NULL,
    "status" varchar(16) NOT NULL DEFAULT 'DRAFT',
    "instructions" text,
    "revision_reason" varchar(255),
    "issued_at" timestamptz(0),
    "cancelled_at" timestamptz(0),
    "cancellation_reason" varchar(255),
    "simulated" boolean NOT NULL DEFAULT true,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "uq_prescriptions_01" UNIQUE ("id","visit_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX "uq_prescriptions_02" ON "prescriptions" ("prior_prescription_id") WHERE prior_prescription_id IS NOT NULL
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_01" CHECK (version > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_02" CHECK (status IN ('DRAFT','ISSUED','CANCELLED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_03" CHECK ((version = 1 AND prior_prescription_id IS NULL) OR (version > 1 AND prior_prescription_id IS NOT NULL AND revision_reason IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_04" CHECK (prior_prescription_id IS NULL OR prior_prescription_id <> id)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_05" CHECK (status <> 'ISSUED' OR issued_at IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_06" CHECK (status <> 'DRAFT' OR issued_at IS NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_07" CHECK ((status = 'CANCELLED' AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL) OR (status <> 'CANCELLED' AND cancelled_at IS NULL AND cancellation_reason IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_08" CHECK (cancelled_at IS NULL OR issued_at IS NULL OR cancelled_at >= issued_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "ck_prescriptions_09" CHECK (simulated = true)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "fk_prescriptions_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "fk_prescriptions_02" FOREIGN KEY ("doctor_review_id","visit_id","doctor_user_id") REFERENCES "doctor_reviews" ("id","visit_id","doctor_user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "fk_prescriptions_03" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescriptions" ADD CONSTRAINT "fk_prescriptions_04" FOREIGN KEY ("prior_prescription_id","visit_id") REFERENCES "prescriptions" ("id","visit_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_prescriptions_01" ON "prescriptions" ("visit_id","status","created_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_prescriptions_02" ON "prescriptions" ("doctor_review_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_prescriptions_03" ON "prescriptions" ("doctor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "prescription_items" (
    "id" bigserial NOT NULL,
    "prescription_id" uuid NOT NULL,
    "line_number" integer NOT NULL,
    "medication_name" varchar(255) NOT NULL,
    "dosage_text" varchar(255) NOT NULL,
    "frequency_text" varchar(255),
    "duration_text" varchar(120),
    "quantity_text" varchar(120),
    "instructions" text,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescription_items" ADD CONSTRAINT "uq_prescription_items_01" UNIQUE ("prescription_id","line_number")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescription_items" ADD CONSTRAINT "ck_prescription_items_01" CHECK (line_number > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "prescription_items" ADD CONSTRAINT "fk_prescription_items_01" FOREIGN KEY ("prescription_id") REFERENCES "prescriptions" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "referrals" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "doctor_review_id" uuid,
    "facility_name" varchar(255) NOT NULL,
    "reason" text NOT NULL,
    "instructions" text,
    "status" varchar(20) NOT NULL DEFAULT 'RECORDED',
    "referred_at" timestamptz(0) NOT NULL,
    "resolved_at" timestamptz(0),
    "resolution_note" text,
    "simulated" boolean NOT NULL DEFAULT true,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "ck_referrals_01" CHECK (status IN ('RECORDED','RESOLVED','CANCELLED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "ck_referrals_02" CHECK ((status = 'RESOLVED' AND resolved_at IS NOT NULL AND resolution_note IS NOT NULL) OR (status <> 'RESOLVED' AND resolved_at IS NULL AND resolution_note IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "ck_referrals_03" CHECK (resolved_at IS NULL OR resolved_at >= referred_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "ck_referrals_04" CHECK (simulated = true)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "fk_referrals_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "fk_referrals_02" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "referrals" ADD CONSTRAINT "fk_referrals_03" FOREIGN KEY ("doctor_review_id","visit_id") REFERENCES "doctor_reviews" ("id","visit_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_referrals_01" ON "referrals" ("visit_id","referred_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_referrals_02" ON "referrals" ("doctor_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_referrals_03" ON "referrals" ("doctor_review_id")
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP TABLE "referrals"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "prescription_items"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "prescriptions"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "doctor_reviews"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "consultation_records"
SQL
        );
    }
};
