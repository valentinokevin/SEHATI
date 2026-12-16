# SEHATI — State Machine & Enum Register

**Checkpoint:** F1.1.4 | **Status:** Ready for owner review; not implemented.\
**Source baseline:** `39fd87214bd5fc91483d8865463d129edf83dcf8`; master blob `ffa04408f09111546db6fd6e48dc4c78c8a0af6e`.\
**Authority:** master §§10–27.1, 28, 33–34, 37–38, 41 (PD-05–28); accepted F1.1.1–F1.1.3. Proposed refinements in §6 require owner acceptance. Synthetic academic demonstration only; no clinical validation, external dispatch or real integration.

## 1. Implementation contract

- Preserve all existing 18 PHP string-backed enums and values; use string storage and CHECK constraints in Data Dictionary. Do not use PostgreSQL native enums. New closed code sets in §6 are proposed PHP backed enums to introduce in F1.2/F1.3 or responsible feature phase; no new human role.
- Domain service accepts a specific action, not arbitrary target status from request; Form Request validates shape, policy verifies authenticated actor/resource, service locks and rereads state before transition, commits state/related data/audit together when applicable. External calls outside long-held transactions; validate scope and state again before applying result.
- For state-changing actions: unauthenticated API 401; unauthorized 403 (before disclosing state; missing resource 404 as appropriate); invalid input 422; forbidden transition/conflict 409; throttle 429; provider unavailable 503 where contract calls for it. Failed request must not create false successful state. Same-state request is not a general transition; read/no-op observation and approved exact idempotent replay are distinct from a mutation.
- Server returns safe status, localized label and allowed actions computed from current scope/state/time. Frontend never grants permission. Record rejected/accepted significant actions with safe audit metadata when applicable; do not expose secrets or raw clinical data. All times UTC, render WIB. Use injectable test clock; time alone never fabricates completion, acknowledgment, attendance or RME acceptance.
- DB CHECK validates stored values and same-row invariants; transitions, cross-row guards, revision immutability, consent, slot clocks and actor role belong to service/policy. No trigger-based generic state engine or new dependency. Feature endpoints remain 501 until genuinely implemented/tested.

## 2. Existing enum register (verified at baseline)

| PHP enum | Values | Storage / initial state |
|---|---|---|
| Role | WARGA, KADER, DOKTER | users.role; explicit |
| IdentityStatus | PENDING, VERIFIED, FAILED, EXPIRED | identity_verifications.status; PENDING |
| KioskStatus | INACTIVE, ACTIVE, MAINTENANCE | kiosks.status; INACTIVE |
| DeviceStatus | DISCONNECTED, READY, ERROR | devices.status; DISCONNECTED |
| Connectivity | UNKNOWN, ONLINE, OFFLINE | kiosks.connectivity; UNKNOWN |
| Occupancy | FREE, SCREENING, CONSULTATION | derived from kiosk_sessions; FREE if no open row |
| ScreeningStatus | PENDING, IN_PROGRESS, COMPLETED, CANCELLED | visits.status; PENDING |
| MeasurementQuality | RETRY_REQUIRED, VALID, UNAVAILABLE | measurements.quality; RETRY_REQUIRED before final event assessment |
| MeasurementSource | IOT, MANUAL, SIMULATED, EXTERNAL | measurements.source; explicit |
| Completeness | INCOMPLETE, COMPLETE | ews_assessments.completeness; INCOMPLETE |
| EvaluationStatus | NOT_EVALUATED, PARTIAL, EVALUATED | ews_assessments.evaluation_status; NOT_EVALUATED |
| EwsLevel | GREEN, YELLOW, RED | ews_assessments.level nullable; findings.level nonnull |
| SyncStatus | LOCAL_SAVED, PENDING, SENDING, SYNCED, FAILED | client: LOCAL_SAVED initially; server-known rows exclude LOCAL_SAVED and start PENDING |
| ReviewStatus | PENDING, IN_REVIEW, COMPLETED | doctor_reviews.status; PENDING/no-row projection |
| AppointmentStatus | BOOKED, IN_PROGRESS, COMPLETED, CANCELLED, NO_SHOW | appointments.status; BOOKED |
| PrescriptionStatus | DRAFT, ISSUED, CANCELLED | prescriptions.status; DRAFT |
| AssistanceStatus | REQUESTED, ACKNOWLEDGED, RESOLVED | assistance_requests.status; REQUESTED only upon server persistence |
| RmeStatus | NOT_SENT, PENDING, ACCEPTED, FAILED | synchronization_records.rme_status; NOT_SENT |

