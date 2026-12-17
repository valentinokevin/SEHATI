# F4.1 EWS rule catalog and profile contract

F4.1.1 and F4.1.2 provide a pure, synthetic evaluation contract. The application still serves the existing EWS placeholder. The approved baseline is `cd01d0468f314b770d54c9d36e869c185fee0f3a` and the local review branch is `feat/f4-1-ews-rule-catalog`. F3.3 admission, authorization, retry, effective projection, assistance and manual recovery continue to use their existing contracts.

## Source mapping

The exact source conditions, responses, colors, applicability labels, operators, thresholds, normalized guards, and provenance live in [ews_rules.json](../database/fixtures/ews_rules.json). Its 35 named provenance tests compare every column with SEHATI_MASTER §18.2. EWS-36-n refers to SRC-02 Table 3.6 row n and EWS-37-n to Table 3.7 row n. The documentation retains `source_version=1.0-demo`, `executable=false`, and `clinical_validation=false`. EWS-36-20 reconciles only the guard to `Usia 3–6 bulan mengikuti sumber; konfirmasi petugas untuk batas yang tidak jelas`.

The companion [ews_predicates_v1.json](../database/fixtures/ews_predicates_v1.json) declares classification, applicability, local predicate and eligibility guard. D denotes direct evaluation with eligible evidence, H human-confirmation-dependent under the current input contract, R reference-dependent and C context-only. The primary profile tests run on synthetic inputs. A typed predicate's availability does not expand live Visit admission.

| Rule | Class | Effective input, operator and guard |
|---|---|---|
| EWS-36-01 | D | Adult nonpregnant effective BP pair, SBP ≥180 or DBP ≥120 mmHg. Repeat ≥1 minute without symptoms is follow-up guidance. |
| EWS-36-02 | D | Adult nonpregnant, SBP [130,180) or DBP [80,120), without global RED. 140/90 remains source explanation. |
| EWS-36-03 | D | Adult nonpregnant, SBP <90 or DBP <60, without danger signs. |
| EWS-36-04 | R | Ages 1–<13, each BP component strictly > its approved P95 + 30, using age, sex, height and staff confirmation. |
| EWS-36-05 | R | Ages 1–<13, reach approved pediatric screening table with staff verification, without global RED. Runtime table unavailable. |
| EWS-36-06 | D | Ages 13–17, SBP >180 or DBP >120, with independent danger flags. |
| EWS-36-07 | D | Ages 13–17, SBP ≥130 or DBP ≥80, without global RED. 140/90 remains source explanation. |
| EWS-36-08 | D | Known pregnancy, SBP ≥160 or DBP ≥110, obstetric pathway. |
| EWS-36-09 | D | Known pregnancy, SBP [140,160) or DBP [90,110), without danger signs. |
| EWS-36-10 | D | Age ≥12 and suitable pulse profile, pulse <60 or >130 bpm. |
| EWS-36-11 | H | Age <1, established non-neonatal coverage, pulse <90 or ≥180 bpm. Neonatal thresholds are unavailable. |
| EWS-36-12 | D | Ages 1–<5, pulse <80 or ≥160 bpm. |
| EWS-36-13 | D | Ages 5–<12, pulse <70 or ≥140 bpm. |
| EWS-36-14 | H | Adult, pulse (100,130] bpm, confirmed resting and without global RED. |
| EWS-36-15 | H | Suitable oximetry profile and probe with confirmed no individual target, SpO₂ <92%. |
| EWS-36-16 | H | Same context, SpO₂ [92,95)%, without global RED. |
| EWS-36-17 | H | Suitable profile and method, temperature <36 °C. |
| EWS-36-18 | H | Suitable profile and method, temperature >39 °C. |
| EWS-36-19 | H | Age <3 months, suitable method, temperature ≥38 °C. |
| EWS-36-20 | H | Source age band 3–6 months, suitable method, temperature ≥39 °C. End boundary unresolved. |
| EWS-36-21 | H | Pregnant or verified within one year postpartum, temperature ≥38 °C. |
| EWS-36-22 | H | Suitable profile and method, temperature [38,39] °C, without age- or complaint-specific RED. |
| EWS-36-23 | C | Positive weight in kg and suitable scale. |
| EWS-36-24 | C | Positive length or height in cm and confirmed measurement provenance. |
| EWS-37-01 | D | Explicit unresponsive. Independent of sensor completeness. |
| EWS-37-02 | D | Explicit severe breathing difficulty OR central cyanosis, independent of SpO₂. |
| EWS-37-03 | D | Explicit active seizure, independent of sensor completeness. |
| EWS-37-04 | D | Explicit heavy bleeding, independent of maternal context or sensor completeness. |
| EWS-37-05 | D | Age >50 AND (acute chest pain OR acute abdominal pain). The age-50 cohort's operational cutoff remains unresolved. |
| EWS-37-06 | H | Maternal context AND (persistent severe headache OR vision change OR heavy bleeding). |
| EWS-37-07 | H | Known nonpregnant age ≥20, BMI <18.5 or ≥25 kg/m², without an urgent trigger. |
| EWS-37-08 | R | Ages 5–19, approved age/sex BMI z-score <−2 or >+1 SD. |
| EWS-37-09 | R | Under 5, approved WHO growth reference and staff assessment. |
| EWS-37-10 | H | Unexplained complaint OR worsening OR unaddressed control need, without global RED. |
| EWS-37-11 | D | Aggregate eligibility requires complete valid evidence, resolved applicable rules, no eligible alerts, no remaining staff concern, and confirmation when required. |

