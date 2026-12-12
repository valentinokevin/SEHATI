# F1.3.2 — Authorization & Resource Policies

Status: authored; runtime acceptance pending. Baseline: F1.3.1 Revision 1 (39 tests / 8,608 assertions). Source: SEHATI_MASTER.md §10–12, §24, §33.1, §34, PD-05/21/22/25; approved F1.1 data dictionary and actual F1.2 migrations. No schema, model, factory, session middleware, technical endpoint, dependency or frontend change.

## Policy and query contract

- `ResourceScope::patients($user)` returns only WARGA self and verified guardian grants. Grant must match accepted, unrevoked GUARDIAN consent, giver, recorder (KADER), subject and consent session. Verification cannot be in the future; consent must precede verification. Historical consent session need not still be open. Grant revocation and consent revocation deny on the next lookup. Creating/verifying grants, verifying child eligibility and recording assignment at verification time are F2 service duties; this implementation does not establish a new legal age cutoff or infer parentage from demographic data.
- `visits($user)` returns WARGA visits scoped through patients; DOKTER only explicit `doctor_user_id` plus active doctor profile; KADER only active assignment + ACTIVE kiosk + open SCREENING session with matching visit, kiosk and patient. Any current assigned KADER can assist that session; opener need not be the same KADER. Consultation support is not clinical participation. No global access.
- `history($user)` excludes KADER. WARGA web routes still require F1.3.1 password proof; consumers must apply that requirement before using the query. DOKTER history restricted to assigned visits, not all visits of an assigned patient. `PatientProfilePolicy::viewForVisit` requires a matching authorized visit. No direct doctor/kader patient-wide view.
- `kiosks($user)` uses active assignment for operational duties including activation and pre-visit assistance. `activePatientAtKiosk` handles existing patient context before visit creation; no active session is inferred from a mere assignment.
- `appointments($user)` scopes WARGA to patient/visit; DOKTER must match both appointment and current visit assignment. KADER may help book through scoped visit, but not join clinical session. Business validity, schedule and availability are separate F5 checks.
- `VisitPolicy` view, history, readReview, symptoms, assistance, manualMeasurement, book, review, prescribe, refer. Unspecified abilities denied. `VisitLinkedPolicy` checks persisted parent, not unsaved attributes. WARGA sees completed review, issued Rx and non-cancelled referrals; KADER cannot see clinical drafts or review content by default. Record-level visibility does not define safe serialization; use explicit resources. No implicit update/delete permission. No audit-wide access.

## HTTP guards

Fourteen existing JSON routes receive `AuthorizeResource`. No route removed or added. Authorized placeholder = 501 (no mutation), unauthenticated = 401 for JSON, missing/forbidden well-formed ID = 403 uniformly, malformed path UUID/bigint = 404, invalid required body references = 422. Existing role middleware remains. `POST /visits` validates patient_id/kiosk_id and checks scope; `POST /appointments` validates visit_id/slot_id and checks visit scope. `POST .../prescriptions` checks review_id is same visit and author, without implying issuance eligibility. Neither slot existence nor consent/state transitions are implemented at this point. Input actor/role fields never confer authority.

| Existing route (prefix /api/v1) | Ability |
|---|---|
| POST visits | scoped patient/kiosk |
| POST visits/{visit}/symptoms | symptoms |
| GET visits/{visit}/measurements | view |
| GET visits/{visit}/validation | view |
| POST visits/{visit}/manual-measurements | manualMeasurement |
| GET visits/{visit}/ews | view |
| POST visits/{visit}/assistance | assistance |
| GET visits/{visit}/review | readReview |
| GET kiosks/{kiosk}/assistance | assistance |
| POST appointments | book |
| GET appointments/{appointment}/session | session |
| POST doctor/visits/{visit}/reviews | review |
| POST doctor/visits/{visit}/prescriptions | prescribe + review reference |
| GET visits/{visit}/sync | view |

Five human JSON placeholder routes remain unchanged (identity, patients, slots, doctor queue and doctor appointments). No sensitive data returned. When those controllers are implemented, identity/consent, filtered collections, pagination and resource response contracts must be implemented with scope before querying or mutating. Blade shells have no real resource access; history proof and role controls remain. Do not treat shell 200 as resource permission. Backend must recheck scope inside transactions/locks at use time; middleware checks alone do not guarantee race-free authorization. Technical principal security is F1.3.3. Explicit denied defaults for unregistered abilities, including audit. Child resources not individually registered must be accessed via authorized parents and explicit serializers.

## Acceptance register

AZ-01 baseline review; AZ-02 ResourceScope; AZ-03 ownership; AZ-04 guardian; AZ-05 doctor; AZ-06 kader; AZ-07 policies; AZ-08 14 HTTP guards and scoped queries; AZ-09 12 new PHPUnit methods; AZ-10 full regression and final integrity. All runtime acceptance pending until actual local output. 39 baseline + 12 = 51 target tests. Positive/negative checks cover owner/other, guardian grant and consent revocation/mismatch, doctor assignment/profile changes, kader session/kiosk/assignment changes, clinical drafts, appointment scope, route IDOR, body spoof, guest and undefined abilities. Test data is synthetic; `SeedSafety::testing()` precedes writes; transaction rolls back. This is not production security certification.

## Pending integration

Authorization at point of mutation, filtered API collection outputs, child/wali workflow issuance, actual history rendering, scoped assistance payloads and consultation state, Rx publication and correction, audit event emission and browser cleanup follow their approved phases. Gate F0 remains open; no commit/push/deployment in this package.
