# SEHATI — Consolidated Database Design & Acceptance

**Checkpoint:** F1.1.4 | **Status:** Ready for owner acceptance (not implemented).\
**Date:** 11 December 2026 | **Branch:** feature/backend | **Source baseline:** `39fd87214bd5fc91483d8865463d129edf83dcf8`\
**Master blob:** `ffa04408f09111546db6fd6e48dc4c78c8a0af6e` (Section 1–49).\
**Owner:** Valentino Kevin Iversen (backend/integration). Gate F0 remains open; collaboration deferred by owner; controlled backend development only. No source/database/repository mutation was performed. Academic synthetic demo only.

## 1. Document register

| File | Responsibility | Status |
|---|---|---|
| DATABASE_DESIGN.md | Consolidation, decision record and acceptance | F1.1.4 proposed |
| ERD.md | 32 entities, relationship register and migration dependency | F1.1.2 accepted; updated review copy includes DD-01 consent giver |
| DATA_DICTIONARY.md | Exact physical columns, FK, constraints, indexes | F1.1.3 accepted; proposed targeted refinement below |
| STATE_MACHINE.md | Existing enum values, lifecycle transitions, actors/guards, supporting code sets, tests | F1.1.4 proposed |

Master and PD-01–29 retain authority. DBD-01–10 and DD-01–08 were accepted by owner in earlier turns. This package does not replace SEHATI_MASTER.md, SCHEMA_BASELINE.md, API_CONTRACT.md or TESTING_GUIDE.md. If a conflict is detected, stop and review; never silently override master. Design documentation is not evidence of working application features.

## 2. Locked architecture scope

- PostgreSQL relational design, Laravel 13/Eloquent/Service/Policy, 32 application tables (10 existing, 22 additional), excluding framework migrations table. 354 column definitions: 62 existing, 7 additive, 285 in new tables. PK distribution: 15 bigint, 13 UUID, 4 varchar. No new table/column introduced in this review.
- Preserve both baseline migration files byte-for-byte. Additive migrations only; preflight legacy records, abort rather than fabricate data or silently change timestamps. All new domain FKs restrictive by default. Use precise numeric, null for unknown, UTC instants and WIB calendar/display. No real patient or identity data. No package/extension/hosting/stack change.
- No generic state table, separate roles table, duplicate occupancy field, or generic resource_locks table. PostgreSQL partial unique indexes, transactions and deterministic row locks are reservation source of truth. Clinical record history and author attribution preserved.
- PHP backed enum + PostgreSQL CHECK + explicit service transitions + resource-level policies. Keep existing 18 enums unchanged. Nine supporting code sets proposed in STATE_MACHINE.md; only introduce code when needed.

## 3. Explicit refinements requiring acceptance

| ID | Decision / reason | Impact | Source / test |
|---|---|---|---|
| FA-01 | Incorporate DD-01 consenter_user_id in ERD register; separate actual consenting person from recorder. | Documentation alignment, no new column beyond accepted dictionary. Initial guardian grant verifies relationship/consent before grant; no circular requirement for existing grant. | PD-05; SM-05 |
| FA-02 | Store tri-state matched/applicability/not_evaluable and exceptions for every evaluated rule in existing ews_assessments.input_snapshot.rule_evaluations; findings only matched colored rules. | No extra table/column or threshold change; snapshot schema F4. Supports neutral rules and missing references. | §18.2, PD-13–16; SM-09 |
| FA-03 | Adopt nine supporting closed code sets SD-01–09, including separate simulated referral lifecycle RECORDED→RESOLVED/CANCELLED. Strengthen planned ck_referrals_02 to require resolution fields only when RESOLVED. | One planned CHECK expression replacement; no count or enum baseline change. Cancellation actor/reason audit; no real dispatch. | §19/22, P07; SM-13 |
| FA-04 | Pending verification timeout uses FAILED, VERIFIED expiry uses EXPIRED, retry new UUID. Recheck time on use and distinguish consumption from login. | Clarifies allowed transitions; no new status. | PD-10/12; SM-05 |
| FA-05 | Bind kiosk usage to server-side authorized context; logout clears auth but does not destroy unresolved operational session. Slot overrun requires doctor/patient as well as kiosk join guard. | Service/policy guards; no extra schema. Lock strategy and join window reviewed in F5. | PD-07/11/21/22; SM-03/06/11 |
| FA-06 | Server-known sync rows exclude LOCAL_SAVED. No replay promise for uncommitted payload absent from dictionary; client retains event until ACK, resends same canonical event. RME only starts after SEHATI sync accepted. | Service/contract detail F7, not new queue table. | PD-17/20/27; SM-14 |
| FA-07 | One working review revision at a time; replacement prescription explicitly issued and prior current issued version cancelled atomically. No rewriting terminal content. | Service and audit under visit/lineage lock; no automatic therapy. | §22/23, PD-12/22; SM-12/13 |

Impact on frontend: no route or screen change now; use backend-provided labels/actions, no fabricated state. Pre-visit assistance, slot identity, JSON registry, sync/ACK contract to be reviewed in their respective phases before frontend reliance. Proposed details above must be accepted before F1.1 is frozen; no unstated source edits.

