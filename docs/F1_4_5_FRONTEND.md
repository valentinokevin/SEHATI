# F1.4.5 — Frontend Authentication Integration

> Historical checkpoint notice: this document preserves the
> implementation scope, test results and outstanding items recorded
> at its original checkpoint. For the current local authentication
> candidate, subsequent security remediation and remaining acceptance
> gates, see `AUTHENTICATION_CONTRACT.md` and `API_CONTRACT.md`.

## 1. Acceptance Metadata

- Acceptance date: 2026-12-14
- Branch: fix/warga-nik-auth
- Baseline commit: d6ca0b79556ae0d45895d08d8f234701c3a1b61c
- Environment: isolated local development
- Browser: Safari (WebKit)
- Application URL: http://127.0.0.1:8001
- Data classification: synthetic academic demonstration
- Acceptance scope: functional frontend authentication

## 2. Authentication Contract

- Warga authenticates using a 16-digit synthetic NIK and password.
- Kader and Dokter authenticate using email and password.
- All human accounts use the same Laravel web guard.
- Login requests use HTTP POST with CSRF protection.
- Credentials must not appear in URLs or query strings.
- Authentication failures use generic error messages.
- Authentication redirects are role-aware.
- Logout redirects are portal-aware.
- Warga history access requires password reauthentication.
- Idle session timeout is 15 minutes.
- History reauthentication proof expires after 5 minutes.
- Login rate limiting is shared across portals:
  5 requests per minute.

## 3. Frontend Integration

The shared authentication interface supports:

- Dedicated Warga NIK login.
- Shared email-based staff login.
- Dokter login entry point.
- Portal-specific guest navigation.
- Password masking.
- Credential validation and error presentation.
- Responsive layout for mobile, tablet, kiosk and desktop.
- Academic demonstration disclaimer.

Final role-specific Figma designs remain within the
respective frontend owners' implementation scope.

## 4. Local Browser Environment

The browser environment uses a dedicated local PostgreSQL
database, separate from the automated test database.

Development database:

- Database: sehati_dev
- Host: 127.0.0.1
- Database role: sehati_dev_app
- PostgreSQL version: 16.16
- Application tables: 32
- Applied migrations: 8
- Synthetic users: 3
- Patient profiles: 1

Automated testing database:

- Database: sehati_test
- Application tables: 32
- Applied migrations: 8
- Residual application records: 0

No shared Neon database migration or seeding was performed
as part of this local acceptance workflow.

## 5. Browser Functional Acceptance

| Step | Acceptance area | Result |
|---|---|---|
| 48.1 | Warga authentication | 6/6 PASS |
| 48.2 | Kader authentication | 5/5 PASS |
| 48.3 | Dokter authentication | 5/5 PASS |
| 48.4 | Negative authentication | 8/8 PASS |
| 48.5 | History reauthentication | 5/5 PASS |
| 48.6 | Session timeout and rate limiting | 8/8 PASS |
| 48.7 | Responsive layout | 8/8 PASS |
| 48.8 | Browser security inspection | PASS after remediation |
| 48.9 | Post-test database verification | PASS |

Functional and responsive criteria in Steps 48.1–48.7:

- Passed: 45/45
- Failed: 0

Browser results are based on developer-executed manual
testing and reported acceptance outcomes.

## 6. Responsive Acceptance

| Viewport | Warga | Kader | Dokter |
|---|---|---|---|
| 390 x 844 | PASS | PASS | PASS |
| 768 x 1024 | PASS | PASS | PASS |
| 1366 x 768 | PASS | PASS | PASS |
| 1920 x 1080 | PASS | PASS | PASS |

- Portal and viewport combinations: 12/12 PASS.
- Browser engine: WebKit.
- Reported horizontal overflow: none.
- Reported clipped authentication controls: none.
- Reported usability blockers: none.

Viewport simulation is not equivalent to physical kiosk
hardware validation or cross-browser certification.

## 7. Browser Security Inspection

Verified within the tested browser scenarios:

- No reported unexpected JavaScript runtime errors.
- CSS and JavaScript assets loaded successfully.
- Authentication requests use POST.
- NIK and password are absent from authentication URLs.
- Session cookie uses HttpOnly.
- Session cookie uses SameSite=Lax.
- Session cookie uses the expected local host and path.
- Local Storage and Session Storage were empty
  during the inspected Warga session.
- Protected history responses use Cache-Control no-store.
- Access after logout is rejected by the server.

The Secure cookie flag is disabled only for the local HTTP
browser environment. HTTPS deployment requires Secure
session cookies.

## 8. Security Finding SEC-FE-01

### Finding

Protected page restoration after logout.

During initial Safari testing, pressing Back after logout
restored the previously displayed Warga history page.
A subsequent manual refresh redirected the browser to login.

### Assessment

