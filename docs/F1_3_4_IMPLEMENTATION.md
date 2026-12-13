# F1.3.4 — Security Testing & Gate F1 Acceptance

**Status:** implementation candidate, local runtime and owner acceptance pending; formal Gate F1 OPEN. The 12 December 2026 baseline is F1.3.3 Revision 1 (66 passing tests, 9,264 assertions, 104 changed files, no staged files). This document does not modify SEHATI_MASTER.md, business requirements, architecture, database or frontend ownership.

## 1. Source and audit basis

- Repository `valentinokevin/SEHATI`, commit `39fd87214bd5fc91483d8865463d129edf83dcf8`, master blob `ffa04408f09111546db6fd6e48dc4c78c8a0af6e`; local master copy verified with git hash-object.
- Seven effective implementation ZIPs (F1.2.1–F1.2.4, F1.3.1 Revision 1, F1.3.2, F1.3.3 Revision 1) reconciled by SHA-256, including overlapping routes and the two corrective revisions. All 104 effective payloads verified; no dependency updates or migration changes.
- Master §11 (session/CSRF/hash/cleanup/reauth), §33.1 (human JSON routes and technical bearer routes, placeholder contract), §34 (security/privacy), §38.2 (F1), §39 (DoD), §41 (decisions), PD-05, PD-17, PD-18, PD-21, PD-22, PD-24 and §49.9 (collaboration evidence).
- Previous execution: 66/66 tests, 9,264 assertions; 15/15 targeted technical tests, 462 assertions; PostgreSQL 16 `sehati_test`, 32 application tables, 354 columns, 195 new named constraints, 73 explicit indexes, all empty at end. This evidence applies to the previous accepted checkpoint, not this candidate.

## 2. Findings and controlled transition

