# SEHATI F3.3 checkpoint

The local worktree uses `feat/f3-3-retry-manual-assistance` from approved baseline `3f41e02bd67e7a1402088da41236bbce787cbc4d`. F3.1 and F3.2 are closed with qualifications. F3.3.1A supplied the initial config and migration. The consolidated handoff covers F3.3.1B, F3.3.2, local verification, and packaging for approval before repository integration.

## Design and operational boundary

- PD-09 is one initial measurement-group attempt, at most two retries, and a 30-second server deadline for every attempt. New Visits require an attempt. The migration marks pre-existing Visits as legacy and defaults new Visits to managed ingestion. Legacy measurements keep their existing event IDs and hashes. A managed group requires its attempt UUID for every new sensor event.
- The client asks to start a group before triggering the sensor. A Warga needs a current durable session and binding. Kader needs a current durable session and assignment. The server checks the active screened Visit, frozen plan and same-kiosk simulated READY Device. Attempt numbers, deadlines, terminal state and event predecessors come from the server. Duplicate start requests return the original attempt.
- Technical writes retain the F3.2 credential and authorization checks. Replay matches the canonical payload including attempt ID when supplied. Errored or silent attempts terminate their group attempt, and a complete valid result closes it successfully. Pair components use the attempt UUID for acquisition and the same measured timestamp. Exactly 30 seconds is expired.
- `sehati:measurement-timeouts` is scheduled every ten seconds. It can also be run directly against an approved isolated environment. Handling at the next scheduler tick is distinct from the strict measurement deadline. An invalidated Visit is excluded from further clinical escalation. Scheduler execution in deployment remains an operational requirement.
- Exhaustion persists immutable UNAVAILABLE outcomes, queues a simulated Kader request, and records the attempt decision atomically. Effective measurements follow one validated lineage per Visit and parameter. A database unique index prevents branching. Manual fallback records a complete group after exhaustion, with actor, fixed reason, and one prior event per parameter. Manual pair submission is atomic.
- The assistance inbox is assignment scoped. Requests and transitions are audited. Assistance history remains linked after consent withdrawal or release so Kader can acknowledge and resolve it. The Visit-scoped request requires an owned or assigned open Visit. Pre-Visit emergency access, external dispatch, offline handling, live clinical validation, and EWS belong to later phases.
- The accepted F3.2 simulator remains a test client for legacy Visits. Managed synthetic scenarios use the authenticated attempt endpoint followed by Device ingestion. Frontend and browser P09 remain separate.

## Local testing and review gate

Only the guarded empty PostgreSQL 16 `sehati_test` database was migrated. The schema contract expects 33 application tables, 34 physical tables including migration bookkeeping, 367 application columns, and nine migration records. Historical migrations are unchanged. Evidence for this worktree belongs below. Publication, commits and integration require the separate owner review gate.

## Acceptance evidence

The final targeted run passed 46 PHP tests and 12,048 assertions. It covered the five new F3.3 scenarios, the F3.2 measurement feature suite, schema constraints, the foundation route and security checks and resource authorization. JavaScript passed 28 tests with zero failures, cancellations or skips. Vite built successfully into an external directory.

| Group | Backend evidence |
|---|---|
| A. Retry lifecycle | `MeasurementWorkflowTest::test_immutable_lineage_duplicate_delivery_and_pair_consistency` checks sensor authorization, replay, pair consistency and termination on a technically valid abnormal result. |
| B. Timeout and exhaustion | The silent timeout test reconciles each of three attempts and commits one escalation. The partial pair test accepts the first component at second 29, rejects another component at second 30, then exercises exhaustion and pair recovery. |
| C. Immutable lineage | Retry references the earlier failed event. Exhaustion and manual recovery add new records. The paired manual test verifies the entire group and the schema tests verify the new foreign key and uniqueness definitions. |
| D. Idempotency and concurrency | Separate PostgreSQL workers contend on the kiosk lock for different initial requests in the same group. One attempt is persisted. Exact sensor and manual replays produce no additional measurement. |
| E. Manual fallback | An assigned Kader records an exhausted group and receives the effective result after submission. Warga is denied. Partial manual pairs are rejected. |
| F. Assistance lifecycle | A PENDING Visit can request assistance before any reading. Exhaustion creates a Kader request. The test verifies transition order, withdrawal with an open request, and resolution afterward. |
| G. Authorization | Foundation tests exercise the 107-route inventory, CSRF and role boundaries. Resource tests cover foreign kiosks and Visits and lost assignment. Device writes retain F3.2 credentials and resource controls. |
| H. P09 backend | Failure, bounded retries, UNAVAILABLE, Kader acknowledgment, manual input, and validation are verified through backend HTTP and the scheduler command. Actual browser P09 and EWS remain outside this evidence. |

## Source review evidence

PHPUnit 12.5.48 completed the consolidated run in 08:04.763. All 518 tests and 30,849 assertions passed with zero failures, errors, skipped or risky tests. Case and dataset comparison retained all 513 accepted F3.2 case identities and identified five additions. The finish state is ready for independent source review.

The final read-only PostgreSQL 16.16 postflight found all nine migration names matching source, 33 application tables, 34 physical tables, 367 application columns, zero application rows, zero token rows and zero unexpected database clients. No simulator or timeout process remained. Runtime route inventory matched 107 fixture entries. The guarded test database retains the new migration for repeat verification.

The archive holds all tracked and untracked candidates, a SHA-256 manifest, source inventory and sanitized test evidence. This is a local source review checkpoint. Branch publication, PR creation and merge are pending independent approval.

## Independent review corrections

- F33-01 applies acquisition checks before populating effective valid parameters and detailed measurement values. Successful managed pairs require matching lineage heads and a SUCCEEDED attempt. Atomic manual pairs retain their effective values. Legacy behavior is preserved.
- F33-02 adds CANCELLED to the pending F3.3 migration. Withdrawal, cancellation and release close OPEN attempts in the screening transaction and audit each cancellation. The release path already holds kiosk and Visit locks and takes no Device lock for this update. It leaves existing events intact and creates no clinical output or escalation.
- F33-03 uses separate PostgreSQL worker connections queued behind a Device row lock. One ordering admits ingestion at second 29 before the scheduler can reconcile at second 30. The other puts the scheduler first at second 30. The test checks both terminal outcomes, replay, immutable events, exhaustion and assistance cardinality, and the matching audit records.

The correction's targeted run passed 43 PHP cases and 9,277 assertions. It included the new projection, invalidation and contention cases, the schema contract, legacy measurement behavior and screening race coverage. The migration was rolled back and reapplied by path in the guarded empty local test database. The baseline eight migrations were retained. JavaScript passed 28 cases and Vite built successfully into an external directory.

The corrected full run passed 523 PHP tests and 31,371 assertions in 08:17.495 with zero failures, errors, risky cases or skips. All 518 baseline case and dataset identities were retained, with five additional cases. Runtime route verification found 107 application routes. Read-only postflight matched 33 application tables, 367 columns and nine migrations in isolated PostgreSQL 16.16. Application rows, tokens, additional database clients and remaining simulator or timeout processes were all zero. The original source review archive has its previously accepted SHA-256. The corrected archive contains the source inventory, per-file hashes and sanitized targeted and full test evidence.
