# F1.4.6 — Security and Regression Acceptance

## 1. Acceptance metadata

- Date: 14 December 2026.
- Branch: `fix/warga-nik-auth`.
- Starting checkpoint: `4c50afc48565310e908bbb5ef8f565632513b954`.
- Main baseline: `c56e5642d658baaf1bcd45bcf59150d81421cbad`.
- Environment: isolated local development and testing.
- Classification: synthetic academic demonstration only.
- Status: PASS within the verified local implementation scope.
- Technical owner acceptance: recorded on 14 December 2026.
- Peer review and remote CI remain pending.

This record documents developer-executed terminal evidence.
It is not an independent penetration-test certification,
production security approval or clinical validation.

## 2. Audit checkpoints

| Step | Audit scope | Result |
|---|---|---|
| 49 | Security baseline and repository audit | Complete |
| 50 | Credential validation and authentication | Complete |
| 51 | Session, CSRF, cookies and authorization | Complete |
| 52 | Sensitive data and exception handling | Complete |
| 53 | Frontend and browser lifecycle | Complete |
| 54 | F2 backward compatibility | Assessment complete |
| 55 | Dependencies, CI and configuration | Complete |

F2 assessment completion does not establish F2 integration
compatibility. Required adaptation remains deferred.

## 3. Remediation implementation

| Package | Scope | Local result |
|---|---|---|
| 56.1 | History reauthentication hardening | PASS |
| 56.2 | Credential security regression | PASS |
| 56.3 | Exception and logging protection | PASS |
| 56.4 | Shared API helper hardening | PASS |
| 56.5 | CI and testing infrastructure | PASS |
| 56.6 | Authentication contract reconciliation | PASS |
| 56.7 | Consolidated remediation source acceptance | PASS |
| 57 | Full regression and database integrity | PASS |

Implemented controls include shared password byte validation,
body-only login and history credentials, proof revocation before
history validation, restricted input flashing, application-local
exception argument suppression and hardened human JSON Fetch
boundaries.

Existing credential lookup and maintenance exception sanitization
was verified using controlled fault injection and in-memory logs.
Successful password rehash, failed-login hash preservation and
disabled rehash behavior were verified.

JavaScript regression execution was added to CI. Page marker
feature tests now run without generated Vite assets.
Local Composer authentication configuration is Git ignored.

## 4. Security finding register

| Finding | Description | Disposition |
|---|---|---|
| SEC-FE-01 | Protected page restoration | Resolved in tested Safari scope |
| SEC-SES-G01 | History password byte policy | Resolved locally |
| SEC-SES-G02 | History query credentials | Resolved locally |
| SEC-DATA-G02 | History input flashing | Resolved locally |
| SEC-AUTH-G02 | Password rehash coverage | Resolved locally |
| SEC-AUTH-G04 | Body-only credential coverage | Resolved locally |
| SEC-DATA-G01 | Exception argument suppression | Resolved locally |
| SEC-AUTH-G03 | Credential exception disclosure | Resolved locally |
| SEC-FRONT-G01 | API path normalization | Resolved locally |
| SEC-FRONT-G02 | API redirects | Resolved locally |
| SEC-FRONT-G03 | Invalid API response handling | Resolved locally |
| SEC-CI-G01 | Vite-dependent feature tests | Resolved locally |
| SEC-AUTH-G05 | Authentication contract reconciliation | Resolved locally |
| SEC-CI-01 | JavaScript CI gate | Implemented; remote execution pending |
| SEC-AUTH-G01 | Dummy hash timing assurance | Configuration and execution verified; timing limitation |
| COMPAT-G01 | Legacy identity format | Deferred F2 adaptation |
| COMPAT-G02 | Registration circular dependency | Deferred F2 architecture blocker |
| COMPAT-G03 | Shared infrastructure divergence | Deferred F2 adaptation |
| COMPAT-G04 | Legacy authentication test assumptions | Deferred F2 adaptation |

Register reconciliation: 19 findings; 13 resolved locally,
one pending remote CI verification, one residual timing limitation
and four deferred F2 findings.

