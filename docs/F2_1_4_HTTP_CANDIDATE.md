# F2.1.4 B1/B2 — candidate (not active)

> **Historical record — superseded for current behavior (15 December 2026, WIB).**
> Original source: preserved backup `1c58078f8f96eb185b3edd337a6b829f168b7a80`, blob `d8500e75bc5d8e440089e3c056ea75ee7f2d36d2`.
> The text below records the earlier architecture, targets and acceptance state; none of its old PASS statements, route counts, or proposed contracts establishes current acceptance. See [F2 Recovery Completion Report](F2_RECOVERY_COMPLETION_REPORT.md), [current API contract](API_CONTRACT.md), and [authentication contract](AUTHENTICATION_CONTRACT.md).

Five controller operations and serialized StartSession candidate; test registration only. Production routes and provider bindings remain unchanged. 219 accepted tests / 11890 assertions. Eleven new cases: 230 cumulative target.

Session serialization uses a PostgreSQL transaction advisory lock on a separate connection, fail-fast 409 for contention. All web routes must participate before real activation, including login/logout/history rotation. Unknown or expired cookie ID is discarded before StartSession. Runtime tests use genuine web middleware, actual session storage and a separate PostgreSQL backend for contention/deletion. A held lock tests direct contention; an additional separate CLI PHP HTTP kernel worker tests overlap with a real logout request using the same encrypted session cookie. This is not a distributed parallel-browser load test. If lock acquisition fails, no mutation occurs; a logout blocked by contention has NOT logged out, retry is necessary. No dependency/config/schema edits.

Durable composition is explicit (`IdentityServices::make(true)`); service-only tests retain original composition. Transaction rechecks use persisted session row lock. Never expose a candidate controller without binding the serialized middleware to every web route.

Cleanup preserves the approved status/outcome enum: before deadline an unused PENDING attempt is blocked by revoked consent/closed context; after deadline it becomes FAILED/TIMEOUT. Expired unused VERIFIED becomes EXPIRED. No patient/Visit/guardian-linked data or consumed records modified. Reconciliation on withdrawal, cancellation and next authorized reservation scans bounded closed contexts. No periodic cleanup guarantee in absence of activity; no new scheduler authorized.

Controller uses strict raw JSON parser, explicit fields, no-store, mapped failures and counters 60/IP, 10/verification actor, 5/reservation actor per minute. Production shared cache must be database; distributed rate limits and target pooling still need target evidence. Recovery hint is scoped and does not claim context. Guardian receipt/registration remain unavailable.

B3/B4 real route activation, exact 73/23/13 inventory, F1 expectation reconciliation and expanded adversarial tests NOT included. Do not bind the middleware or publish candidate endpoints manually. Actual 230-test regression is required first; test-only routes do not change production route inventory.
