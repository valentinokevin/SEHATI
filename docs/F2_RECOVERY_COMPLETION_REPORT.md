# F2 Recovery Completion Report — R7 candidate

Date: 15 December 2026 (WIB). Scope: local synthetic academic backend recovery, F2.1.2–F2.2.2 only. Status: R0–R6 owner-accepted; R7 documentation/CI candidate; local R7 checks and owner acceptance pending. No publication, deployment, production or clinical acceptance.

## 1. Provenance and regression evidence

| Stage | Local checkpoint | PHP tests | Assertions | JS tests |
|---|---|---:|---:|---:|
| F1.4 | `f0cf95fbc559eab66c5e0043bf14ee642e2e30fc` | 128 | 13,948 | 28 |
| R1 | `0e1961a80062c64be5b894570868e87c39c43aa0` | 202 | 14,137 | 28 |
| R2 | `3bff20dd2f4403422eacb9605790e50b6fc9c6ad` | 240 | 14,404 | 28 |
| R3 | `031160548c805d2cda102cb0ee3e342a305eb192` | 258 | 14,753 | 28 |
| R4 | `dd7454de329a5e654d315c2841ecb8602e111285` | 314 | 15,460 | 28 |
| R5 | `9509aafe3a7dc455137f6e5e950435a180f6a280` | 337 | 15,747 | 28 |
| R6 | `c704dfb1e6d38b3c2c875ab6b1a642543853b3ef` | 375 | 16,829 | 28 |

All counts above are owner-provided local runtime results; R6-C is the final integrated PHP/JS evidence, not a new R7 test execution. R6-C corrected two test fixture setup errors while retaining application controls; both targeted tests passed before full regression. R3-D likewise corrected a test assertion, not production session logic. R6-C pre/post database guards reported 32 application tables, 8 migrations, no residual rows and no other clients. R7-A reported zero detected outgoing-history findings from accepted main exclusive through R6, and a clean checkpoint. The original backup `1c58078f8f96eb185b3edd337a6b829f168b7a80` remains preserved; common ancestor `13d9f4ee25ddcad75ccbd62f98858646c3b964b0`. R7 review ZIP: SHA-256 `8c5911e8c47067af15266008f9e43a06e27b257a64e5674b86e5fdfcb4b0ddc4`, 81 entries, 80 source provenance hashes checked against archive metadata. This is bounded evidence, not an independent full repository audit.

## 2. Recovery disposition

The 62-path historical register in [recovery plan](F2_RECOVERY_ADAPTATION_PLAN.md) is accounted for by 55 historical executable/shared paths recovered or adapted in R1–R6 and seven historical documents restored in R7 with provenance and explicit supersession. Current R6 cumulative inventory is 58 unique paths: 55 historical paths plus the three new enrollment files. Reconciled files can appear in more than one checkpoint; these are inventory counts, not a percentage of the whole backend. R7 candidate changes only documentation and CI, not executable application code, migrations, frontend, dependency manifests/locks, master or backup. The seven historical documents are records, not normative current acceptance.

| Phase | Current implementation and evidence | Limits |
|---|---|---|
| R0 | Main-first recovery, schema-preserving design and explicit scope approvals | No formal clinical or production approval |
| R1 | `F2-R1-v2` exact synthetic catalog and deterministic mock adapters; `IdentityAdapterTest` | No external provider, upload or real identity |
| R2 | Authenticated canonical ownership, Kader accountless scope, consent-gated verification, transactions and audit; `IdentityVerificationServiceTest`, `IdentityRulesTest` | No guardian execution; service tests distinct from HTTP |
| R3 | PostgreSQL-backed serialized web session, persisted validation, rotation/stale-cookie and lost-lock safeguards, pending reconciler and rate limit; `IdentityPreActivationTest` | No distributed or deployed infrastructure certification |
| R4 | Five authenticated operations, strict parser and actual route/CSRF/RBAC checks; `IdentityHttpCandidateTest`, `FoundationSecurityGateTest` | Initial handoff binds intended account, first valid decision binds recipient session; not pre-bound to a specific recipient session |
| R5 | Internal existing-patient masked resolution and explicit confirmation/one-use verification consumption; `ExistingPatientServiceTest`, `ExistingPatientProjectionTest` | No resolve/confirm HTTP endpoint |
| R6 | Internal A01 accountless registration plus separate restricted guest enrollment; `NewPatientRegistrationServiceTest`, `NewPatientConflictTest`, `RestrictedEnrollmentTest` | No accountless registration HTTP endpoint, unrestricted registration, automatic login or guardian activation |

