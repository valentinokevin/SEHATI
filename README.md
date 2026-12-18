# SEHATI — Smart Telehealth Kiosk

Smart Telehealth Kiosk Berbasis IoT untuk Skrining Kesehatan Mandiri di Posyandu Pedesaan. Kelompok 2, Inovasi Sistem Informasi dan Teknologi, S1 Sistem Informasi, Universitas Airlangga.

**Academic demonstration only — synthetic data only.**

## Application overview

SEHATI integrates Warga, Kader and Dokter workflows for identity verification, kiosk screening, rule-based early warning, appointment scheduling, telemedicine, medical history and simulated RME synchronization. External identity, IoT and RME capabilities are simulated; the system is not clinically validated.

Stack: Laravel 13, PHP 8.4, PostgreSQL, Blade, Bootstrap, Vanilla JS and Vite. The protected Preview runs on Vercel with Neon PostgreSQL.

## Current release — 18 December 2026

- [Protected Preview](https://sehati-h0ci023l2-sehati1.vercel.app) — Ready; authorized platform access required.
- Application baseline: `9df6e85d550c70e9ff4c58bdd7373398efb1a24d` ([PR #21](https://github.com/valentinokevin/SEHATI/pull/21)).
- Push, PR and post-merge CI: PASS. Rendered P01 including cancellation and re-reservation: PASS locally. Live smoke test: 10/10 reported by owner.
- Release verdict: **PASS WITH QUALIFICATIONS**. Full live P01–P09, formal visual/responsive/accessibility acceptance and historical gate reconciliation remain incomplete. No Production or clinical readiness claim.
- Screening admission: weekdays 08:00–12:00 WIB, subject to service calendar; activation 08:00–16:00 WIB.

See [master §51](SEHATI_MASTER.md#sec-51) for the current status and [technical handover](docs/SEHATI_FINAL_HANDOVER.md) for release evidence and maintenance.

## Setup for a fresh team workspace

After team access and branch workflow are approved, clone the approved baseline. Install PHP 8.4 with `pdo_pgsql` and required Laravel extensions, Composer 2, Node 22 (`^22.12.0`), npm and Git. Use the committed lockfiles. Provision a dedicated development database and authorized role; never use the shared Preview or Production database for local work.

```bash
composer install
npm ci --include=dev
```

Only if `.env` does not already exist, copy `.env.example` to `.env` (PowerShell: `Copy-Item .env.example .env` after verifying the target does not exist). Configure the approved local PostgreSQL 16 development target (`sehati_dev`, role `sehati_dev_app`, 127.0.0.1:5432). Remote seeding is prohibited. Choose a private synthetic demo password of at least 12 characters. Do not paste credentials into chats or commit them. Keep `.env` private; generate an APP_KEY only for a new local environment, not an existing shared one.

```bash
php artisan key:generate
```

Verify the effective Laravel environment is local and database identity matches your approved development target before migrations or seeding. Run the following only on your dedicated empty local development database. The seeding guard rejects remote targets; do not bypass it.

```bash
php artisan migrate
php artisan db:seed
npm run build
php artisan serve
```

Open http://127.0.0.1:8000. Use the synthetic accounts provisioned by the approved local seeder. For live asset development run `npm run dev` separately. Verify `php artisan route:list` and `php artisan sehati:check`. Do not use destructive migration commands on a shared database. Run tests only after the isolated DB preflight in TESTING_GUIDE.

## Working agreements

Valentino coordinates backend and release; Rahmadevi owns Warga frontend; Isyana owns Dokter/Kader frontend. Keep main stable, use reviewed PRs and required CI, and coordinate shared API, schema and layout changes. Commit lockfiles; never commit credentials, `.env`, real medical data, backups or runtime artifacts. No force push, unilateral contract changes or security bypass. Feature freeze applies to the released application baseline.

## Technical documentation

- [Master governance](SEHATI_MASTER.md)
- [Deployment guide](docs/DEPLOYMENT_GUIDE.md)
- [Testing guide](docs/TESTING_GUIDE.md)
- [Validation](docs/VALIDATION.md)
- [API contract](docs/API_CONTRACT.md)
- [Frontend guidelines](docs/FRONTEND_GUIDELINES.md)
- [Screen map](docs/SCREEN_MAP.json)

Historical status in earlier documents is dated evidence; consult master §51 for current release status. Run tests only on the approved isolated database. Never use `vercel env pull` in the Laravel root or deploy to Production without separate authorization.