Role and MeasurementSource are classifications, not lifecycle states. Role is not user-editable; privileged maintenance must preserve all existing assignments/profiles. Source is fixed per accepted event and derived/verified from authenticated path and provenance, not a client privilege flag.

## 3. Transition register (master §27.1)

All transitions not listed are denied. Actor shorthand: W = WARGA with self/verified guardian scope; K = KADER with active assignment and relevant session/resource scope; D = DOKTER explicitly assigned, or authorized appointment actor where appropriate; S = authorized service; T = authenticated, authorized, scoped Device principal. Any service action retains originating actor and authority. A new version/event is not an update to terminal history.

### 3.1 IdentityStatus — F2, PD-03/05/10

| From → To | Actor | Guard / write |
|---|---|---|
| create → PENDING | W/K via S | Same authorized kiosk session, purpose-specific accepted nonrevoked consent; synthetic fixture; created_at and expires_at from same second-precision clock, 15 minutes apart |
| PENDING → VERIFIED | S | Successful mock verification or approved guardian path before deadline; set verified_at, result code, matched profile if known; do not claim government verification |
| PENDING → FAILED | S | OCR/provider mismatch/not found/failure/timeout, including pending deadline elapsed; safe outcome code |
| VERIFIED → EXPIRED | S | Deadline reached; deny use immediately even if stored status not yet updated |
| FAILED/EXPIRED → PENDING | W/K via S | **New UUID** and valid consent/context; old row retained |

Consumption is not an additional enum: lock transaction, require VERIFIED + current time < expires_at + consumed_at null, same context, unique synthetic identity. Set consumed_at and link profile atomically. Reuse fails unless a contract explicitly returns the same already completed idempotent operation. Consumed verification is not authentication. Pending timeout is a FAILED outcome, not a new PENDING→EXPIRED edge. UI: Menunggu, Terverifikasi, Gagal, Kedaluwarsa.

### 3.2 KioskStatus — F3, PD-07/11/22

| From → To | Actor | Guard / write |
|---|---|---|
| INACTIVE → ACTIVE | K | Assigned active kader, lock kiosk; verify readiness/allowed operational context; activation is not evidence all sensors ready |
| ACTIVE → INACTIVE | K | No open usage session, or safe closure/handover recorded first; no lost unsaved data |
| INACTIVE → MAINTENANCE | K | No active usage; reason/audit |
| MAINTENANCE → INACTIVE | K | Maintenance concluded; reason/audit; activation requires normal separate action |

No ACTIVE→MAINTENANCE shortcut. UI: Nonaktif, Aktif, Pemeliharaan.

### 3.3 DeviceStatus — F3

| From → To | Actor | Guard / write |
|---|---|---|
| DISCONNECTED → READY | T/S, K confirms | Scoped simulated device readiness verified |
| READY → DISCONNECTED | T/S, K confirms | Connection/readiness observation; retain provenance |
| READY or DISCONNECTED → ERROR | T/S, K confirms | Device error recorded; safe status_reason |
| ERROR → READY or DISCONNECTED | T/S, K confirms | Recovery checked; not a fake successful measurement |

Authorization (`is_authorized`) is separate from readiness; revoke token/deny access when deauthorized. UI: Terputus, Siap, Gangguan.

### 3.4 Connectivity — F3/F7

UNKNOWN, ONLINE and OFFLINE may change to either other value on actual observation by scoped service/client status reporting. Update connectivity_observed_at; ignore stale observations rather than overwrite more recent observation. Same-state fresh observation may refresh timestamp. No automatic device READY or server ACK; local offline instructions do not imply network success. UI: Belum diketahui, Terhubung, Offline.

### 3.5 Occupancy — F3/F5, PD-07/11