COMPAT-G01–G04 from the recovery plan are addressed within this synthetic local scope: canonical catalog; separate pre-login flow; main-first shared middleware/routes; NIK login with linked profiles and updated actual route tests. Do not interpret this as new formal F0/F1 gate closure.

## 3. Architecture decision reconciliation — substantive record, not invented original wording

The owner repeatedly confirmed IC-D01–IC-D12, EN-D01–EN-D12 and RC-D01–RC-D06 as controlling decisions. Exact original numbered texts and authoritative one-to-one mapping have not been recovered from the supplied archive, plan or prior records. Therefore individual decision IDs are **not** assigned inferred meanings here, and documentary closure of those original numbered sets remains pending retrieval or explicit owner adoption of a replacement decision record. The following traceability matrix documents currently supported substance (accepted implementation and later explicit R6-B2 route/eligibility/pairing approval), not reconstructed quotations or a claim of exact original-text equivalence.

| Topic | Current disposition | Source / evidence |
|---|---|---|
| Synthetic catalog | P01/P02/P03 only ordinary login eligibility; reserved A01 accountless, C01 guardian-deferred, absent lookup negative; P02/P03 DOB null, aliases internal, factory range test-only | `database/fixtures/identity_v1/authorization.json`, `dukcapil_reference.json`, `ocr_cases.json`, `provider_behavior.json`; authentication contract; R1/R2 tests |
| Identity vs authentication | One web guard, Warga NIK/password with exact linked canonical profile; staff email login; no identity proof as credential/reset | `PreVisitContextService`, F1.4 authentication contract, R2/R4 tests |
| Session and consent | Durable session lock, explicit subject decision, one-use consent handoff, expiry, recheck and revoke; verified identity not authorization | `IdentitySerializedStartSession`, `IdentityPersistedSession`, `IdentityConsentService`, `IdentityVerificationService`, R2–R4 tests |
| Recovery architecture | No schema change, actual actor attribution, no dummy user, no automatic patient adoption, historical backup immutable, main-first reconciliation | recovery plan sections 3–6, R0 acceptance, R5/R6 tests |
| Restricted enrollment | Supervised Kader authorization, six guest + two Kader POST operations, bound guest session, one-time 8-digit pairing (300s, 3 attempts), separate 900s pre-verification/proof windows | explicit R6-B2 owner approval, `RestrictedEnrollment`, `EnrollmentApiController`, API contract R6 |
| Durable evidence | Authenticated encrypted cache receipt, bounded expiry cleanup, no plaintext password or code in audit, minimal SYSTEM pre-account events; real Kader attribution for authorization/cancellation | `RestrictedEnrollment`, `RestrictedEnrollmentTest` |
| Eligibility and completion | Only P01–P03 with neither canonical account nor profile; exact alias/UUID/NIK, deferred SELF consent and verification, atomic user/profile/evidence/link/audit and receipt deletion; conflict/expiry rollback | R6-B2 approval, `RestrictedEnrollment`, R6 tests |
| Password and fresh login | 12 Unicode code points minimum, 72 UTF-8 bytes maximum, no NUL, exact confirmation, bcrypt, fresh login after invalidation, no auto-login | R6-B2 approval, `RestrictedEnrollment::validPassword`, actual NIK login test |
| Withdrawal and contention | Guest withdraws receipt; original Kader issuer can cancel its own unlinked reservation even after assignment loss; no fabricated closure, no clinical cascade; bounded locks and fail-closed behavior | `RestrictedEnrollment`, `IdentityPreActivationLifecycle`, R3/R5/R6 tests |
| HTTP and privacy | 16 KiB raw JSON, strict shape, role/session/CSRF, private/no-store, shared rate limits; no guest demographic disclosure or regular identity access | API contract, route security inventory, R4/R6 tests |
| Scope and publication | No guardian/new clinical flow, real providers, frontend changes, migration, deployment or unrestricted signup; PR/CI separate from local acceptance | recovery plan, owner R6/R7 approvals |

R6 enrollment reservations also recheck the kiosk service-day/screening-hours predicate at later stages, including completion; this is stricter than historical R2 reservation completion semantics. This implementation-specific behavior should be reviewed before frontend integration (especially a pairing started near noon), not silently equated with old F2 documentation. No change to the executable behavior in this R7 candidate.

