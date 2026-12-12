# F1 — Consolidated local backend acceptance

**Evidence date:** 12 December 2026. **Status:** 12/12 local backend checkpoints owner accepted. **Formal Gate F1:** OPEN — cumulative repository review, PR, CI, team integration and Gate F0 conditions pending. This is a proposed documentation record for owner review, not a claim of merge/deployment. It supersedes prior “candidate”, “pending runtime”, and “not implemented” status text only for the accepted F1 foundation; it does not replace historical specifications or the master requirements.

## Baseline and acceptance register

Repository `valentinokevin/SEHATI`, baseline `39fd87214bd5fc91483d8865463d129edf83dcf8`; master Git blob `ffa04408f09111546db6fd6e48dc4c78c8a0af6e`. Owner approved controlled parallel backend development with Gate F0 open. No clinical data or deployment authorization.

| Checkpoint | Accepted scope / evidence |
| --- | --- |
| F1.1.1–F1.1.4 | Reconciled requirements, approved ERD, dictionary and enum/state machine |
| F1.2.1 | 6 additive migrations; 32 application tables, 354 columns; rollback/reapply passed |
| F1.2.2 | 27 models, 142 relationships, 259 casts; 15 tests / 1,967 assertions |
| F1.2.3 | 15 factories, guarded seeders, three synthetic scenario inputs; 20 / 2,418 |
| F1.2.4 | 27 / 8,308; 112 CHECK probes, 226 NOT NULL probes, composite FK, unique indexes and rollback |
| F1.3.1 Rev.1 | 39 / 8,608; session lifecycle, 900 s idle, 300 s history proof, CSRF and database session isolation |
| F1.3.2 | 51 / 8,802; ownership, guardian consent, doctor assignment, active kader scope; 14 resource-guarded endpoints |
| F1.3.3 Rev.1 | 66 / 9,264; bearer-only technical principal, explicit abilities, expiration/revocation, device/kiosk binding, timezone-independent active screening |
| F1.3.4 Rev.1 | 79 / 11,413; 13 integration tests / 2,149 assertions, exact 69 application route inventory and error privacy |

All counts are local evidence supplied by owner, not line coverage. Full F1.3.4 elapsed 49.066 s, 58.50 MB; PHP 8.4.28/PHPUnit 12.5.48. Database checks before/after: dedicated PostgreSQL 16 `sehati_test` / `postgres` / loopback:5432 / public; 32 tables, 354 columns, 195 new named constraints, 73 explicit new indexes; all application tables empty. 107 changed files (14 modified tracked, 93 new, 0 staged) verified. 274 UTF-8 files scanned; no heuristic secret pattern matches. Composer audit: 0 advisories and abandoned packages; npm audit: 0 findings; both exit 0. Advisory and heuristic findings are point-in-time evidence, not comprehensive security certification.

## Accepted security decisions and later obligations

- Human session with CSRF; idle 900 s, history proof 300 s, session encryption, host-only HttpOnly cookie, SameSite Lax, HTTPS Secure outside local/testing, no-store response policy. Existing sessions require fresh login. Physical kiosk browser/IndexedDB cleanup still outstanding; do not discard unacknowledged events.
- Role + database-backed resource scope; guardian grant and matching consent, active doctor profile/current visit assignment, active assigned kiosk/screening for kader. Missing/forbidden well-formed resource UUIDs have equivalent 403. Business services must recheck authorization/state in the transaction and serialize only approved fields.
- Device bearer uses Sanctum with session fallback disabled, explicit measurement/sync abilities, simulated authorized Device, READY and ACTIVE kiosk, issuance kiosk binding, no wildcard/permanent tokens, default 60 minutes and max 24 hours. Rate limit 120/min IP, 60/min device; 64 KiB JSON. Historical same-kiosk sync envelope only; nested authorization/idempotency/ACK pending F7. Provisioning is local/testing only, not a public API or remote provisioning approval. Token lifecycle audit, distributed limiting/trusted proxies pending.
- Route inventory and API JSON error/no-store/generic server error policies verified. The test-only synthetic exception canary logs a stack trace; this does not certify logging redaction. Every domain controller is still a scaffold/501 unless separately implemented and tested. No fake measurements, EWS, prescriptions, dispatch or synchronization success.
- F1.1 design documents and implementation reports preserve earlier checkpoints as historical; physical schema and approved test baseline are current. Master requirements/PD IDs/ownership unchanged. P01–P09 E2E, EWS clinical simulation engine, concurrency, browser integration and production clinical validation not passed.

## Repository and formal gate

Read-only GitHub snapshot at review: main and all three feature branches at baseline commit, no open PR; `rhmaadevii` and `isyanafajrzqi-hue` both write. Main Protection and Peer Review active; required check `test`, PR and strict up-to-date; one peer approval under separate ruleset, admin bypass only for peer review. No bypass of required CI. C.7.3–C.7.5 and C.8 evidence outstanding. Confirm independent team environments and browser/role smoke, no shared/remote destructive tests; CI must pass on exact proposed commit. Review actual Vercel Git automation before any push/PR to avoid unintended deployment. No new development/Preview/Production migration, deployment, change to lockfiles, or credentials authorized. Formal Gate F1 is not PASS until all relevant conditions close or an owner-approved explicit deviation is recorded under master §41.
