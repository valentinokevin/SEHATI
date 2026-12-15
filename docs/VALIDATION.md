# Validation report — 10 December 2026

| Check | Result |
| --- | --- |
| PHP 8.4 CLI syntax (`php -l`, 67 files including artisan) | PASS; no syntax errors |
| JS syntax (`node --check` on Vite config, app.js, HTTP helper) | PASS |
| Standalone slot candidate helper (six weekday slots, Sunday closed) | PASS |
| 47 screen IDs, 41 unique named routes, corresponding Blade file paths | PASS (static check) |
| 35 EWS specification rows, 29 decision IDs, RTM owner mapping | PASS (static check) |
| Composer install, npm install, Laravel bootstrap / Blade compilation, Vite build | NOT RUN — Composer unavailable; package network DNS unavailable; PHP extensions missing |
| PostgreSQL migration, DB/session/authorization test, PHPUnit | NOT RUN — pdo_pgsql unavailable, dependencies not installed |
| Neon and Vercel deployment | NOT RUN — runtime and account setup required |
| EWS engine, appointment locking, integration and P01–P09 | NOT IMPLEMENTED / NOT RUN |
| Clinical validation | NOT PERFORMED; simulation only |
| GitHub push | NOT PERFORMED |

No credentials, lockfiles, vendor or node_modules generated. No claims of runtime readiness or clinical suitability. Static checks do not substitute for acceptance criteria. Run setup and validate in a real development environment before merging to main. Vercel remains target, not verified. The official Laravel 13 requirements and Vite dependency baseline were checked against https://laravel.com/docs/13.x/deployment and https://github.com/laravel/laravel/blob/13.x/package.json ; Vercel community runtime docs: https://vercel.com/docs/functions/runtimes .


## Initialization & deployment evidence — 11 December 2026

Historical report above describes the original package only. The following records verified initialization and accepted Clean Preview, not completion of business modules. Evidence: terminal outputs, dashboard screenshots, user-confirmed browser tests, and read-only Neon queries (except the explicitly approved targeted cache delete).

| Check | Result |
| --- | --- |
| Local dependency installation, Vite production build, Laravel bootstrap | PASS; resolved lockfiles, PHP 8.4/Node 22 |
| Local automated regression | 12 tests / 90 assertions PASS; isolated PostgreSQL test DB; Composer/npm audits zero at time of test |
| Local HTTP smoke / auth / invalid password / RBAC | 22/22, 18/18, 5/5, 12/12 PASS |
| Neon development and preview migrations | 2 applied each; 11 public tables including migrations, 3 synthetic users, 0 patient profiles/visits each |
| PHP runtime / PostgreSQL / session / cache spike | PASS; PHP 8.4 PDO PG, direct and pooled TLS, persistent session/cache |
| Upload and failure spike | PASS; diagnostic upload 1 MiB limit, platform 5 MiB rejection, DB timeout safe 503 and recovery |
| Clean Preview build | Ready; 40s build, 18s post-build, 41.32 MB function in iad1; three static files matched local hashes |
| Final Preview protection/routing | Unauthenticated protection 3/3, HTTPS and root redirect PASS |
| Source exposure / diagnostics | 20/20 paths accepted (15 404, 5 safe redirects); 4/4 diagnostic routes absent; limited to tested paths |
| Browser assets | 3/3 regression PASS after hard refresh; root cause unknown |
| Authentication/session/password/cookie | 28/28 PASS |
| RBAC and request security | 18/18 PASS |
| Neon database verification | 7/7 PASS; recent doctor session recorded, restricted role directly connected, 12 role flags verified |
| Runtime and resource review | 6/6 PASS with limitations below |
| Final Smoke Acceptance | 12/12 approved by project owner |
| Deployment cleanup | 13/13 historical deployments removed; sole accepted Preview Ready; health JSON and /up 200 after cleanup |
| Post-cleanup security | 29/29 PASS; automation bypass removed, Vercel authentication enabled, 9/9 unauthenticated HTTP 302, 5/5 authenticated browser checks |
| Neon/workspace housekeeping | 7/7 PASS; local 38/38 structural audit, 9 retained backup directories, 176 original source files, 13 historic manifest records; exact expired diagnostic cache removed (1 to 0), other cache rows retained |
| Documentation / final B.7 acceptance | Pending local application of this update and final review |
| GitHub Actions, push, concurrent load, P01–P09, EWS, clinical validation | NOT RUN / NOT IMPLEMENTED as applicable |