| From → To | Actor | Guard / write |
|---|---|---|
| FREE → SCREENING | S on authorized W/K action | Lock kiosk; active kiosk, explicit screening calendar and 08:00≤WIB<12:00; reserve open session with kind SCREENING, optionally patient/visit not yet known |
| FREE → CONSULTATION | S on authorized booking/session action | Lock actual appointment kiosk; valid BOOKED appointment, eligible time/doctor/patient; reserve CONSULTATION with visit, patient, appointment links; join atomically |
| SCREENING → FREE | S/K scoped | Data saved or safe handover documented; close_reason, actor, closed_at; keep history |
| CONSULTATION → FREE | S/K/D scoped | End or authorized operational handover, retain record; do not fabricate clinical completion |

No direct SCREENING→CONSULTATION; no direct CONSULTATION→SCREENING. Partial unique open-session by kiosk, lock resource before creating/closing. Operational handover does not automatically close a visit/appointment as completed. 20 min target + 5 min buffer, not forced termination at noon. Auth logout/idle expiry clears citizen auth context but does not delete unresolved usage record; require safe closure/handover. Bind kiosk/session ID to server-side authenticated context (never trust arbitrary IDs submitted by browser); kader may remain logged in on separate browser profile. UI: Kosong, Screening, Konsultasi.

### 3.6 ScreeningStatus — F2/F3

| From → To | Actor | Guard / write |
|---|---|---|
| create → PENDING | W/K via S | Verified identity/guardian scope, authorized session; accepted routine consent, create/link consent and visit atomically |
| PENDING → IN_PROGRESS | W/K via S | Valid routine consent, profile/plan, current scope, allowed active session; started_at |
| IN_PROGRESS → COMPLETED | W/K via S | Routine workflow complete, outcomes including incomplete/unavailable assessment truthfully recorded, saved/handed over per guard; completed_at; not doctor completion |
| PENDING or IN_PROGRESS → CANCELLED | W/K via S | Explicit permitted action, reason and cancelled_at; retain recorded data; release or handover session safely |

No reopen of terminal record. New visit only as a new legitimate screening. Assistance independent of routine consent, visit, measurement completeness or schedule; no routine permanent symptoms before consent. UI: Menunggu, Berlangsung, Selesai, Dibatalkan.

### 3.7 MeasurementQuality and MeasurementSource — F3, PD-09/26

Per-attempt evaluation: RETRY_REQUIRED → VALID / RETRY_REQUIRED / UNAVAILABLE denotes evaluation of candidate event, not an unrestricted UPDATE on persisted event. Persist a decided immutable event with new UUID, visit/parameter/source/unit/original time and failure reason if applicable. VALID has numeric value; UNAVAILABLE has null; failed value never counts as accepted measurement. Repeat uses new UUID and same visit/parameter prior_event_id. Two retries after first attempt, 30 seconds each; exhausted path UNAVAILABLE + kader assistance. Abnormal but valid values remain valid. Scope/manual actor K; T/S verifies device capability; EXTERNAL only approved input, not additional sensor claim. Source is fixed, not a state. UI: Perlu ulang, Memadai, Tidak dapat dinilai; source labels: IoT, Manual, Simulasi, Eksternal.

### 3.8 Completeness, EvaluationStatus and EwsLevel — F4, PD-12–16/26

| Logical transition | Actor | Guard / write |
|---|---|---|
| INCOMPLETE ↔ COMPLETE | EWS S | Required profile/plan changes or valid measurements change; recompute, new assessment revision |
| NOT_EVALUATED → PARTIAL or EVALUATED | EWS S | Evaluate only available/applicable valid inputs and rule version; new immutable assessment |
| PARTIAL → EVALUATED | EWS S | Remaining evaluation resolved; new revision; never overwrite earlier assessment |
| level null → RED/YELLOW/GREEN | EWS S | New assessment with justified result; any later level change belongs to new revision, not direct status mutation |