No confirmed F1.4 implementation gap in this register remains
without a remediation. This does not establish absence of
unknown vulnerabilities.

## 5. Full automated regression

PHP runtime: 8.4.28.
Laravel: 13.46.0.
PHPUnit: 12.5.48.
Node.js: 22.24.0.
Vite: 8.4.2.
PostgreSQL: 16.16.

| PHP suite | Tests |
|---|---:|
| AuthenticationTest | 5 |
| CredentialExceptionSecurityTest | 5 |
| DatabaseIntegrityTest | 7 |
| FactorySeederTest | 5 |
| FoundationTest | 5 |
| FoundationSecurityGateTest | 13 |
| LoginCredentialCoreTest | 10 |
| ModelRelationshipTest | 3 |
| PortalAuthenticationTest | 19 |
| ResourceAuthorizationTest | 12 |
| SessionPageGuardTest | 5 |
| SessionSecurityTest | 16 |
| SlotScheduleTest | 2 |
| SyntheticLoginIdentityTest | 6 |
| TechnicalSecurityTest | 15 |
| Total PHP tests | 128 |

Actual PHPUnit result:

- Tests: 128.
- Assertions: 13948.
- Exit code: 0.
- Duration: 78.495 seconds.
- Memory: 60.50 MB.
- Failures and errors: 0.

JavaScript regression:

- API helper tests: 20.
- Protected page restoration tests: 8.
- Total: 28.
- Passed: 28.
- Failed, cancelled, skipped and todo: 0.
- Duration: 118.409334 milliseconds.

Combined automated tests: 156, all passed.

The previous F1.4.5 baseline was 109 PHP tests, 12565 PHP
assertions and eight JavaScript tests. The final local increase
is 19 PHP tests, 1383 PHP assertions and 20 JavaScript tests.

Targeted test runs overlap and are not added to the full suite.
Test counts are not a measurement of code coverage.

### Test diagnostic handling

Initial exception tests failed because the original assertion
incorrectly rejected known PHPUnit file inclusion metadata.
The corrected assertion retains mandatory ordinary argument
suppression, permits only reviewed runner inclusion paths and
preserves sensitive canary, exception-chain and log assertions.

All five exception tests passed after correction, with 798
assertions in the targeted run. The consolidated authentication
suite subsequently passed 50 tests and 2478 assertions.

The synthetic foundation exception canary and known PHPUnit
inclusion diagnostics are expected test output. They are not
evidence of real credential leakage or failed regression.

## 6. Database integrity

| Checkpoint | Application tables | Migrations | Residual records |
|---|---:|---:|---:|
| Before full regression | 32 | 8 | 0 |
| After PHP regression | 32 | 8 | 0 |
| Final integrity verification | 32 | 8 | 0 |

All checkpoints used the guarded isolated local `sehati_test`
database. Existing schema, migrations and constraints were
preserved. No shared database migration or seeding was performed.

## 7. Route and authorization boundaries

| Inventory | Actual |
|---|---:|
| Application routes | 71 |
| Human JSON endpoints | 19 |
| Human JSON POST endpoints | 9 |
| Technical POST endpoints | 2 |
| API health endpoints | 1 |
| Login routes | 5 |
| Warga history routes | 4 |
| Logout routes | 1 |

Both login POST routes retain CSRF and the shared human-login
throttle. History access retains the Warga role restriction,
authenticated session and current-password proof requirement.

Human session and technical bearer authorization remain separate.
All 21 domain API endpoints remain PendingController placeholders.
The API health endpoint establishes application bootstrap only.

No new clinical or business endpoint was activated.

## 8. Dependency, CI and asset verification

Composer and npm security audits reported no known vulnerability
advisories and completed with exit code 0 at Step 55.
These results are point-in-time advisory checks.

No dependency manifests, lockfiles, migrations or PHPUnit
configuration changes were introduced by this remediation.

The corrected local YAML validation passed. JavaScript tests
run after npm installation and before production build.
Existing disposable PostgreSQL verification precedes migration.
PHPUnit remains a required workflow step.

Five page marker tests passed without the Vite manifest,
with 16 assertions. The original manifest was restored.

Final production asset build:

