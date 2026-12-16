<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'SEHATI schema requires PostgreSQL.'
            );
        }

        DB::statement('ALTER TABLE visits ADD COLUMN managed_measurements boolean NOT NULL DEFAULT false');
        DB::statement('ALTER TABLE visits ALTER COLUMN managed_measurements SET DEFAULT true');

        DB::statement(<<<'SQL'
CREATE TABLE measurement_retry_attempts (
    id uuid PRIMARY KEY,
    visit_id uuid NOT NULL,
    device_id bigint NOT NULL,
    requested_by_user_id bigint NOT NULL,
    measurement_group varchar(32) NOT NULL,
    attempt_number smallint NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'OPEN',
    started_at timestamptz(0) NOT NULL,
    deadline_at timestamptz(0) NOT NULL,
    finished_at timestamptz(0),
    created_at timestamptz(0) NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_retry_visit
        FOREIGN KEY (visit_id)
        REFERENCES visits (id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_retry_device
        FOREIGN KEY (device_id)
        REFERENCES devices (id)
        ON DELETE RESTRICT,

    CONSTRAINT fk_retry_requester
        FOREIGN KEY (requested_by_user_id)
        REFERENCES users (id)
        ON DELETE RESTRICT,

    CONSTRAINT uq_retry_attempt
        UNIQUE (
            visit_id,
            measurement_group,
            attempt_number
        ),

    CONSTRAINT ck_retry_group
        CHECK (measurement_group <> ''),

    CONSTRAINT ck_retry_number
        CHECK (attempt_number IN (0, 1, 2)),

    CONSTRAINT ck_retry_status
        CHECK (
            status IN (
                'OPEN',
                'SUCCEEDED',
                'FAILED',
                'TIMED_OUT',
                'CANCELLED'
            )
        ),

    CONSTRAINT ck_retry_deadline
        CHECK (
            deadline_at =
                started_at + INTERVAL '30 seconds'
        ),

    CONSTRAINT ck_retry_finished
        CHECK (
            (
                status = 'OPEN'
                AND finished_at IS NULL
            )
            OR
            (
                status <> 'OPEN'
                AND finished_at IS NOT NULL
                AND finished_at >= started_at
            )
        ),

    CONSTRAINT ck_retry_completion_time
        CHECK (
            status NOT IN ('SUCCEEDED', 'FAILED')
            OR finished_at < deadline_at
        ),

    CONSTRAINT ck_retry_timeout_time
        CHECK (
            status <> 'TIMED_OUT'
            OR finished_at >= deadline_at
        )
)
SQL
        );

        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX uq_retry_open_group
ON measurement_retry_attempts (
    visit_id,
    measurement_group
)
WHERE status = 'OPEN'
SQL
        );

        DB::statement(<<<'SQL'
ALTER TABLE measurement_retry_attempts
ADD CONSTRAINT uq_retry_identity
UNIQUE (id, visit_id, device_id)
SQL
        );

        DB::statement(<<<'SQL'
ALTER TABLE measurements
ADD COLUMN retry_attempt_id uuid
SQL
        );

        DB::statement(<<<'SQL'
ALTER TABLE measurements
ADD CONSTRAINT fk_measurement_retry_attempt
FOREIGN KEY (retry_attempt_id, visit_id, device_id)
REFERENCES measurement_retry_attempts
    (id, visit_id, device_id)
ON DELETE RESTRICT
SQL
        );

        DB::statement(<<<'SQL'
ALTER TABLE measurements
ADD CONSTRAINT ck_measurement_retry_source
CHECK (
    retry_attempt_id IS NULL
    OR (
        device_id IS NOT NULL
        AND source = 'SIMULATED'
    )
)
SQL
        );

        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX uq_measurement_retry_parameter
ON measurements (retry_attempt_id, parameter)
WHERE retry_attempt_id IS NOT NULL
SQL
        );

        DB::statement(<<<'SQL'
CREATE UNIQUE INDEX uq_measurement_prior_event
ON measurements (prior_event_id)
WHERE prior_event_id IS NOT NULL
SQL
        );

        DB::statement(<<<'SQL'
CREATE INDEX ix_retry_device
ON measurement_retry_attempts (device_id)
SQL
        );

        DB::statement(<<<'SQL'
CREATE INDEX ix_retry_requester
ON measurement_retry_attempts (requested_by_user_id)
SQL
        );

        DB::statement(<<<'SQL'
CREATE INDEX ix_retry_open_deadline
ON measurement_retry_attempts (deadline_at)
WHERE status = 'OPEN'
SQL
        );
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            throw new RuntimeException(
                'SEHATI schema requires PostgreSQL.'
            );
        }

        DB::statement('ALTER TABLE visits DROP COLUMN managed_measurements');
        DB::statement('DROP INDEX uq_measurement_prior_event');

        DB::statement(
            'ALTER TABLE measurements DROP COLUMN retry_attempt_id'
        );

        DB::statement(
            'DROP TABLE measurement_retry_attempts'
        );
    }
};