No fourth color. Null when no valid result. GREEN only COMPLETE + EVALUATED + applicable valid reference/context, no red/yellow or unresolved staff concern. Valid RED/YELLOW may be partial; RED priority and assistance not delayed. PD-13: immutable rule version 1.0-demo and snapshot; no changed thresholds. PD-14: missing pediatric reference not evaluable; no invented data. §18.2 requires matched per rule and exceptions: use `input_snapshot.rule_evaluations` for all 35 registered rule IDs (when an evaluation runs), tri-state matched true/false/null, applicability and not_evaluable context; non-color rules retained there, not forced into findings.level. `ews_findings` remains only matched colored findings. Missing/not-evaluated rules must not be recorded as false normal. All findings and snapshot committed together. EWS is simulated decision support, not diagnosis. UI: Belum lengkap/Lengkap; Belum dinilai/Sebagian/Sudah dinilai; Belum dapat dinilai (null), Merah, Kuning, Hijau.

### 3.9 SyncStatus — F7, PD-17/27

| From → To | Actor | Guard / write |
|---|---|---|
| create → LOCAL_SAVED | client | Browser queue durable write actually succeeded (F7 only), stable event UUID and original time; no server row asserted |
| LOCAL_SAVED → PENDING | client | Valid queue item ready for send |
| PENDING → SENDING | sync S/client | Authorized attempt; bounded retry, record attempt count/time where server knows it |
| SENDING → SYNCED | S/client | Server commits validated domain event and returns ACK; client updates only after ACK, cleanup according to PD-18 |
| SENDING → FAILED | S/client | Failure observed, safe error code; no fabricated acceptance |
| FAILED → PENDING | S/client | Same event identity/payload, retry allowed |

Server records exclude LOCAL_SAVED; PENDING server row is only evidence receipt/processing known, not acceptance. Server may atomically record PENDING→SENDING→SYNCED within successful transaction (not every intermediate must be visible externally). Exact duplicate committed event returns same ACK; differing canonical hash/context yields 409; lost ACK retries same event. Failed client transmission need not have a server record. Since dictionary does not store a raw replay payload, do not promise server replay of a failed event whose domain payload was never committed; client retains event until ACK and resends it. F7 specifies canonical hash/event namespaces, replay/ACK and processing failure persistence. No fake offline EWS. UI: Tersimpan lokal, Menunggu, Mengirim, Diterima server, Gagal.

### 3.10 ReviewStatus — F6, PD-22

| From → To | Actor | Guard / write |
|---|---|---|
| create → PENDING | S/D | Explicit assigned doctor and eligible visit; absent row projects PENDING, no invented author |
| PENDING → IN_REVIEW | D | Current assignment, lock visit, set started_at |
| IN_REVIEW → COMPLETED | D | Required manual instructions, set completed_at, preserve assessment unchanged |
| COMPLETED → new PENDING revision | D | Authorized correction; new UUID and sequential revision, prior_review_id and reason; old completed row retained |

Allocate revision under visit lock; one working revision at a time. Historical author distinct from current assignment. No automatic clinical advice. UI: Menunggu, Ditinjau, Selesai.

### 3.11 AppointmentStatus — F5, PD-06/07/08/11/22

| From → To | Actor | Guard / write |
|---|---|---|
| create → BOOKED | W/K via S | Scoped visit and patient, verified calendar/doctor slot, fixed 30-minute grid, not in past, same doctor assignment or atomically assign if empty; lock and three partial unique keys |
| BOOKED → IN_PROGRESS | D/S with eligible W/K participation | Within approved session join window (F5 contract), appointment and doctor scoped, actual kiosk free, no competing active session; joined_at and occupancy reserve atomically |
| IN_PROGRESS → COMPLETED | D/S | Explicit session end, record completion/notes as applicable, release occupancy atomically; not automatic review completion |
| BOOKED → CANCELLED | W/K/D scoped | W cancellation at least 30 min before start; authorized staff reason/audit; cancelled_at and actor; release reservation |
| BOOKED → NO_SHOW | K/D scoped | At or after start+10 min, nonattendance verified, not joined; actor/reason audit; release reservation |

