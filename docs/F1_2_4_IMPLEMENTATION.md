# F1.2.4 — Database Testing & Acceptance

Status: implementation prepared; local execution and user acceptance pending. Baseline: `39fd87214bd5fc91483d8865463d129edf83dcf8` plus accepted F1.2.1–F1.2.3 (71 changed files). F1.2.3 evidence: 20 tests, 2418 assertions, all application tables empty. No change to migration, model, factory, seeder, master, routes, or CI configuration.

## Test register

| ID | Scope | Evidence |
|---|---|---|
| DBT-01 | 32 tables, 354 columns, 32 primary keys, eight migration records; default, type and nullability, 195 new and 12 baseline FK/unique constraints, 73 new explicit indexes | Catalog test; F1.2.1 verification before/after |
| DBT-02 | PK and FK rejection | Named SQLSTATE 23505/23503 probes; catalog all 72 FKs |
| DBT-03 | Required columns | 226 SQLSTATE 23502 probes with column name; valid graph across 32 tables |
| DBT-04 | Business unique constraints | Duplicate probes, six partial unique indexes, support/composite unique key catalog checks |
| DBT-05 | CHECK constraints | 112 individually targeted SQLSTATE 23514 cases, stored in database_constraint_cases.json |
| DBT-06 | Composite FKs | Nine mismatched-parent cases |
| DBT-07 | Identity, guardian, consent | CHECK, FK, active guardian unique and revoked historical positive case |
| DBT-08 | Kiosk occupancy | Active kiosk conflict; closed and reopened historical session |
| DBT-09 | Measurements | Event UUID, provenance, quality, prior event FK, restrictive deletion |
| DBT-10 | EWS | Invalid GREEN/incomplete and synthetic persisted valid shapes; no engine validation |
| DBT-11 | Appointment | Isolated doctor/kiosk/patient conflicts, valid independent and terminal historical rows |
| DBT-12 | Clinical/revision | Review, prescription, referral shape and relation constraints; no clinical validation |
| DBT-13 | Sync/audit | Shape, actor, hash and FK constraints; no delivery claims |
| DBT-14 | Full suite and migration cycle | 27 expected tests; original 20 preserved; zero residual records, protected files, rollback/reapply in isolated outer transaction |

All rejection probes use nested transactions/savepoints, QueryException SQLSTATE and named diagnostics; the test also confirms the connection remains usable. All rows are synthetic, and outer test transactions roll back. Required-column probes run via query builder, not Eloquent validation. Catalog verification checks constraint existence, columns and referenced keys, FK actions, index uniqueness and predicate presence; exact SQL predicate equivalence is not claimed. Six partial indexes are exercised through behavior. Single-column foreign keys with overlapping keys and support unique keys are not all independently violated: catalog coverage is distinguished from behavioral coverage. The fixture graph contains intentionally synthetic shape-only records, not authorized workflow output. No clinical data, issued operational tokens or delivery claims. Sequence counters are not transactional.

## Execution

Use the newest installer only. Previous installer F1.2.2 intentionally rejects F1.2.3 changes. Before installing, verify F1.2.3 with its own installer and the existing F1.2.1 database verification harness. Then install this package, verify, execute local cycle harness, run full PHPUnit, verify database and files again. No manual migration, reset, seed, staging, commit, push or deploy. Local PostgreSQL 16 `sehati_test` only; cycle harness refuses other environments. Existing CI runtime tests are not run here; application-level authorization, all business transitions, booking race/concurrency and EWS engine remain future checkpoints.

## Acceptance

Require successful install and verify, `RESULT: F1.2.4 MIGRATION CYCLE PASSED`, `OK (27 tests, ... assertions)`, final F1.2.1 migration verify and F1.2.4 installer verify, 32 tables, 354 columns, 195 new named constraints, 73 explicit indexes, zero residual records and exact expected working tree (6 modified tracked, 69 untracked, no staged). Record actual assertion count only after execution. F1.2 acceptance follows successful review of user evidence; Gate F1 remains pending F1.3, Gate F0 remains open by approved controlled backend development.