BP thresholds throughout are in mmHg. Pulse and SpO₂ inputs must come from an effective oximetry acquisition. No formula uses demographic identifiers, NIK, consent status, or actor role to assign a color.

## Catalog identity and fail-closed validation

The manifest pins a release label no longer than 40 characters, separately from the source label. The SHA-256 input is canonical JSON with sorted object keys, preserved list order, canonical string decimal literals, the source rows, typed rules/guards, units, reference declarations and hashes of the four pure PHP semantics files. Validation checks exact inventory and stable order, duplicate decoded keys, types and arity, profile/field/operator allowlists, range order, provenance, and reference declarations. The complete pin rejects semantic changes under the existing manifest. Physical source formatting of the JSON does not affect its canonical digest. PHP implementation changes require a new release pin.

For future historical replay, retain source and typed data plus the frozen implementation for each release. F4.2 should store the release label and full digest, then load an archived compatible evaluator for historical replay. The current loader exposes the bundled release only. The original `ews-demo-1` candidate was superseded before integration. The corrected candidate is `ews-demo-2` with semantics identifier `ews-pure-v2`. The original source review archive retains the original release. The manifest integrity check assumes a trusted checked-in pin and does not serve as a digital signature.

## Evaluation and profile semantics

The caller supplies an explicit calendar date in Asia/Jakarta, canonical demographic facts, verified profile flags, effective scalar decimals in their canonical units, and typed nullable Boolean facts. An unknown flag stays unknown. The resolver uses completed years/months for unambiguous selectors. The cohort at six completed months, the age-50 cohort, the exact first postpartum anniversary and the leap-day anniversary ambiguity remain unresolved. Pregnancy is independent of postpartum. A confirmed pregnancy can establish maternal applicability without a known delivery date. Unknown neonatal or oxygen target context leaves the relevant assessment unresolved. A confirmed neonatal pathway or individual oxygen target also leaves the relevant assessment unresolved because the catalog lacks approved coverage for those pathways.

Only rules supported by confirmed typed facts can match. SIMULATED or MANUAL provenance alone supplies no confirmation of resting pulse, probe fit, temperature method, or staff judgment. Canonical flags such as `severe_breathing_difficulty` and `acute_chest_pain` require explicit evidence. Generic severity, free text and related symptom flags cannot supply them. Context-only rows have no level and can be required for GREEN under the Visit plan. The GREEN gate uses the unresolved evaluation recorded for a neonatal pathway or individual oxygen target, even if the caller reports complete evidence. The current adult routine admission contract does not admit these special pathways.

Each result carries `applicable`, `local_match`, `guard_satisfied`, `eligible`, `outcome`, reason codes, level when defined, source, release, digest and reference versions. The four outcomes are `match`, `no_match`, `not_applicable`, and `not_evaluable`. A false local predicate can conclude no match after required evidence is established, without testing an irrelevant guard. An unknown relevance or unresolved applicable evaluation can hold GREEN. Confirmed general danger signs evaluate independently. A matched conditional YELLOW whose guard is false retains `local_match=true` with ineligible output.

