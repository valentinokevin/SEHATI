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
ALTER TABLE "users" ADD CONSTRAINT "ck_users_01" CHECK (role IN ('WARGA','KADER','DOKTER'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_profiles" ADD CONSTRAINT "ck_patient_profiles_01" CHECK (sex IS NULL OR sex IN ('F','M'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" ADD COLUMN "connectivity" varchar(16) NOT NULL DEFAULT 'UNKNOWN'
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" ADD COLUMN "connectivity_observed_at" timestamptz(0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" ADD CONSTRAINT "ck_kiosks_01" CHECK (status IN ('INACTIVE','ACTIVE','MAINTENANCE'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" ADD CONSTRAINT "ck_kiosks_02" CHECK (connectivity IN ('UNKNOWN','ONLINE','OFFLINE'))
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kiosks_01" ON "kiosks" ("status")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kader_assignments" ADD COLUMN "is_active" boolean NOT NULL DEFAULT true
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_kader_assignments_01" ON "kader_assignments" ("kiosk_id","is_active")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD COLUMN "patient_health_profile_id" bigint
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD COLUMN "screening_plan" jsonb
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD COLUMN "cancelled_at" timestamptz(0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD COLUMN "cancellation_reason" varchar(255)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "uq_visits_01" UNIQUE ("id","patient_profile_id")
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_01" CHECK (status IN ('PENDING','IN_PROGRESS','COMPLETED','CANCELLED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_02" CHECK (status <> 'IN_PROGRESS' OR started_at IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_03" CHECK ((status = 'COMPLETED' AND started_at IS NOT NULL AND completed_at IS NOT NULL AND completed_at >= started_at) OR (status <> 'COMPLETED' AND completed_at IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_04" CHECK ((status = 'CANCELLED' AND cancelled_at IS NOT NULL AND cancellation_reason IS NOT NULL) OR (status <> 'CANCELLED' AND cancelled_at IS NULL AND cancellation_reason IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_05" CHECK (cancelled_at IS NULL OR started_at IS NULL OR cancelled_at >= started_at)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "ck_visits_06" CHECK (screening_plan IS NULL OR jsonb_typeof(screening_plan) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "fk_visits_04" FOREIGN KEY ("doctor_user_id") REFERENCES "doctor_profiles" ("user_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" ADD CONSTRAINT "fk_visits_05" FOREIGN KEY ("patient_health_profile_id","patient_profile_id") REFERENCES "patient_health_profiles" ("id","patient_profile_id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_visits_01" ON "visits" ("patient_profile_id","created_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_visits_02" ON "visits" ("doctor_user_id","status","created_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_visits_03" ON "visits" ("kiosk_id","status")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_visits_04" ON "visits" ("patient_health_profile_id")
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP INDEX "ix_visits_04"
SQL
        );
        DB::statement(<<<'SQL'
DROP INDEX "ix_visits_03"
SQL
        );
        DB::statement(<<<'SQL'
DROP INDEX "ix_visits_02"
SQL
        );
        DB::statement(<<<'SQL'
DROP INDEX "ix_visits_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "fk_visits_05"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "fk_visits_04"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_06"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_05"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_04"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_03"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_02"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "ck_visits_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP CONSTRAINT "uq_visits_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP COLUMN "cancellation_reason"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP COLUMN "cancelled_at"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP COLUMN "screening_plan"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "visits" DROP COLUMN "patient_health_profile_id"
SQL
        );
        DB::statement(<<<'SQL'
DROP INDEX "ix_kader_assignments_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kader_assignments" DROP COLUMN "is_active"
SQL
        );
        DB::statement(<<<'SQL'
DROP INDEX "ix_kiosks_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" DROP CONSTRAINT "ck_kiosks_02"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" DROP CONSTRAINT "ck_kiosks_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" DROP COLUMN "connectivity_observed_at"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "kiosks" DROP COLUMN "connectivity"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "patient_profiles" DROP CONSTRAINT "ck_patient_profiles_01"
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "users" DROP CONSTRAINT "ck_users_01"
SQL
        );
    }
};
