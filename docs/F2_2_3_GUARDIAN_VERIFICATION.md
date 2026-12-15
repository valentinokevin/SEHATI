# F2.2.3 — Guardian Verification (local acceptance, G4-B)

## 1. Scope and decision record

GD-01–GD-20 accepted by owner. Accepted main: `3f06b93d972ac2fa6ecb982abe194146da1ed872`; local branch: `feat/f2-guardian-verification`. Owner subsequently accepted G4-B as the local automated runtime baseline with the disclosed residual coverage limitations and authorized G5.1–G5.3 (documentation, source review, secret scanning and local checkpoint commit). Remote publication, PR creation, merge, deployment and shared database changes remain unauthorized. This is a synthetic academic fixture-only backend, not production, clinical, browser or formal F0/F1 acceptance.

The local change inventory is 19 paths (7 additions, 12 modifications). G5 preparation changes only this document and the API contract, not the G4-B executable/test source. The source baseline, migration set, dependency locks, frontend, existing SELF/A01 and restricted guest enrollment flows, resource scope, master and original backup remain protected. The checkpoint script must verify exact file bytes, staged tree and secret scan before committing. The commit identity and scan outcome belong to actual terminal evidence; no scan or commit result is asserted here in advance.

## 2. Implemented contract

PD-05: P01 is the canonical synthetic authenticated mother of C01; C01 has a separate fixed UUID `cad13cbe-b14b-5546-8ffe-ef2af2e3aa61`, no user account and no login eligibility. This is an approved fixture identifier, not a claim of deterministic UUID derivation or real kinship. `F2-G1-v3` maps the child identity separately from the P01 guardian account. Ordinary P01–P03 login remains unchanged. No real OCR or population-data provider is involved.

Seven authenticated POST operations under `/api/v1/identity/guardian/` provide reservation (Kader), consent (Warga), verification/recording (original Kader), grant completion (original Warga session), withdrawal (Warga), cancellation (original Kader), and revocation (actual guardian or original currently assigned Kader with role-appropriate reason). See [API contract](API_CONTRACT.md). Reservation requires active assigned kiosk and enabled weekday screening admission. Handoff is encrypted and account-bound (300 seconds); positive decision and proof windows are each 900 seconds, with exclusive upper bounds. A dedicated encrypted database receipt binds completion to the deciding session; Kader records actual guardian decision and verifies the synthetic relationship. A grant materializes only through atomic canonical child creation/reuse, consent and proof linkage, one-time consumption, grant creation, reservation closure and audit. No Visit is created. Verification time is Kader's actual recorded verification time; grant creation/consumption time is Warga completion. Existing resource authorization is reused. Revocation atomically updates grant and consent; fresh verification is needed for re-grant. Completion returns consent UUID as the authenticated guardian's revocation locator. No new authentication eligibility or clinical endpoint is activated.

## 3. Actual local evidence

The following are owner-supplied terminal results, not independent remote CI or production evidence. PHP 8.4.28, PHPUnit 12.5.48, isolated PostgreSQL 16; Vite 8.4.2.

| Checkpoint | Result | Disposition |
|---|---|---|
| G2–G3 v1 | Guard blocked physical table count | Superseded; no source applied |
| G2–G3 v2 | 94 PHP tests, 3,520 assertions | Initial targeted PASS |
| G4 | 11 of 12 Guardian HTTP tests; 449 assertions, 1 setup error | Fixture ordering corrected, not service failure |
| G4-A focused | 1 test, 58 assertions | PASS |
| G4-A targeted | 12 tests, 476 assertions | PASS |
| G4-A full | 389 PHP tests, 17,711 assertions; 28 JS; Vite build | PASS, superseded by timestamp correction |
| G4-B focused | 1 test, 55 assertions | PASS |
| G4-B targeted | 12 tests, 480 assertions | PASS |
| G4-B full | 389 PHP tests, 17,714 assertions; 28 JS, zero failures; Vite build 127 ms | Owner-accepted local runtime baseline |

G4-B full PHP elapsed 246.163 seconds, peak memory 68.50 MB. The full suite includes the 12 Guardian HTTP and 2 Guardian Contract tests; do not add focused/targeted counts to integrated totals. 417 integrated PHP/JS tests. Local R6-C baseline had 375 PHP tests, 16,829 assertions and 28 JS tests. Full G4-B assertion count differs from G4-A by 3 while targeted count differs by 4; the concurrent cancel/complete test has valid alternative terminal branches with different assertion counts, which is a plausible explanation, not an observed branch attribution. Known synthetic exception canary originates in the existing Foundation Security test and that test passed; no broad production logging conclusion is inferred.

