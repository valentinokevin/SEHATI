# F2.1.4 application route integration — candidate until local acceptance

> **Historical record — superseded for current behavior (15 December 2026, WIB).**
> Original source: preserved backup `1c58078f8f96eb185b3edd337a6b829f168b7a80`, blob `d44d2901aae27ccd96d0329310ac6c5d986959f9`.
> The text below records the earlier architecture, targets and acceptance state; none of its old PASS statements, route counts, or proposed contracts establishes current acceptance. See [F2 Recovery Completion Report](F2_RECOVERY_COMPLETION_REPORT.md), [current API contract](API_CONTRACT.md), and [authentication contract](AUTHENTICATION_CONTRACT.md).

This supplement supersedes identity placeholder descriptions only; all non-identity contracts remain unchanged. No deployment, real identity processing or patient registration.

- POST /api/v1/identity/contexts — KADER, 201.
- POST /api/v1/identity/contexts/{context}/cancel — KADER, 200.
- POST /api/v1/identity/consents — WARGA/KADER, 201.
- POST /api/v1/identity/consents/{consent}/revoke — original authorized consenter/recorder, 200.
- POST /api/v1/identity/verifications — WARGA/KADER, 201 only for SUCCESS.

Strict JSON parser: 16 KiB body, no query fields, duplicate fields or real identity data. Existing candidate request fields and explicit response mapping retained. Consent withdrawal by recorded-subject Kader requires recorded_withdrawal true. All responses private/no-store; 422 defined failure, 503 mock timeout/unavailable, 409 state or session contention, 429 with Retry-After. Registration remains 501.

StartSession binding applies to all web routes including login/logout/reauthentication; technical routes remain stateless. Concurrent logout returning 409 has not logged out. Retrying required; frontend must not display success. Identity IP throttle runs globally before web auth and CSRF, 60 requests/60s across identity paths, including guests; actor verification 10 and reservation 5 per 60s. Uses framework-resolved IP; do not enable trusted proxies without deployment review. DB-backed cache with same PostgreSQL connection required outside testing, fail closed 503 on unsupported backend or counter contention. Tests use array cache except explicit database counter test.

Lazy reconciliation: expired pending attempts on cancelled/revoked contexts are reconciled opportunistically; no guarantee of physical cleanup without further activity. No scheduler or new enum. Actual browser handoff, proxy behavior, pooled connection capacity and deployment validation outstanding.

Application inventory target 73/23/13; existing F1 assertions retained except exact inventory and authorized malformed identity input now 415 instead of placeholder 501. Candidate helper now asserts real route and binding instead of creating substitute routes. All 11 previous candidate tests must rerun.