No reactivation of terminal appointment. New booking creates new UUID. No silent reassignment when different doctor already assigned. Calendar absence/closure means unavailable; calendar updates must not silently invalidate booked appointments. Lock order proposal kiosk → doctor slot → visit → patient, stable within groups; review all join/cancel/calendar flows and deadlock retry in F5. Actual running consultation may overrun; next join must still recheck kiosk AND doctor/patient active session/state (slot-grid constraints alone do not prevent overrun). No fake join/end. UI: Dipesan, Berlangsung, Selesai, Dibatalkan, Tidak hadir.

### 3.12 PrescriptionStatus — F6

| From → To | Actor | Guard / write |
|---|---|---|
| create → DRAFT | D | Assigned doctor, applicable review reference, manually entered content only |
| DRAFT → ISSUED | D | Completed same-visit/same-doctor review, current scope, at least one valid manual item, explicit doctor confirmation, issued_at |
| DRAFT or ISSUED → CANCELLED | D | Explicit authorized cancellation, time/reason/audit, preserve content and prior issued_at if any |
| prior version → new DRAFT | D | Correction under visit/lineage lock; new UUID, sequential version and reason, prior version unchanged until explicit cancellation/replacement |

Items editable only while parent DRAFT. A replacement issue must atomically cancel the prior issued version with explicit authorized confirmation/reason and issue new version; do not have two current issued versions of one lineage. Abandoned draft can be cancelled; next revision follows latest lineage row, not a second successor of same prior ID. Do not imply every review needs a prescription. No AI/EWS prescribing. UI: Draf, Diterbitkan, Dibatalkan. Label Simulasi Resep Digital Dokter — Tidak untuk Penebusan.

### 3.13 AssistanceStatus — F4/F7, PD-27

| From → To | Actor | Guard / write |
|---|---|---|
| create → REQUESTED | W/K/scoped S | Kiosk context mandatory; visit/session optional; minimal reason, stable event UUID/hash; server receipt confirmed |
| REQUESTED → ACKNOWLEDGED | K/D scoped | Authorized responder actually acknowledges, timestamp and actor |
| ACKNOWLEDGED → RESOLVED | K/D scoped | Tindak lanjut actually recorded, timestamp/actor and note |

Do not require routine consent, complete sensors, booking or internet to display local help. Offline local instruction is not a saved or acknowledged server request. Pre-visit help route needs F4 contract review; no fictitious patient/visit and no real dispatch. UI: Diminta, Diterima, Ditangani.

### 3.14 RmeStatus — F7, PD-20

| From → To | Actor | Guard / write |
|---|---|---|
| create → NOT_SENT | S | No mock transfer yet |
| NOT_SENT → PENDING | S/mock adapter | Domain sync SYNCED; legitimate mock transfer attempt |
| PENDING → ACCEPTED | S/mock adapter | Actual mock success response, mock reference and accepted timestamp |
| PENDING → FAILED | S/mock adapter | Actual mock failure; safe error code |
| FAILED → PENDING | S/mock adapter | Authorized retry of same logical transfer, preserve audit |

Mock result distinct from server sync ACK; never infer RME acceptance from local save or SYNCED. Keep mock reference clearly labelled. UI: Belum dikirim, Menunggu, Diterima mock RME, Gagal.

## 4. Non-enum lifecycle guards

| Resource | Lifecycle rule | Enforcement |
|---|---|---|
| consents | Explicit accepted/declined decision; withdrawal only on accepted, not overwritten; new decision creates new row | Purpose-specific scope; consent giver separate from recorder; revoke stops new routine processing, retains history; verify at use under lock |
| patient_guardians | Create only after authorized K verification and actual W guardian consent; active iff revoked_at null; revoke with reason; later re-verification new row | Initial guardian grant does not require an already-active grant: independently verify relationship and consent in transaction, then grant; later consent/use requires active verified relationship |
| patient_health_profiles / visit_symptoms | New version/revision on correction | Lock parent; no fabricated missing data; visit links chosen version, historical snapshot retained |
| kader_assignments / doctor_profiles / devices | Active/authorized flags controlled by authorized maintenance, not end-user role changes | Deny new actions if inactive; no forced deletion; preserve history; revoke device tokens where needed |
| kiosk_service_days / doctor_availability_slots | Explicit availability; default closed/unavailable | Calendar change and booking use consistent locks; no silent cancellation of bookings |
| consultation_records | Notes revisions, appointment owns lifecycle | Same assigned appointment doctor; new revision under appointment lock, no duplicate video state |
| audit_logs | Append-only via application | Safe allowlisted metadata; authorized retention purge only |