### Observed resource snapshot

Vercel Hobby, rolling 30 days, all-project scope: 306/1,000,000 invocations (platform success 100%, not HTTP 200 rate); 0.67/100 GB-hours duration; 10.66 MB/100 GB fast transfer; 3.46 MB/10 GB origin transfer; approximately 4 min/100 h build time. Runtime logs in observed last-hour Preview window: 105 info, 0 warning/error/fatal. CDN requests not refreshed; build CPU minutes 28, quota not shown. Neon Free metadata: three branches, approximately 1.11 CU-hours combined, 0.596 MB transfer, logical storage per branch 32.01/40.55/40.54 MB (production/development/preview). These are snapshots, not billing reconciliation or capacity guarantees. No paid upgrade indicated for observed academic testing.

### Residual limitations and handover

- Clean deployment uses the tested configuration; exact remote Node patch not logged, pooled TLS/cache/upload/timeout evidence originates from spike rather than reintroduced diagnostics. No per-invocation TLS proof, bundle-wide source exposure audit or load testing.
- Production branch remains unprotected at branch level; Vercel Production inventory empty, Neon production has zero public tables. No clinical data permitted. Preview requires Vercel authentication; internal project OIDC trust remains. Revocation verified in dashboard; old secret not replayed.
- Expired ordinary cache/session rows remain under Laravel lifecycle. Backups are structurally verified; full SHA-256 recheck pending B.8. Preserve private backups; do not commit them.
- Local CI test suite passed; actual GitHub workflow execution pending phase C. No Git repository initialized yet at local audit. Feature placeholders and API 501 stubs are not completed workflows.


## Final review evidence — 11 December 2026 (B.8.6 preparation)

This register supersedes the pending documentation/acceptance and backup review statuses above. Evidence is supplied terminal output, screenshots and owner approval; not a new independent execution on the user's Mac.

| Check | Actual result |
| --- | --- |
| CP-04.10.5 / CP-04.10.6 | Documentation installation 15/15 PASS; final acceptance 15/15 approved; B.7 closed |
| B.8.1 source integrity | 176 baseline hashes verified, 179 current source files, 165 unchanged / 11 approved modified / 3 added / 0 deleted; gate 12/12; 49 Blade views and 2 migrations unchanged |
| B.8.2 backup | Additional 24/24; 3 original documentation hashes, 3 generated asset hashes matched; 10 folders retained. Partial historical fingerprint evidence; no full restore. |
| B.8.3 runtime/dependencies | PHP 8.4.28, Composer 2.9.5, Node 22.24.0, npm 10.9.9, Git 2.50.1, Vercel CLI 68.9.0, psql client 16.16, Laravel 13.46.0, Sanctum 4.5.0, Pint 1.32.3, PHPUnit 12.5.48; Bootstrap 5.3.9, Popper 2.11.8, Laravel Vite plugin 3.2.1, Vite 8.4.2 |
| Dependency checks | 14/14 extensions; 106/106 PHP locked packages; Composer platform/strict validation PASS; npm direct versions/engine and Vercel configuration 17/17; Composer and npm advisories zero at time of check |
| B.8.4 security | 45/45, 181 Git candidates, 3 generated assets, 184 files scanned, 4 local/backup secret values compared, zero exact matches/pattern findings/unreadable files; five internal telemetry files excluded; no actual Git init/push |
| B.8.5 syntax | 69 PHP files, zero errors; 4/4 JS checks PASS |
| Test isolation | 13/13 configuration; actual DB sehati_test, role postgres, host 127.0.0.1, port 5432; array session/cache and sync queue |
| Unit / Foundation / Authentication | 2 tests / 4 assertions; 5 / 8; 5 / 78 respectively |
| Full suite | 12 tests / 90 assertions PASS; 2.774 seconds, 48.50 MB; no errors/failures |
| Post-test | Zero users before/after; 6/6 environment preservation including unchanged .env and phpunit.xml |
| B.8.6–B.8.8 | Documentation installation, team readiness and final acceptance pending at preparation |

