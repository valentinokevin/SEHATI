# F6 doctor workflow

The doctor queue uses current Visit assignment, an active doctor profile, and accepted screening consent. The Visit projections and clinical writes also recheck current consent. It sorts RED before YELLOW and uses Visit creation time and ID as stable tie-breakers. Status and level filters and bounded pagination operate on this scoped queue. Detail uses the existing EWS projection and effective measurement lineage plus recorded symptoms, health profile, assistance, consultation and synchronization rows. Missing status remains unavailable.

The review endpoint appends numbered revisions under a locked Visit and current actor. The assigned doctor starts, saves, finalizes or corrects instructions manually. Each accepted command and audit commit together. A request UUID is bound to the actor, Visit and command contents. The expected revision rejects stale review edits. Warga receive only completed review content and currently issued prescription data. Visit completion is explicit and requires an active Visit, a completed review by the assigned doctor, and no open Visit session or active reservation. Consultation records from F5 remain visible in assigned detail.

The doctor enters all prescription item text manually. Explicit confirmation is required to issue. A correction drafts a successor and supersedes the earlier issued version only when the successor is explicitly issued. Cancellation retains the prescription, items, reason and audit. Simulasi Resep Digital Dokter — Tidak untuk Penebusan is displayed for prescription review and Warga display.

The referral mutation is a new POST on the assigned Visit, using the existing referral policy and table. It records, resolves or cancels an academic simulation and audits each transition. It does not transmit or dispatch externally. EWS, measurements and assistance history remain intact.

P05 covers the assigned YELLOW detail, manual review, optional prescription issuance, Visit completion and authorized Warga display. P07 covers RED queue priority, assigned detail, referral and manual review with unchanged EWS. D11/D12 are outside these bounded browser segments. F7 history expansion, synchronization, and mock RME remain deferred. GitHub CI provides the full PHP regression gate. The only architecture change is one scoped route, for 110 application routes.

## Targeted prescription correction

- **F6-B01.** Draft, correction and issuance require the latest review revision to be completed by the currently assigned doctor. The Visit lock serializes this check with review edits. A stale issuance returns 409. Cancelling a stale draft or an eligible historical issue uses its original linked review. Existing links are immutable.
- **F6-B02.** The prescription controls select the authoritative review by action. An obsolete draft offers cancellation and cannot be issued. Its replacement uses the latest completed review. Issuance still requires explicit confirmation.
- **F6-B03.** Visit completion requires existing drafts to be issued or cancelled. A Visit with no prescription can complete. Issued prescriptions remain historical outputs, and the existing review, screening-release and consultation safeguards still apply.
