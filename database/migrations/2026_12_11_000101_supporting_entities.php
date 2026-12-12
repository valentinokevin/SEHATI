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
CREATE TABLE "doctor_profiles" (
    "user_id" bigint NOT NULL,
    "professional_title" varchar(80),
    "specialization" varchar(120),
    "facility_name" varchar(255),
    "is_active" boolean NOT NULL DEFAULT true,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("user_id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_profiles" ADD CONSTRAINT "fk_doctor_profiles_01" FOREIGN KEY ("user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "devices" (
    "id" bigserial NOT NULL,
    "kiosk_id" bigint NOT NULL,
    "code" varchar(100) NOT NULL,
    "device_type" varchar(32) NOT NULL,
    "status" varchar(20) NOT NULL DEFAULT 'DISCONNECTED',
    "is_authorized" boolean NOT NULL DEFAULT false,
    "last_seen_at" timestamptz(0),
    "status_reason" varchar(255),
    "simulated" boolean NOT NULL DEFAULT true,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "devices" ADD CONSTRAINT "uq_devices_01" UNIQUE ("code")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "devices" ADD CONSTRAINT "ck_devices_01" CHECK (status IN ('DISCONNECTED','READY','ERROR'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "devices" ADD CONSTRAINT "ck_devices_02" CHECK (device_type IN ('BLOOD_PRESSURE','PULSE_OXIMETER','THERMOMETER','SCALE','HEIGHT','GATEWAY'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "devices" ADD CONSTRAINT "ck_devices_03" CHECK (simulated = true)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "devices" ADD CONSTRAINT "fk_devices_01" FOREIGN KEY ("kiosk_id") REFERENCES "kiosks" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_devices_01" ON "devices" ("kiosk_id","status")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "patient_health_profiles" (
    "id" bigserial NOT NULL,
    "patient_profile_id" uuid NOT NULL,
    "recorded_by_user_id" bigint NOT NULL,
    "version" integer NOT NULL,
    "conditions" jsonb,
    "routine_medications" jsonb,
    "allergies" jsonb,
    "special_conditions" jsonb,
    "is_pregnant" boolean,
    "is_postpartum" boolean,
    "oxygen_target_min" numeric(5,2),
    "oxygen_target_max" numeric(5,2),
    "context_notes" text,
    "recorded_at" timestamptz(0) NOT NULL,
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "uq_patient_health_profiles_01" UNIQUE ("patient_profile_id","version")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "uq_patient_health_profiles_02" UNIQUE ("id","patient_profile_id")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_01" CHECK (version > 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_02" CHECK (conditions IS NULL OR jsonb_typeof(conditions) = 'array')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_03" CHECK (routine_medications IS NULL OR jsonb_typeof(routine_medications) = 'array')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_04" CHECK (allergies IS NULL OR jsonb_typeof(allergies) = 'array')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_05" CHECK (special_conditions IS NULL OR jsonb_typeof(special_conditions) = 'array')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "ck_patient_health_profiles_06" CHECK ((oxygen_target_min IS NULL AND oxygen_target_max IS NULL) OR (oxygen_target_min IS NOT NULL AND oxygen_target_max IS NOT NULL AND oxygen_target_min >= 0 AND oxygen_target_max <= 100 AND oxygen_target_min <= oxygen_target_max))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "fk_patient_health_profiles_01" FOREIGN KEY ("patient_profile_id") REFERENCES "patient_profiles" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_health_profiles" ADD CONSTRAINT "fk_patient_health_profiles_02" FOREIGN KEY ("recorded_by_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_patient_health_profiles_01" ON "patient_health_profiles" ("recorded_by_user_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "kiosk_service_days" (
    "id" bigserial NOT NULL,
    "kiosk_id" bigint NOT NULL,
    "service_date" date NOT NULL,
    "screening_enabled" boolean NOT NULL DEFAULT false,
    "consultation_enabled" boolean NOT NULL DEFAULT false,
    "closure_reason" varchar(255),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_service_days" ADD CONSTRAINT "uq_kiosk_service_days_01" UNIQUE ("kiosk_id","service_date")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosk_service_days" ADD CONSTRAINT "fk_kiosk_service_days_01" FOREIGN KEY ("kiosk_id") REFERENCES "kiosks" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "doctor_availability_slots" (
    "id" bigserial NOT NULL,
    "doctor_user_id" bigint NOT NULL,
    "start_at" timestamptz(0) NOT NULL,
    "end_at" timestamptz(0) NOT NULL,
    "is_available" boolean NOT NULL DEFAULT false,
    "unavailability_reason" varchar(255),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "uq_doctor_availability_slots_01" UNIQUE ("doctor_user_id","start_at")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "uq_doctor_availability_slots_02" UNIQUE ("id","doctor_user_id","start_at")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "ck_doctor_availability_slots_01" CHECK (end_at = start_at + interval '30 minutes')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "ck_doctor_availability_slots_02" CHECK ((start_at AT TIME ZONE 'Asia/Jakarta')::time IN (TIME '13:00',TIME '13:30',TIME '14:00',TIME '14:30',TIME '15:00',TIME '15:30'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "ck_doctor_availability_slots_03" CHECK (extract(isodow from start_at AT TIME ZONE 'Asia/Jakarta') BETWEEN 1 AND 5)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "doctor_availability_slots" ADD CONSTRAINT "fk_doctor_availability_slots_01" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP TABLE "doctor_availability_slots"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "kiosk_service_days"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "patient_health_profiles"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "devices"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "doctor_profiles"
SQL
        );
    }
};
