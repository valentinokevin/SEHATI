# F2.1.2 — Synthetic Fixtures & Provider Adapters

> **Historical record — superseded for current behavior (15 December 2026, WIB).**
> Original source: preserved backup `1c58078f8f96eb185b3edd337a6b829f168b7a80`, blob `b979f394270eea06180a02a90990b880aff64f75`.
> The text below records the earlier architecture, targets and acceptance state; none of its old PASS statements, route counts, or proposed contracts establishes current acceptance. See [F2 Recovery Completion Report](F2_RECOVERY_COMPLETION_REPORT.md), [current API contract](API_CONTRACT.md), and [authentication contract](AUTHENTICATION_CONTRACT.md).
> One synthetic failed-extraction fixture label was normalized to `P01_NO_TEXT`; the original backup remains unchanged.
Status: implementation candidate, awaiting actual local PHPUnit/regression and owner acceptance. Accepted F2.1.1 D-01–D-10 design is controlling. This checkpoint does not implement F2.1.3/F2.1.4.

## Source baseline and limits
Integrated F1 commit `13d9f4ee25ddcad75ccbd62f98858646c3b964b0`, tree `0e4e188b11948d99447dcc1be6437f218af1e1e6`. Master blob `ffa04408f09111546db6fd6e48dc4c78c8a0af6e`. Preserve original P01/P02/P03 fixture blob `607905d3b221e2dead221ebe948c478aaf575d9e`, seed manifest `434852261fc0e292ed82999f6bad865a6fc5cf5f`, Role/VerificationOutcome enums, all F1 routes, tests, migrations and dependency locks. No migration, seeder, middleware, service binding, controller or endpoint added/modified. Business API actions remain 501 where they were 501 at F1. No real OCR, network provider, photo, official NIK, government connection, clinical decision or actual patient data.

## Four versioned catalogs
`database/fixtures/identity_v1/`: `ocr_cases.json` (10 descriptors, including guardian-only), `dukcapil_reference.json` (four adult canonical references), `provider_behavior.json` (eight provider mappings), `authorization.json` (five eligibility rows, including independent child identity). All explicitly simulated, fixture_only, version F2.1.2-v1. Controlled JSON files use PHP canonical pretty encoding plus LF; duplicate object members/noncanonical representations and duplicate rows fail closed. Any revision requires review and updated tests. Internal registry paths are server controlled; never take a directory or raw JSON from an HTTP request. No catalog endpoint.

| Case | Result |
|---|---|
| P01_OK | SUCCESS; Siti Aminah, 1968-05-12, F |
| P02_OK | SUCCESS; Warga Demo Hijau, DOB null, F |
| P03_OK | SUCCESS; Sugeno, DOB null, M |
| A01_OK | SUCCESS; Demo Adult A01, 1990-01-15, F; accountless test subject |
| P01_NOT_FOUND | NOT_FOUND by lookup of deliberately absent synthetic ID |
| P01_MISMATCH | MISMATCH from different extracted name against independent reference |
| P01_NO_TEXT | OCR_FAILED, null extraction; provider not applicable |
| P01_TIMEOUT | TIMEOUT, deterministic typed result, no sleep/network |
| P01_UNAVAILABLE | UNAVAILABLE, deterministic typed result |
| C01_GUARDIAN | Guardian-only descriptor, no OCR/Dukcapil; independent child Demo Child C01, 2019-05-01, F; relation MOTHER, guardian-f2@example.test |

UNKNOWN_CASE and cross-subject input are negative tests, not valid catalog cases. P02/P03 historical ages are not converted to DOB. Auxiliary dates/names are invented test-only and do not alter P01–P03. No account or profile created here; P02 account-only setup later F2.2.2. A01 restricted to synthetic Kader eligibility; C01 does not reuse guardian identity. Guardian eligibility is not an authenticated decision, grant or verification result.

## Adapter contracts
- `App\Integrations\Identity`: CatalogFormat, FixtureCase, FixtureRegistry, AuthorizationRegistry, IdentityData, OcrResult, ProviderResult. Immutable descriptor and value/result objects; strict typed fields, synthetic ID format, date roundtrip and WIB date boundary, null preserved. No model or role claims in IdentityData.
- `App\Integrations\OCR`: OcrProvider.extract(FixtureCase) -> OcrResult; MockOcrProvider. SUCCESS has extracted data, OCR_FAILED has null. Guardian/untrusted descriptors rejected.
- `App\Integrations\Dukcapil`: DukcapilProvider.verify(IdentityData, FixtureCase) -> ProviderResult; MockDukcapilProvider. Only matching extraction and case issued by same registry accepted; lookup against independent reference; success contains canonical data, failure no identity. Reference mutation test demonstrates outcome not hard-coded. No external request, persistence, raw upload or sleep.
- AuthorizationRegistry checks exact subject, mode, alias, Role and relation. Only an eligibility primitive, not login, consent, ResourceScope, patient access or permission to use handoff. Future service derives actor from authenticated session and rechecks actual role, assignment, consent, ownership and kiosk context. Never trust client-provided alias. F2.1.3 handles orchestration/state; F2.2.3 actual guardian proof.

## Validation mapping
Shared pure PHP checks in `tests/Support/IdentityAdapterChecks.php`, used by `tests/Unit/IdentityAdapterTest.php` data provider. 65 cases / 138 comparisons. IV-01–IV-08 adapter-level coverage: deterministic OCR, malformed keys/fields, corrupt catalogs, missing reference, genuine mismatch and timeout. Typed UNAVAILABLE and guardian/cross-subject eligibility negatives covered at unit level; actual HTTP 503/403, auth, CSRF, consent and persistence not implemented or accepted here. Failed-OCR spy is test-only caller; real invocation order F2.1.3. Invalid persisted catalog fails at load; OCR_FAILED case represents extraction failure without exposing malformed bytes. Parser rejects missing files, invalid JSON, duplicate members, wrong mode/version, unknown metadata. No clinical or real-provider claim.

Standalone execution used PHP 8.4 and exact F1 Role/VerificationOutcome source enums. PHPUnit and full Laravel/PostgreSQL regression require owner local environment. Expected local: 144 tests / 11,551 assertions (79 + 65, 11,413 + 138), targets until actual output. Independent RA-B database verifier reused byte-for-byte: PostgreSQL 16, 32 tables, 354 columns, 195 new named constraints, 73 explicit indexes, all app tables empty before/after. No schema change or seed. Never test shared Neon. Stop on unexpected outcome; no manual reset, migration, seeding or staging. Formal gates F0/F1/F2 remain open; controlled parallel development applies.
