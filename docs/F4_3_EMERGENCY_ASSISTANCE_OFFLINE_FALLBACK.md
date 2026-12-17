# F4.3 Emergency assistance and offline fallback

SEHATI_MASTER §§14, 15, 18, 19 and 25, PD-17/27 and BR-EMERGENCY-001–009 govern this phase. RED exposes immediate local instructions and a deliberate request action. Navigation, EWS assessment and reconnection never create a request. Before authorization, the page provides local instructions without a Visit or dispatch record. Assistance does not depend on operating hours, booking, routine consent, measurements, doctor review or EWS persistence. All records are internal academic simulation.

## API and locks

The existing Visit assistance POST accepts either `{"request_id":"<uuid>","reason":"REQUEST_KADER"}` or `{"action":"STATUS","request_id":"<optional uuid>"}`. Omit the UUID member for active discovery. STATUS returns `exact` and `active` separately, with null for absent or duplicate projections. It returns private, no-store data and performs no domain writes. Exact lookup includes resolved requests in the authorized Visit and screening session. A miss describes the state observed during that transaction.

Human session and CSRF checks remain in force. Warga locks the current screening receipt before the kiosk, then validates it against the locked open screening session and ownership. Kader requires kiosk assignment. The workflow locks the kiosk before the Visit and serializes competing creations in that scope. Identical UUID replay returns current state; a different active UUID or a mismatched replay conflicts. A new request can follow resolution. The existing sensor-exhaustion reason stays independent. Request and audit commit together. Kader transitions retain their existing row lock, actor checks and audit transaction, including the F3.3 resolution path after routine withdrawal. Neither transition changes the Visit or EWS assessment.

## Pages and recovery

W18M keeps authoritative results and inline local instructions with a W20 link. W20 keeps the assistance cards and uses authorized projections for findings and status. K03 uses the authorized kiosk inbox and server transitions beside the existing EWS confirmation panel. The Warga layout provides a local instruction and help entry point throughout screening. W16 still links to W20.

The request UUID lives in memory. Offline before submission is unsent. An interrupted submission is uncertain and may already have committed. Reconnection revalidates the context and performs STATUS only. Explicit retry uses the original UUID. A separate active request is labeled separately. Context change and page exit cancel pending browser work and clear patient data. Loaded local instructions stay available. A page that has never loaded requires the server. There is no persistent queue, service worker, offline EWS classification or external dispatch.

## Qualifications

Retain F41-02, unavailable clinical references, special profiles, the unchanged P02 unknown-age identity and the bounded P03 adult measurement variant. Doctor review, telemedicine, referral and Visit closure, clinical validation and F7 synchronization remain deferred.

## Acceptance evidence

| Verification | Evidence |
|---|---|
| Availability | PostgreSQL exercised an authorized pending Visit with routine consent removed and screening disabled, plus independent assistance after an injected EWS persistence failure. Early RED exposed help without creating a request. |
| Authorization and concurrency | PostgreSQL workers contended through separate connections for Warga and Kader creation and for acknowledgment and resolution. The audit failure test rolled back both the assistance record and its audit. |
| STATUS | Focused tests exercised exact, active, missing and resolved lookups, strict validation, CSRF, wrong owner and lost binding. An exact lookup does not infer delivery from a separate active record. |
| Offline and session recovery | WebKit exercised an unsent action, a browser transport cut before delivery and the separate committed-response-loss case. The latter independently checks the committed request and audit before reconnecting and replaying the exact UUID. |
| P03 and P09 | Rendered K03 controls acknowledged and resolved requests. P03 measured RED retained the findings and unavailable temperature. P09 ran the real timeout reconciler under a guarded test clock, then verified API-authorized manual recovery and predecessor provenance. |

Browser fault injection is confined to the isolated harness. The transport cases use test instrumentation to control delivery and response timing. Rendered controls initiate assistance. Simulator ingestion, clock advancement and manual measurement API calls are recorded separately.

## Independent review corrections

- **F43-01.** W20 displays the exact request outcome and any separate active request independently. The separate active request blocks creation without replacing the original UUID. After a confirmed resolution and no active request, a deliberate new action generates a new UUID.
- **F43-02.** A create conflict triggers one read-only STATUS request with the original UUID in the same authorized operation. The UI preserves uncertainty on a miss or interrupted lookup. A context change cancels the operation and discards late responses. No conflict initiates an automatic create retry.
- **F43-03.** Offline refresh retains the confirmed lifecycle and server timestamp. The status marks that refresh is unavailable. A new unsent action is described separately from a confirmed historical outcome, and reconnection uses STATUS.
- **F43-04.** The PostgreSQL test holds the kiosk row and starts separate workers. Before releasing the row, it verifies that the first worker is blocked by the lock holder and the second by the first worker in PostgreSQL's lock queue. It runs both lifecycle orders and checks audit counts before and after the final valid transition. Production lifecycle behavior is unchanged.

The corrected browser register includes the offline refresh of all three confirmed lifecycle states and the conflict that discovers a separate active request. The v1 browser-hosted API evidence remains applicable because this correction changes only presentation, the browser harness and tests.