- Vite 8.4.2.
- Build duration: 132 milliseconds.
- CSS: app-D01Mp2Yu.css.
- JavaScript: app-0_GVuhyT.js.
- Manifest: 331 bytes.
- Build errors: 0.

Generated assets and local credential configuration remain ignored.
Remote GitHub Actions execution is not yet verified.

## 9. Repository and F2 preservation

Step 56.7 verified the exact 18-file remediation inventory:
15 modified tracked files and three new files.
Nine PHP files and two JavaScript files passed syntax checks.
Three historical checkpoint documents were preserved apart
from their explicit historical notices.

Tracked diff before final documentation:
973 insertions and 31 deletions.
This excludes the contents of new untracked files.

The original F2 worktree remains clean at:

`backup/f2-2-2-before-nik-auth`

`1c58078f8f96eb185b3edd337a6b829f168b7a80`

No merge, rebase, cherry-pick or F2 adaptation was performed.

Direct source comparison confirmed eight migration files in
both branches and no differences in their migration files
or database schema contract.

The F2 checkpoint remains a local backup, not an independently
verified off-device backup.

## 10. Residual risks and outstanding gates

### Authentication timing

The dummy hash matches the tested bcrypt cost 12 configuration
and cannot authenticate missing or ineligible identities.
Actual response timing equivalence has not been established.
Database lookup, legacy password costs and execution conditions
can differ. The owner accepted this limitation on 14 December 2026 for synthetic academic demonstration only. Production timing assurance remains unverified.

### Privacy and deployment

The targeted exception tests establish protection only at the
tested credential exception boundaries. They do not certify all
application logs, PHP startup, reverse proxies, infrastructure
monitoring or malicious query-string logging.

Production HTTPS, Secure cookie operation, PostgreSQL password
enforcement, distributed rate limiting and deployment configuration
require their own verification.

### Frontend

The prior local Safari restoration guard acceptance is preserved.
Physical kiosk behavior, other browser engines, final Figma
fidelity and real-browser domain API integration remain open.

Mocked Fetch tests validate helper behavior, not complete browser
integration. The unused helper may be removed by tree-shaking.
The final build alone does not prove active helper consumption.

### F2 adaptation

The preserved F2 implementation still requires:

- Reviewed legacy synthetic identity mapping.
- Separation of login-eligible and patient-only identities.
- Resolution of authenticated registration circular dependency.
- Restricted pre-login registration architecture.
- Guardian account and patient ownership reconciliation.
- Reconciliation of six shared changed infrastructure files.
- Preservation and adaptation of existing regression tests.

P01-P03 are the implemented authentication identity catalog.
A01, C01 and absent-identity mappings remain proposals.
The historical target of 277 F2.2.2 tests is not verified.

## 11. Local acceptance decision

F1.4.6 security and regression implementation:

PASS within the verified isolated local scope.

Full regression: 156 combined automated tests passed.
Database integrity: PASS.
Route inventory and middleware boundaries: PASS.
Production asset build: PASS.
Repository preservation: PASS.

Final documentation and cumulative source review were completed locally. Technical owner acceptance has been recorded.

Next phase: F1.4.7 — final review and repository integration,
including recorded owner acceptance, checkpoint commit, pull request,
remote CI, peer approval and controlled merge.

This record does not authorize deployment, shared database writes,
real patient data, F2 activation or bypassing repository controls.
Formal F0/F1 and clinical acceptance gates remain separate.

## 12. Formal owner acceptance

Date: 14 December 2026.
Owner: Valentino, Backend and Integration Coordinator.

All seven owner acceptance requirements OA-01–OA-07
were explicitly accepted within the verified local scope.
The authoritative decision is recorded in master §50.3.

SEC-AUTH-G01 is dispositioned as an owner-accepted residual
limitation for synthetic academic demonstration. Timing
equivalence remains unverified and is not claimed.

SEC-CI-01 remains pending actual remote CI verification.
The four F2 compatibility findings remain deferred.

This acceptance permits the local security checkpoint commit.
It does not grant production, clinical, deployment or shared
database approval. PR, successful remote CI and peer approval
remain required before merge.