The source inventory and candidate scan above are snapshots before this documentation update; recheck changed documents and the actual Git staged set before publication. No secret values included in this register. Security audit does not prove absence of every secret/vulnerability and does not authorize publication of personal identities. GitHub CI, PR dry run, business workflow testing, IoT integration, concurrency/load, P01–P09 and clinical validation remain pending.


## Project initialization acceptance and Git preparation — 11 December 2026

This register supersedes the pending B.8.6–B.8.8 and local Git statuses in earlier reports. Evidence is supplied terminal output, owner confirmations, screenshot of email settings, and direct GitHub upstream commit lookups; no new test run is implied.

| Check | Result |
| --- | --- |
| B.8.6 documentation | 25/25 PASS, five documents installed with verified original backups; 11 retained folders |
| B.8.7 team | 10/10 PASS, owner confirmed agreement 6/6 and publication of names |
| B.8.8 | 20/20 approved; B.8 and Phase B accepted 100% |
| C.1 | 10/10 preflight; public remote empty at inspection, owner/admin verified; ls-remote exit 0, not proof of push authentication |
| C.2.1 | 4/4 preflight, 11/11 initialization; local main unborn, origin correct, 0 tracked/staged files, 0 commits/refs; GIT_ASKPASS recovery isolated only in subprocess |
| C.2.2 | 11/11 configuration acceptance; original workflow backup verified, 3/3 action pins, PHPUnit settings 13/13; local YAML parser absent; actual CI pending |
| Security configuration | 8/8 accepted from owner confirmation (Actions settings) and screenshot (matching noreply, email privacy on, additional block exposing email on) |
| C.2.3 | Freeze package prepared; local installation and hash verification pending |

Workflow original SHA-256: `b92ac0ebce19c3e94608cdca30410670474aecd53dddf154b3df24add4d85ab4`.
Updated SHA-256 (installed and separately checked): `8d673f3eb9d690953caed32c6e09965ec3776f10a27938b0aed66a5ef817ba67`.

| Upstream action | Pinned commit (verified upstream) |
| --- | --- |
| actions/checkout (v4) | `11d5960a326750d5838078e36cf38b85af677262` |
| shivammathur/setup-php (v2) | `eb7c497e18156a6bbabfef1d3a82760b9eda3962` |
| actions/setup-node (v4) | `49933ea5288caeca8642d1e84afbd3f7d6820020` |

CI has explicit read-only contents permission, no persisted checkout credentials, 15-minute timeout, and a PostgreSQL identity gate before migration. Pins establish fixed action references, not assurance of vulnerability-free third-party code. No migration or CI execution was performed in C.2.2. Latest local regression remains 12 tests / 90 assertions from B.8.5. Final source inventory and staged secret/privacy audit remain mandatory; earlier 45/45 security checks precede the final documentation changes. Full restore, team-device setup, actual CI, PR flow, business features, load and clinical validation are not yet verified. Gate F0 remains open.


## Phase 1 local backend acceptance — 12 December 2026

This register supersedes pending local-F1 statuses in checkpoint reports; older initialization evidence is retained. Source: owner-provided actual terminal evidence for F1.3.4 Revision 1 and preceding accepted checkpoints, followed by owner approval. Not a new independent runtime execution by the reviewer. See `docs/F1_ACCEPTANCE.md` for the consolidated register.

| Check | Actual result |
| --- | --- |
| F1.1–F1.3 local checkpoints | 12/12 owner accepted |
| Targeted final security suite | 13/13, 2,149 assertions, 6.066 s |
| Full regression | 79/79, 11,413 assertions, 49.066 s, 58.50 MB |
| Database integrity before/after | 32 application tables, 354 columns, 195 new named constraints, 73 new explicit indexes; zero application rows |
| Workspace | 107 cumulative changed files; 14 modified tracked, 93 untracked, zero staged at acceptance |
| Workspace heuristic audit | 274 UTF-8 files, no pattern matches; not proof of no secrets |
| Composer / npm audits | Zero advisories, zero Composer abandoned packages, both exit 0 |
| Repository status | Remote four branches still 39fd872 at review; both frontend accounts write; no open PR; cumulative PR/CI pending |

F1 local backend is accepted, not deployed. Formal F0 and F1 remain OPEN. No clinical validation, full feature DoD, frontend integration, database development/Preview migration, repository merge or new deployment is implied.
