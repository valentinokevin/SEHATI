# F1.4.7 — Local Integration Acceptance

## 1. Integration metadata

- Date: 14 December 2026.
- Branch: fix/warga-nik-auth.
- Scope: synthetic academic demonstration.
- Status: local and remote integration verified; see Section 11 for final repository evidence and superseding owner decision.
- Owner acceptance: OA-01 through OA-07 recorded previously.

Original F1.4 baseline:

`c56e5642d658baaf1bcd45bcf59150d81421cbad`

Owner-accepted corrective checkpoint:

`731b1575bde23a7bf7b1d473c24eb3812837df9b`

Incoming main checkpoint, including PR #4:

`77d34018083fb39a068f0257264a6ef521e1e56d`

The merge preserves both implementation histories without
rebasing, resetting or overwriting permanent branches.

## 2. Remote synchronization assessment

Remote main advanced eight commits after the original baseline.
The corrective branch contained six local-only commits.

The incoming changes contain five primary screens:

- D01: Doctor login.
- K01: Kiosk activation.
- K03: Patient assistance.
- K04: Kiosk session closure.
- K05: Manual measurement.

All incoming frontend changes are preserved.

## 3. Combined source integrity

| Metric | Result |
|---|---:|
| Corrective files | 54 |
| Incoming frontend files | 13 |
| Combined source files before this document | 67 |
| Direct changed-file overlap | 0 |
| Merge conflicts | 0 |
| Combined insertions before this document | 10817 |
| Combined deletions before this document | 122 |

All 54 corrective files and 13 incoming files were verified
against their respective parent checkpoints.

No migration, dependency or PHPUnit configuration changes
were introduced.

## 4. Combined automated regression

| Verification | Actual result |
|---|---|
| PHP tests | 128 passed |
| PHP assertions | 13948 |
| PHP execution time | 74.878 seconds |
| PHPUnit exit code | 0 |
| JavaScript tests | 28 passed |
| Combined automated tests | 156 passed |
| Vite production build | PASS, 139 ms |
| Blade compilation | PASS |
| Testing database | sehati_test |
| Application tables | 32 |
| Applied migrations | 8 |
| Pre-test residual records | 0 |
| Post-test residual records | 0 |

Existing authentication, session, role authorization,
database constraints and technical API boundaries passed
the combined automated regression.

## 5. Local browser compatibility

Browser: Safari.
Environment: local.
Application address: 127.0.0.1:8001.

Developer-reported observations and screenshots:

- Doctor login and dashboard rendering succeeded.
- Incorrect doctor password was rejected.
- Reloading the doctor login cleared email and password.
- Failed doctor login and logout redirected to general staff login.
- Doctor dashboard, queue and history interfaces rendered.
- Kader activation keypad preview was usable.
- Actual kiosk activation remained disabled.
- Kader assistance and related navigation were exercised.
- Session closure interface remained a preview.
- Manual measurement input was usable.
- Actual clinical persistence remained unavailable.
- Warga NIK authentication and existing Warga shell remained usable.
- Final Warga visual design awaits a separate frontend contribution.

The browser observations establish local compatibility in the
tested scope. Ordinary reload does not independently establish
guest credential protection under every browser Back or BFCache
restoration condition.

Final Figma fidelity, cross-browser verification and physical
kiosk acceptance remain separate gates.

## 6. Business data integrity

Database: local sehati_dev.
Role: sehati_dev_app.
Address: 127.0.0.1.
Application tables: 32.
Applied migrations: 8.

| Record type | Before | After |
|---|---:|---:|
| Users | 3 | 3 |
| Patient profiles | 1 | 1 |
| Kiosk sessions | 0 | 0 |
| Visits | 0 | 0 |
| Measurements | 0 | 0 |
| EWS assessments | 0 | 0 |
| Consultation records | 0 | 0 |
| Prescriptions | 0 | 0 |
| Referrals | 0 | 0 |

Before and after business data fingerprint:

`2d55f5cc5c96bdf5c3c85c2075c59e4a33fb7225dda904083008b33d9a8e3c4a`

Result: identical.

Session, cache and cache lock tables were excluded.
This verifies the compared persisted application records,
not the absence of every possible transient operation.

## 7. Integration backlog

