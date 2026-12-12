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
CREATE TABLE "synchronization_records" (
    "id" uuid NOT NULL,
    "visit_id" uuid NOT NULL,
    "device_id" bigint,
    "event_type" varchar(40) NOT NULL,
    "payload_version" varchar(40) NOT NULL,
    "target_type" varchar(40) NOT NULL,
    "target_id" varchar(64) NOT NULL,
    "payload_hash" varchar(64) NOT NULL,
    "original_at" timestamptz(0) NOT NULL,
    "received_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "sync_status" varchar(20) NOT NULL DEFAULT 'PENDING',
    "synced_at" timestamptz(0),
    "attempt_count" integer NOT NULL DEFAULT 0,
    "last_attempt_at" timestamptz(0),
    "error_code" varchar(80),
    "rme_status" varchar(16) NOT NULL DEFAULT 'NOT_SENT',
    "rme_attempt_count" integer NOT NULL DEFAULT 0,
    "rme_last_attempt_at" timestamptz(0),
    "rme_reference" varchar(100),
    "rme_accepted_at" timestamptz(0),
    "rme_error_code" varchar(80),
    "created_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "updated_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_01" CHECK (sync_status IN ('PENDING','SENDING','SYNCED','FAILED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_02" CHECK (rme_status IN ('NOT_SENT','PENDING','ACCEPTED','FAILED'))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_03" CHECK (attempt_count >= 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_04" CHECK (rme_attempt_count >= 0)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_05" CHECK (payload_hash ~ '^[0-9a-f]{64}$')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_06" CHECK ((sync_status = 'SYNCED') = (synced_at IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_07" CHECK (sync_status <> 'FAILED' OR error_code IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_08" CHECK (rme_status <> 'ACCEPTED' OR (sync_status = 'SYNCED' AND rme_reference IS NOT NULL AND rme_accepted_at IS NOT NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "ck_synchronization_records_09" CHECK (rme_status <> 'FAILED' OR rme_error_code IS NOT NULL)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "fk_synchronization_records_01" FOREIGN KEY ("visit_id") REFERENCES "visits" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "synchronization_records" ADD CONSTRAINT "fk_synchronization_records_02" FOREIGN KEY ("device_id") REFERENCES "devices" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_synchronization_records_01" ON "synchronization_records" ("visit_id","received_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_synchronization_records_02" ON "synchronization_records" ("sync_status","last_attempt_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_synchronization_records_03" ON "synchronization_records" ("rme_status","rme_last_attempt_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_synchronization_records_04" ON "synchronization_records" ("device_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_synchronization_records_05" ON "synchronization_records" ("target_type","target_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE TABLE "audit_logs" (
    "id" bigserial NOT NULL,
    "actor_type" varchar(16) NOT NULL,
    "actor_user_id" bigint,
    "actor_device_id" bigint,
    "action" varchar(80) NOT NULL,
    "resource_type" varchar(50) NOT NULL,
    "resource_id" varchar(64) NOT NULL,
    "correlation_id" uuid NOT NULL,
    "occurred_at" timestamptz(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    "metadata" jsonb,
    PRIMARY KEY ("id")
)
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "audit_logs" ADD CONSTRAINT "ck_audit_logs_01" CHECK ((actor_type = 'HUMAN' AND actor_user_id IS NOT NULL AND actor_device_id IS NULL) OR (actor_type = 'DEVICE' AND actor_user_id IS NULL AND actor_device_id IS NOT NULL) OR (actor_type = 'SYSTEM' AND actor_user_id IS NULL AND actor_device_id IS NULL))
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "audit_logs" ADD CONSTRAINT "ck_audit_logs_02" CHECK (metadata IS NULL OR jsonb_typeof(metadata) = 'object')
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "audit_logs" ADD CONSTRAINT "fk_audit_logs_01" FOREIGN KEY ("actor_user_id") REFERENCES "users" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
ALTER TABLE "audit_logs" ADD CONSTRAINT "fk_audit_logs_02" FOREIGN KEY ("actor_device_id") REFERENCES "devices" ("id") ON DELETE RESTRICT ON UPDATE NO ACTION
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_audit_logs_01" ON "audit_logs" ("resource_type","resource_id","occurred_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_audit_logs_02" ON "audit_logs" ("correlation_id")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_audit_logs_03" ON "audit_logs" ("actor_user_id","occurred_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_audit_logs_04" ON "audit_logs" ("actor_device_id","occurred_at")
SQL
        );
        DB::statement(<<<'SQL'
CREATE INDEX "ix_audit_logs_05" ON "audit_logs" ("occurred_at")
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException('SEHATI schema requires PostgreSQL.');
        }
        DB::statement(<<<'SQL'
DROP TABLE "audit_logs"
SQL
        );
        DB::statement(<<<'SQL'
DROP TABLE "synchronization_records"
SQL
        );
    }
};