## 4. Current API and operational boundaries

Normative HTTP payloads/statuses are in [API_CONTRACT.md](API_CONTRACT.md), specifically R4 and R6 with the current-status notice. Inventory: 83 application routes; 25 authenticated human JSON endpoints, 15 authenticated human JSON POST endpoints; 6 restricted guest JSON POST endpoints. Framework-managed routes are excluded by the foundation security inventory test. Five R4 identity operations and eight R6 enrollment operations are active within local fixture-only scope. Existing patient resolve/confirm and A01 registration remain internal; `POST /api/v1/patients` remains 501 for authorized callers. No clinical Visit, measurement or health-profile workflow, guardian receipt/grant or real OCR/Dukcapil. Existing F1.4 authentication, CSRF, idle 900s/history proof 300s, separate technical token path and role controls preserved within tested scope. Browser/UI wiring for enrollment is not implemented by this recovery.

## 5. Security and CI disposition

- SEC-F2-01/02: original scan reported two findings for one distinct synthetic failed-extraction fixture label; six references in five historical paths. Prior owner disposition classified the label as fixture-only, not a credential. The label was normalized to `P01_NO_TEXT` in executable recovery and the one historical documentation reference. No scanner disable or broad allowlist. R7-A outgoing Git history through R6 reported zero findings; the R7 candidate must pass cumulative source scan and the final outgoing range must be scanned again after a separately authorized R7 commit. Original backup is excluded from outgoing history and remains unchanged; do not claim all repository history has been scanned or sanitized.
- CI-MAINT-01: candidate changes checkout to official `v5.1.0` (`fbc6f3992d24b796d5a048ff273f7fcc4a7b6c09`) and setup-node to `v5.0.0` (`a0853c24544627f65ddf259abe73b1d18a591444`), with automatic package-manager caching explicitly disabled to preserve prior behavior. These are Node 24 action runtimes; application Node remains 22. Sources: https://github.com/actions/checkout/releases/tag/v5.1.0 and https://github.com/actions/setup-node/releases/tag/v5.0.0 . Preserve `persist-credentials: false`, read-only permissions, isolated PostgreSQL 16, disposable CI database guard, exact dependency installation commands and regression steps. No assertion that these are the latest possible action releases or that remote CI has run. Required remote CI on the final PR remains open.

## 6. Final acceptance register

| Gate | Evidence/status at candidate preparation |
|---|---|
| R6 runtime (all 375 PHP + 28 JS) | PASS from R6-C; executable source unchanged by proposed R7 |
| R7-A integrity/history scan | PASS from owner terminal log |
| R7-B historical documents, source scan, CI diff | Candidate; local gate to verify exact files |
| Build and Blade compilation | Pending local R7-B results; existing installed dependencies only, temporary build/compile output |
| Browser acceptance | F1.4 Safari evidence is historical; current full R7 browser handoff not established. No enrollment frontend added. Existing route tests exercise real Laravel HTTP and durable sessions, not a real browser. |
| Original numbered IC/EN/RC text | Outstanding documentary provenance; substantive matrix above available for owner review |
| R7 commit and outgoing scan | Pending separate owner authorization and actual scan |
| Remote PR/required CI and review | Pending publication authorization, remote results, and applicable owner/independent review policy (master §49.7); do not claim peer review completed |
| Production, deployment, F0/F1 formal and clinical acceptance | Open; not authorized by recovery |

Before merge: verify exact final candidate hashes and protected refs; record actual R7-B results; obtain owner acceptance including documentary gap disposition; commit only approved R7 files; rescan outgoing history and confirm remote main; publish only after authorization, then obtain actual PR CI and review. Browser acceptance must be recorded against an isolated synthetic environment with separate Kader/guest sessions and no shared/Neon writes: portal login forms, guest denial of protected pages, supervised pairing/consent/verify/complete using approved API client where UI is absent, fresh Warga login, logout/stale session and Back/BFCache behavior. Do not call an API-client flow a completed browser UI workflow. No standalone seed or migration against the existing test database; use only separately authorized disposable fixture environment and record cleanup. Cross-browser, physical kiosk, target proxy/HTTPS, target pooled PostgreSQL, Figma, clinical and production gates remain open. F2.2.3 is not automatically authorized by R7.