Reason codes include `age_unknown`, `age_boundary_unresolved`, `pregnancy_unknown`, `maternal_context_unknown`, `neonatal_context_unknown`, `oxygen_target_unknown`, `neonatal_assessment_unavailable`, `individual_oxygen_assessment_unavailable`, `fact_unknown:<field>`, `evidence_unsuitable:<field>`, `measurement_unavailable:<field>`, `reference_unavailable:<id>`, `reference_profile_mismatch:<id>`, `reference_confirmation_required:<id>` and `guard_not_satisfied`. Missing cases at the aggregate gate yield unresolved evidence. Use Kleene three-valued AND, OR and NOT. Required reference identifiers have explicit unavailable declarations. The isolated-test adapter checks exact synthetic origin, version, unit, applicable input profile and required confirmation. No production reference provider exists.

Exact values use at most four decimal places and eight integer digits. The BMI comparator uses decimal integer cross-products before display rounding, including at 18.5 and 25. Invalid or missing evidence never turns into a numeric zero.

## F4.2 and F4.3 handoff

1. Assemble a coherent server-side evidence set in F4.2 from the authorized Visit and frozen health profile, authorized persisted symptom revision, and authoritative effective measurements. Require valid complete acquisitions for managed and legacy pairs before forwarding either component. Keep manual recovery provenance and lineage. Record the exact evidence identifiers, profile date, catalog identity, reference versions, and source/decision metadata for reproducibility.
2. Resolve independent RED and danger evidence first, then conditional YELLOW guards. Leave a guard unknown when its antecedent cannot be established. Keep local matches in the evaluation trace even when a global RED guard suppresses their eligibility. Run the pure GREEN gate last, with all preceding results, plan-specific required context, and independently established completeness and staff facts. Aggregate priority, revisions, persistence, authorization, history projections and idempotent assessment triggers belong to F4.2.
3. A confirmed RED can coexist with incomplete sensor data. Keep overall level nullable when no color can be justified. The EWS API must distinguish data quality, `missing_data`, rule trace, follow-up and clinical validation. Neither browser sessionStorage, query-string colors nor Device bearer input can author an assessment.
4. F4.3 owns assistance dispatch, acknowledgment, and offline fallback. Preserve danger-sign access independent of measurements, routine consent, booking or sync. This catalog cannot establish emergency dispatch, browser P09, production use or clinical validation.

## F4.1.3 review corrections

**F41-01 corrected.** Profile applicability, evidence suitability, the local threshold, and the rule guard are evaluated separately. Pulse profile, oxygen profile and probe, and temperature profile and method are required facts for their applicable measurement rules. If a required fact is false or unknown, the rule reports `not_evaluable` and records the reason. The threshold and guard trace stays visible when the general pathway applies. The GREEN gate consumes the unresolved outcome even when the caller supplies `complete=true`. Confirmed danger signs remain independent of sensor suitability. Context rows continue to require valid measurements and scale or height provenance evidence when the Visit plan requires those rows. Definitively excluded age or pregnancy profiles still produce `not_applicable`.

The regression cases cover normal adult GREEN, explicitly unsuitable probe and temperature method, unknown temperature method, unsuitable pulse, oxygen and temperature profiles, unavailable neonatal and individual oxygen pathways, wrong-profile exclusion, invalid context measurements, independent danger signs, and retained local YELLOW findings when the global RED guard denies eligibility.

**F41-02 retained as a qualification.** EWS-37-05 returns `not_evaluable` for the unresolved age-50 cohort, including when both acute complaint facts are explicitly false. The evaluator resolves profile applicability before evaluating the local predicate. A named test records this conservative limitation. The source's unresolved operational boundary remains in effect.

## Verification for independent re-review

Catalog release `ews-demo-2` has SHA-256 `b9b5446cbc77f11126ee2cd16e0ba45ca97b38a6e1f6cc253d8a31b2e182772b`.

### Regression and environment results

Focused EWS verification passed 106 tests, 503 assertions. Related baseline verification passed 62 tests, 13,077 assertions, including the runtime inventory of 107 application routes. The single full guarded PostgreSQL run passed 629 tests, 31,873 assertions in 08:41.191 with zero failures, errors, risky tests or skips. All 619 prior test identities were preserved.

PHP lint, Git diff integrity, Gitleaks, all 28 JavaScript tests, and Vite build passed. PostgreSQL 16.16 retained 33 application tables, 367 columns, and nine matching migrations. Read-only postflight found zero residual application records, technical tokens, additional database clients, simulator processes, or timeout processes.