## 4. F1.1 design acceptance evidence

| Requirement | Current evidence | Status |
|---|---|---|
| Entity inventory and keys | 32 entities, 10 existing/22 additional, ERD and dictionary matched | Accepted F1.1.1–3 |
| Cardinality and FK compatibility | Relationship register; 72 physical FK specs (excluding logical/morph associations); parent target keys and type review | Accepted F1.1.2–3; SQL not executed |
| Constraints and indexes | Dictionary declarative constraints; occupancy and booking partial unique keys; nullable fields; restrictive deletion | Accepted F1.1.3; FA-03 refinement pending |
| Assignment and access | Explicit doctor assignment, verified guardian, active kader assignment/session, scoped technical principal | Design accepted; policy tests pending F1.3/F2 |
| State codes | 18 source enums retrieved at exact baseline; storage CHECK and projection mapping reviewed | Static check; no executable transition tests |
| Transition guards and code sets | STATE_MACHINE.md, SM-01–16 test groups, FA-01–07 | Ready for acceptance |
| Clinical/mock limitations | Synthetic fixtures only; 1.0-demo rules unchanged; no clinical validation, real integrations or automatic prescriptions | Design only |
| Migration readiness | Dependency order, legacy preflight, test isolation and rollback plan | Ready for F1.2.1 design-to-code after owner acceptance |

See STATIC_VALIDATION.txt in distribution bundle for actual structural verification results. No PHP, SQL/migration, PostgreSQL constraint, browser, concurrency or integration test executed in F1.1.4. No claim that all business rules are working.

## 5. F1.2 implementation plan and safety gate

1. After explicit final design acceptance, stage docs locally on feature/backend with non-overwrite preflight; inspect diff. The original master and existing docs remain untouched until an approved controlled update. Do not commit/push/merge without owner approval.
2. F1.2.1: generate additive migrations in dependency groups from dictionary. Start from exact baseline; verify git branch, commit, worktree, file hashes, supported PHP/Node and isolated PostgreSQL test configuration. Do not print secrets. Inspect legacy data and constraints before any upgrade; test baseline-to-new and fresh setup. No migration against shared/preview/prod/Neon database.
3. F1.2.2: Eloquent models, casts, UUID strategy, relationships, guarded assignment, scope-aware service interfaces only where needed. F1.2.3: factories and repeatable local/testing synthetic fixtures, approved P01/P02/P03 (green 118/76; missing unknown data stays null); no seeded fake EWS result, prescriptions or real identifiers. F1.2.4: isolated DB migration up/down/reapply, constraint negative tests, model/factory/seed and baseline regression; record actual evidence before acceptance.
4. F1.3: session/role/resource authorization and technical Sanctum; 401/403/IDOR/CSRF/idle/cleanup/token scope tests. No feature endpoint success until its real implementation. F2–7 business logic and concurrency/clinical rule validation remain separate.
5. Test DB guard: use documented isolated local PostgreSQL test (sehati_test, loopback, dedicated test configuration), verify actual connection/database and nonshared context before any destructive command. Follow current TESTING_GUIDE/master; do not use migrate:fresh/reset on dev, preview or production. Any database conflict or unexpected preflight fails closed.

## 6. Remaining decisions deferred to feature phase (not F1.1 blockers)

- F2: mock adapter schema, consent display/version, guardian verification and authorized profile changes; fixture association D07 and unknown fields remain unguessed.
- F3/F4: parameter/unit/capability registry, JSON schema, actual EWS rule IDs and reference coverage, quality/retry/early assistance contract. Missing clinical reference means not evaluable, no invented threshold. F4 pre-visit assistance route requires contract review.
- F5: slot identifier binds kiosk + doctor slot, join time window, calendar edits/lock paths, actual concurrent transaction tests. No silent doctor reassignment.
- F6: review correction and prescription lineage/authorization integration, referral mock behavior.
- F7/F9: canonical event identity/hash, lost ACK/replay, retention and safe purge; no raw clinical/secret logs. C.7/C.8 and Gate F0 remain deferred, not passed.

## 7. Owner acceptance

Acceptance required: (1) preserve 18 existing enums; (2) state transition register and scoped actor guards; (3) supporting code sets SD-01–09; (4) FA-01–07 refinements; (5) error/transaction/idempotency rules; (6) test groups SM-01–16 and deferred execution; (7) consolidated docs and migration safety plan; (8) explicit controlled development deviation: Gate F0 remains open and no shared/production operations or unauthorized Git changes. Once accepted, F1.1 design is complete (4/4 checkpoints), not Gate F1. No implementation acceptance is implied.

## F1.4.2 — Authentication Refinement (14 December 2026, draft)

PD-21 v1.2 (F1.4.2) supersedes the historical login identifier only. Reuse existing patient_profiles.synthetic_identity / user_id for eligible synthetic 16-digit WARGA identifiers; retain users.email unique NOT NULL as internal synthetic email for WARGA and staff login for KADER/DOKTER. No new tables, columns or DDL planned. Preserve historic migrations; test fixture reconciliation and isolated schema in F1.4.3. See AUTHENTICATION_CONTRACT.md.
