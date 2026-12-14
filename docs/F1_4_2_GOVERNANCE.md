# F1.4.2 — Governance & Contract Revision

14 December 2026 WIB · SEHATI · Backend Valentino · **Draft for owner acceptance**

## Decision and evidence

Owner approved NIK + password for Warga; staff email + password and current-password history proof remain. This package revises master PD-21 and PD-10 clarification, BR-AUTH, screening/registration flow and roadmap; unrelated clinical and technical baseline retained. F1.4.1 audit: main `c56e5642d658baaf1bcd45bcf59150d81421cbad`; eight repository migrations; development `sehati_dev` only two applied, 11 tables including migrations, three accounts (one per role), zero profiles. Main contains email login for all roles. Fixture seeder uses `SEHATI-FIXTURE-<key>` and base seeder creates accounts without profiles; patient factory uses `FACTORY-<uuid>`. Authentication, session, foundation, technical, resource and seeder regression tests must be adapted, not removed. Historical F1.3.4 evidence 79 tests/11,413 assertions from `docs/F1_ACCEPTANCE.md` is not F1.4 test evidence.

## Document alignment

| Document | Treatment |
|---|---|
| SEHATI_MASTER.md | Full v1.2 draft; old blob verified against main |
| AUTHENTICATION_CONTRACT.md | New detailed target contract and tests |
| DATA_DICTIONARY.md | Exact existing email/identity meanings amended; no DDL change |
| DATABASE_DESIGN.md | Add dated decision and precedence note |
| API_CONTRACT.md | Add web login cross-reference; API business endpoints remain 501 |
| FRONTEND_GUIDELINES.md | FE-A Warga form contract; FE-B unchanged; no fake success |
| TESTING_GUIDE.md | Add regression scope; test isolation unchanged |
| SCHEMA_BASELINE.md | Add distinction between login identifier and internal email |
| ERD / STATE_MACHINE / F1_ACCEPTANCE / old implementation reports | Preserve historical design/evidence; no new entities or lifecycle states |
| SCREEN_MAP / Postman / route inventory | Update with actual implemented routes in F1.4.4–6; no fabricated frame or active API |

Repository database design/dictionary blobs differ from the uploaded F1.1.4 archive. Apply helper verifies current baseline document hashes and amends the actual clone without replacing with stale archive copies. It writes docs only on explicit `--apply` after all checks pass; does not run git checkout, commit, push, migrations, seeder, CI or deployment.

## Scope and acceptance

1. Owner reviews PD-21 and route/role contract, exact identity format, internal email, fixture compatibility, privacy, registration deferral and acceptance tests.
2. F1.4.3 confirms fixture mapping and safe local data preflight; no shared Neon change or historical migration edit. Any new DDL needs separate evidence and approval.
3. F1.4.4 implements login, role restrictions, shared throttle, redirects and privacy; F1.4.5 coordinates FE-A. Existing staff route and FE-B work preserved.
4. F1.4.6 tests actual isolated PostgreSQL, security and browser checks; F1.4.7 verifies CI and peer review before merge. Review Vercel automation before any remote push/PR.

No runtime check or new source commit performed in F1.4.2. Gate F0/F1 remains open. This document records a draft, not owner acceptance or production readiness.