The observed behavior was consistent with browser page
restoration or Back-Forward Cache behavior.

Server-side access protection continued to reject access
after a new request.

No actual clinical data disclosure was observed because
the tested history page used a placeholder and synthetic
academic demonstration data.

### Remediation

A shared Protected Page Restoration Guard was implemented.

The guard:

- Marks authenticated pages in the shared Blade layout.
- Conceals authenticated content on pagehide.
- Detects restored pages using pageshow.
- Requests server-side revalidation through reload.
- Prevents duplicate restoration reloads.
- Leaves guest pages unaffected.

Existing authentication, authorization and HTTP cache
protection remain authoritative.

### Affected Files

- resources/css/app.css
- resources/js/app.js
- resources/views/layouts/app.blade.php
- resources/js/shared/session-page-guard.js
- tests/js/session-page-guard.test.js
- tests/Feature/SessionPageGuardTest.php

No database schema, migration, API contract or dependency
changes were required.

Static layout inheritance audit covered 44 Blade views.

### Retest Results

| Retest area | Result |
|---|---|
| History protection after logout | 4/4 PASS |
| Normal authenticated navigation | 3/3 PASS |
| Cross-role restoration protection | 3/3 PASS |
| Guest pages and console integrity | 2/2 PASS |

Total Safari remediation criteria: 12/12 PASS.

No restored protected content was reported after logout.
No manual refresh was required.
No permanent blank screen or reload loop was reported.

Finding status: RESOLVED within the tested local Safari scope.

The guard is a defense-in-depth mechanism, dependent on
JavaScript and browser lifecycle behavior. It does not
replace server-side authorization.

## 9. Automated Regression Testing

| Test category | Result |
|---|---|
| Previous Laravel baseline | 104 tests |
| Previous assertion baseline | 12549 assertions |
| New Laravel marker tests | 5 tests, 16 assertions |
| Full Laravel regression suite | 109 tests |
| Full Laravel assertions | 12565 assertions |
| JavaScript regression suite | 8 tests |
| Combined automated test cases | 117 |
| Failures | 0 |
| Errors | 0 |

Runtime:

- PHP: 8.4.28
- PHPUnit: 12.5.48
- Node.js: 22.24.0
- Vite: 8.4.2

Full Laravel test execution:

- Duration: 66.640 seconds
- Memory: 60.50 MB

JavaScript tests use the built-in Node.js test runner.
No additional testing dependency was installed.

The JavaScript suite simulates lifecycle events.
Actual Safari behavior was separately tested manually.

## 10. Production Asset Build

| Asset | Before | After |
|---|---:|---:|
| CSS bytes | 230802 | 230886 |
| JavaScript bytes | 79207 | 79530 |
| Combined bytes | 310009 | 310416 |

Final assets:

- CSS: app-D01Mp2Yu.css
- JavaScript: app-0_GVuhyT.js
- Build duration: 152 ms
- Build errors: 0

The Vite manifest and compiled restoration guard markers
were successfully verified.

Generated build assets remain excluded from Git.

## 11. Post-test Database Reconciliation

| Metric | sehati_dev | sehati_test |
|---|---:|---:|
| Application tables | 32 | 32 |
| Applied migrations | 8 | 8 |
| Users | 3 | 0 |
| Patient profiles | 1 | 0 |
| Sessions | 1 | 0 |
| Cache records | 4 | 0 |
| Cache locks | 0 | 0 |
| Total application records | 9 | 0 |
| Unexpected domain records | 0 | 0 |

Synthetic Warga identity linkage was preserved.

Runtime infrastructure records are expected consequences
of browser testing and are not clinical records.

## 12. Evidence Handling

Browser screenshots were reviewed alongside manually
reported acceptance results.

Screenshots containing cookie values, CSRF tokens,
credentials or other sensitive information must not be
committed to the repository.

The complete screenshot matrix was not independently
verified. Remaining acceptance results rely on the
developer's manual testing report.

## 13. Outstanding Scope

The following are not certified by this acceptance:

- Final Figma visual fidelity.
- Physical kiosk hardware compatibility.
- Cross-browser compatibility beyond tested Safari.
- Production HTTPS deployment.
- PostgreSQL password enforcement.
- Complete application-wide security assessment.
- JavaScript test integration into repository CI.
- Compatibility with unpublished F2 implementation work.
- Shared repository integration and peer approval.

These items remain subject to subsequent project gates
or their respective implementation phases.

## 14. Local Acceptance Decision

F1.4.5 functional frontend authentication integration:
PASS within the tested local scope.

SEC-FE-01:
RESOLVED within the tested local Safari scope.

Step 48.10 is complete only after documentation review,
successful local commit and repository integrity checks.

Next phase:
F1.4.6 — Security and Regression Testing.

This acceptance does not authorize deployment,
shared database modification, push or merge.