The G4-B guard verified exactly 32 application tables plus Laravel `migrations` (33 physical tables), 8 migration records, no residual application records and no other client connections, before and after runtime commands. No migrations were run. Actual route-inventory test passed for 90 application routes, 32 authenticated human JSON endpoints (22 POST), and 6 restricted guest POST endpoints. Existing patient registration placeholder remains 501. Existing schema integrity, authentication, identity, enrollment, resource authorization, technical security and frontend regression suites passed.

Final G4-B executable/test SHA-256:
- `app/Services/Identity/GuardianVerificationService.php`: `f1d5ddcf4f08496e3cadfe1bdb54bcbee6af0e3523796fedebe3915eae9520ce`
- `tests/Feature/GuardianHttpTest.php`: `02e806bf0c422fced7e20d06ae7324331cb0fe21e3a4559053ae5458238c09ee`

## 4. Coverage reconciliation and residual disposition

| Verification domain | Bounded evidence |
|---|---|
| Lifecycle, attribution, child profile reuse and fresh re-grant | Guardian HTTP real grant/revoke/regrant; focused timestamp test separates verification from completion by 30 seconds |
| Wrong account, decline, replay, cleanup | Guardian HTTP wrong-account/decline/replay/cleanup |
| Original session binding; withdrawal after receipt loss | Guardian HTTP cross-session/receipt-loss test |
| Expiry and contention | Guardian HTTP expiry/independent receipt-lock test, handoff boundary/tamper/confirmation, exclusive proof deadline with live session |
| Rollback | Grant failure after consumption and audit insert; revoke failure and original Kader correction authority |
| Canonical child collision | Guardian HTTP collision rejects adoption/overwrite |
| Assignment, calendar, noon | Guardian HTTP admission/completion and rechecks |
| Concurrent terminal operation | Independent HTTP kernels race cancellation against completion; exactly one terminal action succeeds in tested run |
| Role, CSRF, guest, scope and catalog separation | Foundation Security, Guardian Contract, Identity Adapter and existing authorization/regression tests |

Owner accepts bounded local runtime evidence, not exhaustive coverage. Exact individual GV-T01–GV-T40 register was not fully reconstructed and is not marked individually passed. Dedicated concurrent completion across distinct kiosks, guardian-specific logout/history-session rotation, rate-limit exhaustion on every guardian endpoint, and recovery from corrupted (rather than missing/expired) encrypted receipt are not established by the dedicated tests. Existing general controls passing does not prove every guardian-specific combination. In particular, a corrupt encrypted receipt fails closed at receipt parsing; cleanup recovery for such corruption remains unverified and may require separate remediation. Additional races, failure points and security review remain outside the tested subset. These are residual coverage limitations explicitly disclosed and accepted for this local academic checkpoint, not waived for production.

Browser/API-client acceptance using independent synthetic Kader/Warga sessions, frontend Guardian workflow, physical kiosk, target proxy/HTTPS, pooled PostgreSQL behavior, clinical validation, production security review and broader screening-hours decision remain open. Do not label API-level tests as browser UI acceptance. No change to master gate status or roadmap completion is implied.

## 5. Integration controls and next gate

G5 local checkpoint must preserve the exact 19-path scope and G4-B executable/test bytes. Source review is bounded to candidate inspection and exact scope, static lint, Git whitespace and index/tree verification; it is not an independent exhaustive audit. Scan complete candidate file contents (including additions and docs) using local Gitleaks with redaction, no ignored findings or automatic suppression. The gate stops on scan failure or unexpected state; do not publish, reset or loosen controls to obtain a pass. Scan scope is the candidate files, not all existing history; repeat outgoing-history scanning before any future publication. Original backup `1c58078f8f96eb185b3edd337a6b829f168b7a80` and recovery checkpoint `29858614dcd37f6c724f880c31325ad932747556` remain protected. Remote main and permanent branches must remain unchanged during local checkpoint. No automatic push, PR, merge, deployment, CI bypass, shared database action or further module development follows from this local acceptance.
