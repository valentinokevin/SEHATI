# Deployment gate (F0)
Vercel is retained. PHP is a community runtime, not a native Laravel deployment. Do not enable automatic production deploy yet. Use a preview, separate Neon DB/branch, `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` protected, `DB_SSLMODE=require`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`, `CACHE_STORE=database`, `QUEUE_CONNECTION=sync`. Use pooled endpoint for request connections after test, direct endpoint for controlled migrations. Never set secrets in Vite variables. Laravel 13 requires PHP >=8.3; SEHATI pins PHP 8.4. Node 22 >=22.12, Composer 2. Check the current PHP 8.4 community runtime tag and its `pdo_pgsql` extension, build/install support, filesystem and static assets. Use a private preview; prepare `vercel.json` only after spike. No active `vercel.json` is intentionally shipped. See https://vercel.com/docs/functions/runtimes and https://github.com/vercel-community/php. Run migrations once via release process (not request); check /up, /api/v1/health, Blade assets, PostgreSQL CRUD, session across invocations, CSRF, upload limits, offline failure. Never run destructive migrations on a shared DB. If incompatible, record evidence and approve alternate hosting before switching. Quotas and cost must be checked in actual account.


## Verified Preview baseline — 11 December 2026

This section supersedes the pre-spike deployment configuration above; the original gate is retained for historical context. Accepted scope: academic synthetic-data foundation only. Production and clinical deployment are not approved.

### Runtime and build

- Local: PHP 8.4.28, Composer 2.9.5, Node 22.24.0, npm 10.9.9; Laravel 13.46, Sanctum 4.5, Vite 8.4.2, Bootstrap 5.3.9. Use lockfiles; Node engine `^22.12.0`.
- Vercel Hobby, framework Other, root `.`, community PHP runtime `vercel-php@0.8.0`; PHP 8.4.27 and PDO PostgreSQL observed in the runtime spike. Exact remote Node patch version was not recorded for the clean build.
- `vercel.json`: install `npm ci --include=dev`; build `npm run build && node scripts/prepare-vercel-assets.mjs && test -s public/build/manifest.json`; output `dist-vercel/static`; filesystem routes before `/api/index.php` fallback. Local `public/index.php` remains unchanged. Serverless entry point uses temporary Laravel storage and HTTPS URL generation.
- Static preparation validates Vite manifest and referenced asset hashes, excludes source maps and unapproved files, rejects symlinks and unmanaged nonempty output. Do not manually populate generated output. `.vercelignore` excludes local generated builds and secret/runtime files; clean build regenerates assets remotely.

### Environment matrix

| Environment | Database | Access and lifecycle |
| --- | --- | --- |
| Local | Neon development / `sehati_dev` | Direct connection; local `.env`; synthetic data |
| Automated tests | Local PostgreSQL / `sehati_test` | Isolated test database; array session/cache; sync queue |
| Vercel Preview | Neon preview / `sehati_preview` | Pooled runtime connection; restricted `sehati_preview_app` |
| Production | Neon production / `neondb` | Reserved, zero public tables; no Vercel production deployment |

Preview variables (23 custom variables; all Preview only):

| Key | Setting / handling |
| --- | --- |
| APP_NAME | SEHATI |
| APP_ENV | production (Laravel mode, not Vercel Production target) |
| APP_DEBUG | false |
| APP_LOCALE / APP_FALLBACK_LOCALE | id / en |
| APP_KEY | Preview-only secret; never publish |
| LOG_CHANNEL / LOG_LEVEL | stderr / error |
| SESSION_DRIVER / SESSION_LIFETIME | database / 15 minutes |
| SESSION_ENCRYPT / SESSION_SECURE_COOKIE | true / true |
| CACHE_STORE / QUEUE_CONNECTION / FILESYSTEM_DISK | database / sync / local (temporary only remotely) |
| DB_CONNECTION / DB_PORT | pgsql / 5432 |
| DB_HOST | Preview pooled endpoint from Neon; do not copy credentials into docs |
| DB_DATABASE / DB_USERNAME | sehati_preview / sehati_preview_app |
| DB_PASSWORD | Preview-only secret; never publish |
| DB_SSLMODE / DB_SSLROOTCERT | verify-full / system |

No APP_URL override was required on Preview. System environment variables enabled. Do not set secrets as VITE variables. Local `.env` is private (0600); do not run `vercel env pull` in the Laravel project root, because `.env.local` can shadow `.env`. Keep environment credentials distinct and rotate if exposed. Do not publish local backups containing credentials or Vercel metadata.

### Deployment procedure (for an approved future Preview)

1. Confirm correct project link, environment scope, local `.env`, absence of `.env.local` and `public/hot`, Node engine, lockfiles and source exclusions. Run `composer validate`, `npm ci --include=dev`, `npm run build`, and `php artisan test` using the configured isolated test database. Verify testing DB before tests. No deployment is needed merely to update this documentation.
2. Run migrations separately only when required and approved, using the direct endpoint and authorized migration role; verify target database first. Never use `migrate:fresh` or destructive seeding on shared DBs. Runtime app role cannot access migrations or create schema objects.
3. Use `vercel deploy --environment=preview --scope <approved-scope> --force --logs` from the linked project. Do not pass `--prod`. Inspect deployment identity/status and build logs. Retain protected Preview and verify browser CSS/JS, /up, /api/v1/health, login/session, role boundaries and expected error responses. API health is bootstrap-only and simulated, not a clinical readiness signal.
4. After testing, keep accepted baseline and remove only individually verified obsolete deployment IDs with explicit approval; use `--safe` where applicable and verify inventory afterwards. Do not remove by project name. Do not leave automation bypass secrets enabled. Use authenticated browser and ordinary unauthenticated curl for final checks; `vercel curl` may recreate bypass. No public shareable links or protection exceptions.

### Troubleshooting and operational limits

| Observed issue | Validated remediation / limitation |
| --- | --- |
| Invalid login returned to public page | Redirect to login with email error and old email only, never old password |
| Unmanaged output build failure | Permit only empty unmanaged directory or valid generated marker; reject unmanaged nonempty output |
| Node engine allowed unexpected major | Pin Node 22 in package manifest and lock root |
| Local MissingAppKeyException | Move conflicting `.env.local` outside project into private backup; preserve `.env` |
| Transient unstyled Safari page | Hard refresh resolved; normal refresh/new tab passed; root cause not established |
| Error deployments inspect exit 1 | Verify exact metadata before accepting expected Error status |

Temporary filesystem is not durable storage; no persistent worker is assumed. Upload spike validated 1 MiB application diagnostic limit, temp file lifecycle and 5 MiB request rejection (413); not a final business upload contract. DB statement timeout was handled as safe 503 with recovery; not a full function timeout test. Pooled TLS and persistent cache were verified on spike; clean Preview database session was verified. Function region iad1 and Neon Singapore introduce cross-region latency. No concurrent load, full business scenarios, clinical validation or production release yet. See `docs/VALIDATION.md` for observed evidence and remaining gates.


## Final deployment acceptance and maintenance — 11 December 2026

CP-04.10.5 installation passed 15/15; the project owner approved CP-04.10.6 (15/15), PD-02 and residual limitations. B.7 is closed for academic Preview only. Accepted deployment `sehati-1ui4s5omy` remained Ready after removal of 13 historical deployments; no Production deployment. Automation bypass removed, protection preserved, unauthenticated tests 9/9 and authenticated browser checks 5/5 passed. Do not run `vercel curl` for routine checks after revocation.

Use the current lockfiles (`composer install`, `npm ci --include=dev`); do not resolve new versions casually. B.8.3 confirmed 106/106 PHP packages and four direct npm packages match lockfiles, platform requirements and configuration pass. Run the isolated test preflight described in TESTING_GUIDE before tests. CI workflow has not yet been executed on GitHub. Before enabling Git integration, review Preview/Production deployment settings and team access; do not enable automatic Production deployment. Revalidate configuration and secrets on any future deployment, rather than assuming the accepted deployment proves all future invocations. No full restore, clinical or concurrent load validation.


## GitHub preparation boundary — 11 December 2026

Phase B is accepted 100% (owner acceptance 20/20); B.7 and PD-02 remain accepted for academic Preview only. C.1 and C.2.1–C.2.2 completed configuration review; local main initialized without commit or push. The hardened GitHub CI uses a disposable PostgreSQL service, not Neon, and does not deploy Vercel. Actual CI execution remains pending C.4. Before any future Git integration, review environment scope, deployment protection and access; do not automatically deploy Production. No deployment or database changes were required for this documentation freeze. Keep the accepted protected Preview and separate environment credentials; never expose private deployment or database credentials in repository or CI logs.


## Phase 1 repository acceptance boundary — 12 December 2026

The accepted historical Preview remains a pre-F1 baseline. F1 local implementation and 79-test regression are accepted, but eight-migration cumulative schema, new session marker, resource policies and bearer security have not been validated on Preview. Never infer Preview readiness from local acceptance. Verify Vercel Git integration and automatic deployments (including branch Preview deployments) are disabled or otherwise explicitly approved before pushing/creating a PR. No new deploy, migration, environment mutation or operational token issuance is authorized here. Review the direct/pooled TLS setup, migration owner, runtime app privileges, session cookie behavior, and synthetic-only provisioning on an approved target before deployment. The enhanced synthetic seeder/token provisioning intentionally denies Neon; do not bypass it. Do not use the old seeding instructions against a remote environment. Production remains reserved and unapproved.