| Finding | Assessment | Action |
|---|---|---|
| API exception rendering depended on Accept/header behavior | Contract hardening; not evidence of an observed bypass | Explicit JSON exception rendering for api/v1/*; keep existing negotiation for other routes |
| Exception responses did not have one explicit global no-store policy | Defense in depth | Set Cache-Control: no-store, private and Pragma: no-cache on exception responses |
| Explicit messages in JSON server exceptions may disclose implementation details | Defense in depth | Replace exception-generated JSON 5xx payload with generic message; preserve status and other headers |
| Role and resource tests were per-feature rather than full route inventory | Coverage gap | Exact app route contract plus HTTP guest/role/CSRF tests |
| Separate human and device tests did not prove simultaneous credential isolation | Coverage gap | Mixed valid credentials test; human identity must remain human |
| Dynamic scope changes need HTTP proof | Coverage gap | Guardian consent, doctor assignment and role changes, kader assignment revocation |
| Secret/dependency audit requires current local evidence | Pending | Read-only workspace scan and dependency advisory audit |

Only `bootstrap/app.php` is updated, based on its already accepted F1.3.1 Revision 1 bytes. It uses documented Laravel 13 `shouldRenderJsonWhen` and `respond` configuration (https://laravel.com/docs/13.x/errors). Normal controller responses, including 501 placeholders, are unchanged. Keep `APP_DEBUG=false` in deployment and never include credentials or sensitive records in exception messages or logs. The response change does not sanitize log output or HTML debug pages when debug is enabled. No live patient data.

New files: `database/fixtures/foundation_route_security.json`, `tests/Feature/FoundationSecurityGateTest.php`, `docs/F1_3_4_IMPLEMENTATION.md`. All previous test methods retained. Prior 103 files identical; one controlled transition; 107 cumulative working-tree changes (14 modified tracked, 93 untracked, 0 staged).

## 3. Acceptance register and tests

| ID | Requirement | Evidence target |
|---|---|---|
| ST-01 | Master/security requirements reconciliation | Section 1, previous acceptance evidence |
| ST-02 | Route/middleware audit | ST-T01 (69 application declarations, 46 named routes, 19 human JSON routes, 14 resource guards, 2 technical POSTs; root redirect counted once; framework endpoints allowlisted separately) |
| ST-03 | Integrated human authentication and authorization | ST-T02–T05, T07, T09–T12 |
| ST-04 | Cross-principal credential separation | ST-T10 and prior TS/AS regression |
| ST-05 | Idle, logout and reauth bypass | ST-T07, T10; prior AS-T01–T12 regression |
| ST-06 | Cross-role/resource access | ST-T03–T05, T11; prior AZ tests |
| ST-07 | Dynamic permission revocation | ST-T08, T09, T12 |
| ST-08 | Technical token/malformed envelope protection | ST-T10, T13; prior 15 TS tests |
| ST-09 | Error responses and sensitive data exposure | ST-T02, T06, T11, T13; no-store and generic JSON 5xx |
| ST-10 | Workspace, secret and dependency security | audit_workspace.py, lockfiles and protected-file verification; current results pending |
| ST-11 | Full regression and database cleanup | targeted 13 then cumulative 79; migration verify before and after |
| ST-12 | Documentation and readiness | this document and actual evidence review; formal Gate F1 remains OPEN until remaining requirements reviewed |

### New tests (13 methods)

1. ST-T01 exact route inventory and middleware boundaries (including resolved StartSession, PreventRequestForgery, EnforceHumanSession, exact resource and technical ability attachments). Root redirect ANY counts as one; framework-only up, sanctum/csrf-cookie, storage/{path} allowed separately, not declared part of clinical API. Unexpected route fails review. Does not claim those framework endpoints are penetration-tested.
2. ST-T02 all 19 human JSON routes reject guest even without Accept header (401 in normal PHPUnit mode; CSRF test separate; real unauthenticated POST with missing CSRF may return 419 before auth). Public login/home/health remain accessible.
3. ST-T03 WARGA page and API role matrix; wrong role denied, own shells accessible except reauth gate, allowed collection placeholders 501.
4. ST-T04 same matrix KADER.
5. ST-T05 same matrix DOKTER.
6. ST-T06 actual Laravel CSRF middleware (test-only bypass disabled) on all 9 human JSON POSTs, bad token rejected, correct token permits placeholder. No CSRF exclusions.
7. ST-T07 authenticated visit access then exact 900-second expiry; protected resource becomes inaccessible.
8. ST-T08 verified guardian grant with accepted matching consent, then consent revoked under same login; HTTP access denied.
9. ST-T09 assigned doctor then assignment change and DB role change, with fresh web guard to simulate request reload.
10. ST-T10 valid human session and valid Device bearer simultaneously; technical request 501 but token cannot expand human scope; human logout does not revoke independent Device token; no clinical writes.
11. ST-T11 symptoms and assistance authorization, missing/forbidden UUID response equivalence, malformed SQL-like ID rejected, no persisted records.
12. ST-T12 active kader assignment grants scope; revoke assignment without closing session; all checked actions forbidden.
13. ST-T13 malformed JSON, array JSON, 64KiB limit; no bearer leakage in error bodies; generic and explicit HTTP 500 exception canaries (test-only routes, synthetic data), no exception details in JSON.

Target 79 tests total, assertion count determined by actual runtime. Use existing isolated PostgreSQL guard and transaction rollback. No dev/preview/production DB writes. Clinical placeholders intentionally return 501 (not success). Real CSRF test changes only test-container binding. Exception canaries are synthetic; server logging is not certified by these tests.

## 4. Workspace and supply-chain checks

External `audit_workspace.py` runs after local source and runtime verification. It invokes installer verification before and after, ensures `.env` remains untracked/ignored, and checks hashes of .env, PHPUnit settings, master, lockfiles and package manifests before/after. A bounded heuristic scan covers Git-tracked and nonignored untracked UTF-8 text files <=8 MiB. It prints paths/line numbers and pattern names, never matching values. Binary/non-UTF8/large files are listed as unscanned; they need manual review where relevant. It is NOT a complete secret scanner, repository history audit or proof of no secrets. Known synthetic test passwords are not operational credentials; do not publish actual secrets. Review any hit before proceeding.

`--dependencies` calls `composer audit --locked --format=json --no-interaction` and `npm audit --package-lock-only --ignore-scripts --json`. These read-only audits contact configured advisory registries and may send dependency names/versions; no update/install/fix or app DB command. No raw registry output is printed, only counts/package names and status. Nonzero advisory results, abandoned packages, network failure, or unknown report format mean REVIEW REQUIRED (not automatic remediation or PASS). Recheck all file hashes afterward. Do not upgrade without owner approval. The package authoring environment lacks installed Laravel/PostgreSQL/Composer runtime; advisory/runtime results must come from the user's machine. For review share only sanitized counts and paths, no `.env`, passwords, connection strings, raw tokens or private keys.

## 5. Gate readiness and formal boundary

| Condition | Status before candidate runtime |
|---|---|
| F1.1 design acceptance | PASS (accepted) |
| F1.2 database implementation | PASS (accepted) |
| F1.3.1–F1.3.3 backend checkpoints | PASS (accepted) |
| F1.3.4 candidate runtime, schema cleanup, workspace | Pending |
| Dependency advisory and secret scan review | Pending |
| Backend change review / Git PR / cumulative CI | Pending; no commit/push/merge authorization in this checkpoint |
| Gate F0 | OPEN, controlled parallel development remains in effect |
| Frontend role integration and kiosk display/browser cleanup | Pending |
| Deployment runtime with new schema/security | Pending |

Read-only GitHub check 12 Dec 2026: all four branches still baseline commit, no open PR; `rhmaadevii` and `isyanafajrzqi-hue` both write permission (previous Isyana read). C.7.2 permission evidence improved; C.7.3–5 and C.8 still require actual owner-reviewed evidence. No claim of collaborator workflow enforcement. §38.2 requires F0 gate, §39 requires integration/review/target environment, so local completion of 12/12 backend checkpoints does not itself close the formal gate. No implicit waiver of these conditions. Owner must approve any dev migration, PR/staging/commit, push, merge or deployment separately. Maintain master unchanged until explicit review/approval.

### Deferred manual browser checklist (only after authorized safe target exists)

Use two independent physical browser profiles, synthetic accounts and isolated approved environment. Login WARGA and KADER separately; verify separate cookies/session identity. Complete history password verification; confirm history proof expires; confirm idle expiry; logout WARGA and try back/reload plus replay of old session in approved test. Check no previous identity/details remain visible; KADER session remains valid; operational visit is preserved unless authorized handover. Validate storage and cache handling, including IndexedDB pending queue ACK safety (F7). Do not clear unacknowledged clinical events. Use no real identities, do not migrate dev manually now. Frontend integration owner must validate final screen behavior.

### Other open feature and security obligations

Actual clinical controllers must recheck authorization/consent and state in write transactions; explicit field serialization and history-specific reauth on actual history data (current visit APIs are placeholders), XSS/escaping of real feature inputs, upload type/size controls, audit logging with redaction, business state transitions, sync payload authorization and idempotency, concurrency, secure preview token lifecycle, distributed rate limiter/trusted proxy review, operational handover and privacy retention/purge, HTTPS/Neon TLS and environment smoke on cumulative release. Current tests do not certify these or production security. EWS is simulation only. Do not claim full-feature DoD or clinical validation.

## 6. Decision log (review with owner)

- F1-ST-D01 (12 Dec 2026): JSON error contract and exception no-store/generic JSON 5xx; implementation candidate. No new route/schema; human HTML normal responses unchanged. Verify against existing 66 tests and new 13.
- F1-ST-D02: test-specific route inventory and advisory checks; no architecture/dependency changes. Any inventory deviation or advisory is a review item, not auto-fix. Runtime pending.
- F1-ST-D03: retain local backend vs formal gate distinction and outstanding integration conditions; no waiver or deployment authorization. Owner acceptance pending.

## 7. Evidence template (fill after execution)

Record date/time, PHP and PHPUnit versions, targeted count/assertions, cumulative count/assertions, failures, runtime and memory; source integrity before/after, PostgreSQL identity and schema counts, residual application rows, Git status counts, advisory counts and any redacted scan hits. Mark ST-01–ST-12 individually based on evidence. Final acceptance requires review; do not record pending checks as PASS. Any failure: stop; preserve workspace; optionally rerun read-only migration verification to confirm cleanup; no reset, migrate:fresh, seeding or manual file edits. No real data or plaintext token in shared evidence.

## 8. Revision 1 — Laravel 13 route inventory compatibility

Actual original execution, 12 Dec 2026: installation and pre-test source/database verification PASS; targeted 12/13 tests, 2,130 assertions, one failure at exact ANY-route verb assertion (line 90). Actual root redirect includes QUERY. Laravel 13 routing documentation explicitly includes QUERY in any routes (https://laravel.com/docs/13.x/routing). Revision corrects the exact expected eight methods; no production middleware, route, dependency or schema change. All 13 tests retained; full regression target remains 79. Root redirect is the only ANY inventory row. No unknown routes are ignored.

Original workspace advisory audit subsequently PASS: 274 UTF-8 files scanned, no pattern matches; Composer 0 advisory entries/0 abandoned; npm 0 vulnerabilities; both exit 0, protected files unchanged. This is point-in-time evidence, not a guarantee of no vulnerabilities or secrets. The synthetic exception canary stack trace was intentional test logging; response privacy test passed; log redaction is not certified. Full suite and post-test database verification were not reached in original run. Revision 1 runtime and final acceptance pending; formal Gate F1 OPEN.