## 5. Authorization boundary and response contract

- Human session: W self or verified guardian; K active assigned kiosk + relevant active session, with explicitly scoped operational actions (e.g., pre-session activation or pre-visit help); D explicit visit assignment, actual booking doctor as applicable. Deny by default. Guard checks must not be bypassed by guessed UUID, role in request, arbitrary kiosk ID, or stale user/session context. Reauth history, separate citizen/kader browser profiles and 15-minute idle expiry per PD-21. Authentication lifecycle is not occupancy lifecycle.
- Technical: real persisted Sanctum token, Device principal (bigint morph), finite expiry and ability, authorized device and correct kiosk/visit/event scope. Reject human token, unauthorized device, wrong ability, revoked/expired token; do not store tokens in browser. F1.3 designs/proves this; existing API stubs stay nonfunctional until feature implementation.
- Error handling in §1; expected conflict should map specific known integrity violations to 409/422 per endpoint, not blindly turn arbitrary database errors into conflicts. Roll back related records on failure. Audit is minimal; status response is not proof of external action.

## 6. Proposed closed code sets (SD-01–SD-09)

These are supporting codes already represented in the accepted dictionary, not replacements for PD-12. Names are proposed PHP enums; introduce only as needed. All uppercase values exact; no new database column/table. Outcome code is nullable before result, validated at service level; no requirement to add CHECK now.

| ID | Proposed enum | Values | Storage / meaning |
|---|---|---|---|
| SD-01 | VerificationMethod | MOCK_OCR, GUARDIAN | identity_verifications.method; synthetic provider vs verified guardian path |
| SD-02 | VerificationOutcome | SUCCESS, NOT_FOUND, MISMATCH, OCR_FAILED, TIMEOUT, UNAVAILABLE | identity_verifications.outcome_code; SUCCESS only after verified result; never government claim |
| SD-03 | ConsentPurpose | IDENTITY, SCREENING, GUARDIAN | consents.purpose; no reuse across purposes without valid separate decision |
| SD-04 | ConsenterCapacity | SELF, GUARDIAN, RECORDED_SUBJECT | consents.consenter_capacity; actual account mandatory for SELF/GUARDIAN; RECORDED_SUBJECT only explicit agreement of authorized subject recorded by scoped K, not a guardian shortcut |
| SD-05 | KioskSessionKind | SCREENING, CONSULTATION | kiosk_sessions.kind; FREE is derived only |
| SD-06 | KioskSessionCloseReason | COMPLETED, CANCELLED, HANDOVER | kiosk_sessions.close_reason; handover note mandatory, no automatic data deletion |
| SD-07 | DeviceType | BLOOD_PRESSURE, PULSE_OXIMETER, THERMOMETER, SCALE, HEIGHT, GATEWAY | devices.device_type; height optional; gateway technical sender not evidence sensor exists |
| SD-08 | ReferralStatus | RECORDED, RESOLVED, CANCELLED | referrals.status; proposed separate lifecycle below |
| SD-09 | AuditActorType | HUMAN, DEVICE, SYSTEM | audit_logs.actor_type; mutually exclusive actor fields; no new login role |

Referral (F6; proposal): create RECORDED by assigned D, manual reason and simulated facility; RECORDED→RESOLVED with actual simulated follow-up recorded, resolved_at and note; RECORDED→CANCELLED explicit reason/actor in audit; terminal rows retained. No sent/accepted facility status, no automatic dispatch, no fake medical outcome. Proposed CHECK refinement: `(status = 'RESOLVED' AND resolved_at IS NOT NULL AND resolution_note IS NOT NULL) OR (status <> 'RESOLVED' AND resolved_at IS NULL AND resolution_note IS NULL)` replaces existing planned ck_referrals_02 without changing count. UI: Tercatat, Tindak lanjut tercatat, Dibatalkan.

