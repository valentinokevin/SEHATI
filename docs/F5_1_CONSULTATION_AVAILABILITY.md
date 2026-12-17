# F5.1 Consultation availability

SEHATI_MASTER §§20–21, PD-06/07/11/22 and the approved F5.1 conditions govern the read projections. The existing screening admission path remains 08:00 inclusive to 12:00 exclusive WIB. It retains open sessions at noon. Consultation offers six half-open 30-minute intervals from 13:00 through 16:00. The API compares instants from persistent intervals with the server clock. A slot remains selectable at its exact start and drops immediately after.

## F51-C01–C05

- **C01**. The slot route validates Visit and WIB date, authorizes the Visit, and derives resources from that Visit. A weekday, active kiosk, explicitly assigned active doctor and exact enabled kiosk/doctor calendar rows are required. Screening and consultation flags remain independent. Missing, closed and disabled inputs fail closed.
- **C02**. The kiosk occupancy projection is separate from slot eligibility. An open session does not invent a release time or remove future reservation choices. Session entry is inactive.
- **C03**. An active booking excludes a candidate if it overlaps and shares the doctor, kiosk or patient. The overlap comparisons are strict at each endpoint so adjacent intervals remain eligible. Terminal appointment rows do not hold slots.
- **C04**. W23 shows authoritative same-day availability and links to W24. W24 uses the active authorized screening Visit, a server-dated day strip and date picker, and the server slot identifiers. Selection is informational. D08 reads the signed-in doctor's own availability and authorized booked intervals. Booking confirmation, schedule editing and video/session entry are inactive.
- **C05**. Read endpoints use a private, no-store projection. Warga and Kader retain Visit policy restrictions. Dokter requests are scoped to their own active profile and the existing appointment scope. No private calendar notes, patient identifiers or unrelated booking details are emitted. Requests and selections remain in memory. Context change, logout, failed reads and superseded date requests clear old state. Rendering uses text nodes.

## Verification and scope

The acceptance harness uses rendered W23 navigation, W24 day controls and selection, and D08 date controls. It compares W24 slot IDs and D08 booking counts with browser-hosted API reads. Setup persists synthetic dates, closed or disabled intervals and conflicting appointments in the isolated database. A test-only fetch interruption verifies failed-read cleanup. The D08 and W24 screenshots contain synthetic data.

F5.2 owns booking writes, transaction and overlap enforcement, cancellation and no-show effects. F5.3 owns session entry, release checks, consultation records, video simulation and completion. No route, migration or dependency was added. Emergency assistance remains independent of routine availability. The pinned EWS release, historical RED and all F4 qualifications remain in force.
