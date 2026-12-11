# SEHATI — Laravel project foundation

Academic demonstration only; synthetic data only. Read `SEHATI_MASTER.md` (latest status register), `docs/DEPLOYMENT_GUIDE.md`, `docs/TESTING_GUIDE.md` and `docs/VALIDATION.md`. One Laravel repository: PHP 8.4, PostgreSQL, Blade, Bootstrap, Vanilla JS, Vite. Foundation Preview accepted; business and clinical workflows are not complete.

## Setup for a fresh team workspace

After team access and branch workflow are approved, clone the approved baseline. Install PHP 8.4 with `pdo_pgsql` and required Laravel extensions, Composer 2, Node 22 (`^22.12.0`), npm and Git. Use the committed lockfiles. Provision a dedicated development database and authorized role; never use the shared Preview or Production database for local work.

```bash
composer install
npm ci --include=dev
```

Only if `.env` does not already exist, copy `.env.example` to `.env` (PowerShell: `Copy-Item .env.example .env` after verifying the target does not exist). Configure local database host, name, username, password and SSL mode; for Neon development use the approved direct endpoint and TLS configuration (at least `require`). Choose a private synthetic demo password of at least 12 characters. Do not paste credentials into chats or commit them. Keep `.env` private; generate an APP_KEY only for a new local environment, not an existing shared one.

```bash
php artisan key:generate
```

Verify the effective Laravel environment is local and database identity matches your approved development target before migrations or seeding. Run the following only on your dedicated empty development database, or after explicit approval of the responsible backend owner for shared environments.

```bash
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. Synthetic demo users: `warga@example.test`, `kader@example.test`, `dokter@example.test` (password from your local environment at initial seeding). For live asset development run `npm run dev` separately. Verify `php artisan route:list` and `php artisan sehati:check`. Do not use destructive migration commands on a shared database. Run tests only after the isolated DB preflight in TESTING_GUIDE.

## Working agreements

- Valentino: `feature/backend`; Rahmadevi: `feature/frontend-warga`; Isyana: `feature/frontend-dokter-kader` (ownership and publication of names confirmed by the project owner; remote branches and collaborator access pending).
- Keep main stable; PR review; coordinate shared layout, API and schema changes with backend owner. Commit both lockfiles, never `.env`, credentials, real medical data, backups, runtime artifacts, vendor or node_modules.
- Use `docs/FRONTEND_GUIDELINES.md`, `docs/API_CONTRACT.md` and `docs/SCREEN_MAP.json`. No force push or unilateral contract changes.

## Current verification (11 December 2026)

Local setup, Neon development/Preview, protected Vercel Preview and local automated tests are validated; full suite 12 tests / 90 assertions. B.7 and Phase B accepted (100%). Local Git main initialized without commit or push; CI configuration hardened with pinned actions and an isolated database gate. Actual GitHub Actions execution, first push, branch creation and collaborator onboarding remain pending. Master Gate F0 remains open. Vercel Preview uses the community PHP runtime; see DEPLOYMENT_GUIDE for approved deployment procedure. Do not enable Production deployment. Never use `vercel env pull` in the Laravel root.

This remains a starter foundation covering 47 Figma screen IDs, shared views, auth/role middleware, two migrations, fixtures, 35 EWS specification rows, service/adapter placeholders, pending API stubs (501), Postman collection, tests and CI definition. EWS, booking, clinical/IoT integrations and P01–P09 are not complete. No clinical readiness claim.