| ID | Finding | Disposition |
|---|---|---|
| INT-UX-01 | Doctor failed-login and logout redirect consistency | Follow-up UX refinement |
| INT-UX-02 | Kader PIN keypad preview | Align with PD-21 no-PIN authentication design |
| INT-UX-03 | Framework and doctor navigation coexist | Shared layout refinement |
| INT-K01-01 | Kiosk activation disabled | Pending domain backend |
| INT-K05-01 | Manual measurement persistence disabled | Pending domain backend |
| INT-FE-01 | Final Warga frontend not integrated | Pending Warga frontend PR |

The keypad is a local visual preview and is not an
additional authentication mechanism.

No domain operation may be enabled merely to complete
a frontend demonstration. Existing server-side authorization
and clinical validation remain mandatory.

## 8. Repository protection and deployment assessment

The following GitHub rulesets were verified as active:

- 29260429: SEHATI Main Protection.
- 29262120: SEHATI Peer Review.

Main Protection has no bypass actors.
Peer Review has a repository-role pull-request-only bypass.

The required test status, up-to-date branch, resolved review
threads and at least one valid peer approval must be satisfied.
Owner bypass will not be used for this integration.

The reviewed Vercel project was not connected to a Git repository.
Production branch configuration was absent. Git-triggered
deployments through that project connection were not active.

Standard Protection was enabled. Existing deployment exposure
and external deployment triggers remain outside this verification.

No Vercel configuration was changed.

## 9. F2 preservation

The original F2 worktree remains preserved at:

`backup/f2-2-2-before-nik-auth`

`1c58078f8f96eb185b3edd337a6b829f168b7a80`

F2 compatibility and registration architecture remain deferred.
No F2 source integration, shared migration or seeding is authorized.

## 10. Local integration decision

Combined source verification: PASS.
Combined automated regression: PASS.
Local browser compatibility: PASS within tested scope.
Post-browser business data verification: PASS.

The local integration candidate is ready for a merge checkpoint.

Outstanding gates:

- Pre-push repository and secret hygiene verification.
- Remote GitHub Actions execution against the submitted candidate.
- Independent peer approval and review-thread resolution.
- Controlled merge into main.
- Final integration acceptance.
- Production, clinical and formal F0/F1 acceptance.
- F2 adaptation.

This record does not authorize production deployment,
shared database writes or unreviewed remote merge.


## 11. Remote integration and post-merge acceptance

Date: 14 December 2026.

PR #5:
https://github.com/valentinokevin/SEHATI/pull/5

The local-only status and no-bypass decision recorded above
represent the original integration checkpoint.

The owner subsequently authorized the limited peer-review
exception under master §49.7. The original decision is
retained as historical evidence.

| Verification | Actual result |
|---|---|
| Gitleaks version | 8.30.1 |
| Outgoing history scan | Six commits reported; no detected leaks |
| Final committed snapshot scan | No detected leaks |
| Remote push CI | PASS |
| Pull request CI | PASS |
| Post-merge main CI | PASS |
| PHP tests per CI execution | 128 |
| PHP assertions per CI execution | 13951 |
| JavaScript tests per CI execution | 28 |
| Combined tests per execution | 156 |
| Unresolved review threads | 0 |
| Merge conflicts | 0 |
| PR changed files | 55 |
| Independent peer approval | Not obtained; owner exception authorized |
| Local main synchronization | PASS |

Secret scanning is limited to the scanner rules and scope.
It does not establish absolute absence of sensitive information.

Candidate:

`24e767eefc03d6befe6dccac26ad174ae0653144`

Accepted main:

`a40b47c2d44ede01ff66988110b98aa198bf6c27`

Identical Git tree:

`aeaef70575f2f37cc0b3b69d050d4379e12e48e0`

CI execution evidence:

- https://github.com/valentinokevin/SEHATI/actions/runs/49315468634
- https://github.com/valentinokevin/SEHATI/actions/runs/49315837287
- https://github.com/valentinokevin/SEHATI/actions/runs/49317257845

Owner-authorized technical review:

https://github.com/valentinokevin/SEHATI/pull/5#issuecomment-7703494508

Repository integration: PASS.

The corrective implementation and incoming frontend
history are preserved. Main Protection remains active.
Both local worktrees were verified clean after synchronization.
The F2 backup remains unchanged.

Formal F0/F1 gates, clinical acceptance, infrastructure
validation and F2 adaptation remain separate obligations.
No production deployment or shared database writes authorized.
