# F1.4.3 — Database & Fixture Adjustment

14 December 2026 WIB | Valentino | Prepared for local application and verification; runtime acceptance pending.

## Scope and decisions

- Reviewed main `c56e5642d658baaf1bcd45bcf59150d81421cbad`, approved direction PD-21 v1.2 and F1.4.2 authentication contract. Existing migration schema and live `sehati_dev` baseline already support nullable unique `patient_profiles.synthetic_identity` and nullable unique FK `user_id`. No new DDL, no historical migration edit, no account password reset, no real identity.
- Actual seed catalog has P01–P03 only. Explicit reserved synthetic NIK string mapping: P01 `0000000000000001`, P02 `0000000000000002`, P03 `0000000000000003`. Test factory range `0000009` followed by 9 ASCII digits; test-only, distinct from scenario values. F1.4.4 must restrict eligible identifiers to the approved catalog and permit test factory range only in testing. F2 mock registration catalog separately reviewed. Never accept arbitrary real NIK or infer a person's identity from a number.
- Base account seeder now provisions one exact P01 profile from pinned approved catalog UUID, retaining all three original accounts and hashes; no clinical records. Scenario seeder retains P01–P03 UUIDs, measurement/event payloads, dates, scenario source and manifest blobs; shared advisory lock. P02/P03 remain testing-only fixtures. Guard and role/policy baseline unchanged.
- Existing profile may be converted only if exact manifest UUID, persisted WARGA account, internal email, expected account name, profile owner, name, birth date, sex, and exact old identity match; collision on another row, unexpected attributes or legacy identity verification evidence aborts. Transaction and row locks; compare-and-set updates only synthetic_identity; no timestamp/hash/relationship changes. Unique constraint also handles concurrent non-cooperating writes. No arbitrary linking, null backfill, delete, upsert or shared DB seeding. This reconciles known fixtures only, not a general data migration. An unrelated or edited legacy row requires separate review.
- Default factory and child state remain unchanged; explicit `loginEligible($user, $nik)` validates reserved test range and persisted WARGA account. No implicit account creation.

## Files

| File | Action |
|---|---|
| database/seeders/SyntheticLoginIdentity.php | New catalog and guarded profile reconciliation |
| database/seeders/DatabaseSeeder.php | Base P01 login profile, shared lock |
| database/seeders/ScenarioFixtureSeeder.php | Use shared reconciliation; pin manifest blob |
| database/factories/PatientProfileFactory.php | Explicit login-eligible factory state |
| tests/Feature/SyntheticLoginIdentityTest.php | Six transaction-isolated tests |
| docs/F1_4_3_IMPLEMENTATION.md | This register |

Existing FactorySeederTest and all other tests retained. Source and manifest JSON unchanged. Historic implementation/acceptance reports remain historical. F1.4.4 will adapt login helpers; no login endpoint change at this checkpoint.

## Validation and acceptance

| ID | Check | Status |
|---|---|---|
| FIX-01 | Actual repository schema + fixture catalog reviewed; no new DDL planned | Static review |
| FIX-02 | Unique 16-digit string mapping, no real NIK, preserve leading zeros | Static check |
| FIX-03 | Base 3 accounts/1 P01 profile, no clinical records, valid original password | Test prepared, not run |
| FIX-04 | Full scenario 5 accounts/3 profiles/21 measurements, replay unchanged | Test prepared, not run |
| FIX-05 | Exact legacy conversion preserves all other fields, visit/measurement rows and hashes | Test prepared, not run |
| FIX-06 | Collision and edited legacy profile fail closed, transaction rollback | Test prepared, not run |
| FIX-07 | Opt-in factory rejects staff; default child remains non-login | Test prepared, not run |
| FIX-08 | Existing FactorySeederTest, DatabaseIntegrityTest and full regression | Pending local execution |

PHP CLI 8.4 available in authoring environment; new files linted. Apply helper checks actual Git blob hashes, exact replacement anchors and all five PHP outputs with php -l before write. Composer, Laravel vendor dependencies, PostgreSQL client/server and pdo_pgsql unavailable here; no PHPUnit, SQL runtime, local migration, cloud mutation, Git commit or push performed. Runtime test results must be supplied by owner. Do not declare F1.4.3 PASS before those tests succeed. Formal F0/F1 gate remains open.

## Local Runtime Acceptance — 14 December 2026

Status: PASS — isolated local runtime validation.

| Test suite | Tests | Assertions | Status |
|---|---:|---:|---|
| SyntheticLoginIdentityTest | 6 | 237 | PASS |
| FactorySeederTest | 5 | 451 | PASS |
| DatabaseIntegrityTest | 7 | 5890 | PASS |
| Full regression | 85 | 11650 | PASS |

Environment:
- PHP 8.4.28
- Laravel 13.46.0
- PHPUnit 12.5.48
- PostgreSQL 16.16 (Homebrew)
- Database: isolated local sehati_test

Regression reconciliation:
- Baseline: 79 tests / 11413 assertions.
- Addition: 6 tests / 237 assertions.
- Actual: 85 tests / 11650 assertions.
- Execution time: 55.066 seconds.
- Memory: 58.50 MB.
- Zero failures and errors.

Database verification:
- SeedSafety testing guard: PASS.
- Application tables: 32 before and after.
- Applied migrations: 8 before and after.
- Residual application rows: 0 before and after.

Repository verification:
- 10 modified files and 5 new files.
- No migration, dependency lock or PHPUnit configuration changes.
- Git diff check: PASS.

FIX-01 through FIX-08 accepted for the local F1.4.3 scope.
Synthetic exception canary is expected test behavior.

Authentication implementation, F2 compatibility,
frontend integration, CI acceptance and formal F0/F1
gates remain outstanding. No shared database mutation
or deployment performed.