Open code sets (not guessed): symptom and parameter/unit registry (F2/F3/F4), rule ID/version schema (F4), slot identifier format binding kiosk+doctor slot (F5), event/target/action allowlists and canonical hash/version (F3/F7/F9). Approved master codes are not changed. Review API contracts before feature implementation.

## 7. Acceptance test plan (not executed)

Each row is a test group, not one test assertion. For every listed edge: valid authorized transition succeeds with correct state/timestamps; non-edge 409; invalid role/resource 403; unauthenticated API 401; malformed input 422; failed operation rolls back; same-state mutation only if explicit contract/idempotency. Verify row-level CHECK rejects invalid stored combinations independently of service; test on isolated PostgreSQL. Feature tests at responsible phase.

| ID | Test group / required evidence | Phase |
|---|---|---|
| SM-01 | Enum values match existing PHP + DB CHECK; initial values, nullable EWS, derived occupancy, client-only LOCAL_SAVED | F1.2 |
| SM-02 | All 32 tables, PK/FK/unique/check/index integrity, up/down/reapply, existing rows and regression | F1.2 |
| SM-03 | Session auth roles, fixation/logout, idle/reauth/history, citizen cleanup, guardian/doctor/kader IDOR, CSRF | F1.3 |
| SM-04 | Device type/ability/expiry/revocation/scope; human token denied; no feature success on 501 | F1.3 |
| SM-05 | Verification success/failure/expiry at boundary/one-time consumption, separate child ID, consent and guardian revoke | F2 |
| SM-06 | Kiosk activation, device status, connectivity independent, one open session, safe handover/no forced noon deletion | F3/F5 |
| SM-07 | Consent-gated visit start, completion/cancel and history; no routine data before consent | F2/F3 |
| SM-08 | Valid/invalid sensor quality, retry new event, two retry limit/timeout, manual actor, exact duplicate/conflict, valid abnormal retained | F3 |
| SM-09 | All 35 rule IDs, boundary/OR/AND/profile cases, matched snapshot and findings, null/partial/red priority, P01/P02/P03; no green from missing | F4 |
| SM-10 | Pre-visit assistance, local offline instruction, scoped acknowledgement/resolution, no fabricated ACK or dispatch | F4/F7 |
| SM-11 | Booking calendar/grid, composite consistency, two concurrent PostgreSQL connections, doctor/kiosk/patient conflict, slot cancellation/no-show clock, join overrun guard | F5 |
| SM-12 | Consultation simulation join/end/revisions; asynchronous review independent; assignment denial and immutable review correction | F5/F6 |
| SM-13 | Explicit issue after review, items only draft, cancellation and lineage replacement; wrong actor denied; referral tracking mock | F6 |
| SM-14 | Client queue actual persistence, stable UUID/hash, lost ACK/retry, cleanup only after ACK, independent RME success/failure/retry | F7 |
| SM-15 | Audit actor exclusivity, safe metadata, historical access/retention and no secrets | F1/F7/F9 |
| SM-16 | P01–P09 integrated regression with real evidence, no false clinical or external success | F8/F9 |

No test above is marked PASS simply because the design is approved. Gate F1 is separate from design acceptance.

## F3.1 local implementation boundary

The synthetic Warga self path narrows the general §3 transitions above. See [the F3.1 record](F3_1_KIOSK_VISIT_CONSENT.md) and [HTTP contracts](API_CONTRACT.md). Kader can activate or close a free kiosk and supervise recovery. Only a confirmed or freshly enrolled self can transfer from linked identity usage to separate SCREENING usage. Source closure, destination opening and provenance are atomic. An explicit decline closes without a Visit. Abandonment records no decision. Acceptance produces PENDING, even without an eligible health snapshot.

Only an applicable server plan and exact immutable profile permit IN_PROGRESS. An unresolved plan leaves PENDING. Cancellation, withdrawal or safe operational handover can cancel either live state while preserving recorded data. Withdrawing IDENTITY blocks dependent processing and leaves SCREENING unchanged. Separate withdrawal or operational resolution remains possible. No timer, logout or password rotation releases occupancy. No terminal reopen, maintenance operation, consultation command or evidence-free completion is available. Existing F2 unlinked reservations retain their own recovery operations. Future assistance must be independent.
