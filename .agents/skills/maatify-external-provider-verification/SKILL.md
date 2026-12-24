---
name: maatify-external-provider-verification
description: Route verification of an externally controlled provider contract, its authorized live proof and its evidence and fixture lifecycle to the owning External Provider Verification Standard and existing Skills.
---

# External Provider Verification

- Require `maatify-standards-context-lifecycle`. Reuse the current reconciliation when its evidence still covers this step.

1. **Dispatch and ownership (§§1, 3).** Before loading any provider obligation, requesting credentials or collecting evidence, decide from the work record, the applicable local Standards and the applicable ACTIVE Decisions whether the actual Scope is the Provider Contract Owner of a provider-specific contract. A consumer that uses a provider only through another Package's public API does not inherit that contract. A Host that independently owns a provider-specific contract is assessed for that contract alone. A repository-controlled service that can be provisioned stays under the Testing and CI contracts even when it is remote, so this route exits for it. A provider sandbox whose account, state or side effects lie outside that lifecycle is externally controlled. If the Scope does not own the contract, return to the ordinary Testing and CI path without this route. If ownership or applicability changes, or an applicable reference is absent from the recorded set, stop, reconcile under the context lifecycle and, where applicable, Adoption §10.1, and report the gap. Never include a Standard implicitly and never skip an applicable one silently. Record the applicability decision and the supported-capability evidence state in the existing owner surfaces (§§5, 10).
2. **Deterministic evidence and live-proof decision (§§4.1, 4.2, 5, 10).** The owning Scope keeps automated provider-contract verification for each supported capability, covering request construction, response, status and error mapping, signature, retry and idempotency where they apply, together with its promoted fixtures, official examples, synthetic cases, and sanitization and provenance guards. Baseline PR CI never depends on provider availability, access or account state; live provider execution is never a baseline PR CI requirement, and required deterministic regression is never skipped because a provider is unavailable. Live proof is mandatory when any one of the three §5 triggers holds and all three §5 conditions hold: the Scope owns the contract, real execution adds material evidence that deterministic verification cannot obtain, and a safe authorized path exists. When materially needed live proof lacks a safe authorized path, the gap stays explicit, fails closed, and is never reported as verified, passed or exempt. Accepted current traceable evidence covering the same contract state may be reused without a redundant call. Where it is appropriate under §5, official, promoted or synthetic evidence may be used at its inbound, destructive or unavailable boundaries, where live proof adds no meaningful evidence or cannot be run safely, with limitations stated; it is not mandatory otherwise. Neither proof kind substitutes for the other. Derive or complete missing material contract facts from the applicable official contract and accepted evidence before relying on an affected capability. The current code or a fixture alone does not prove provider truth. If material contract facts are missing or conflicting, stop the affected implementation or use and do not guess them. Keep reusable capability facts, cases and necessary fixtures in the owning Artifact or Scope. Consumers verify their own use and do not requalify the provider contract. Keep cases and sources proportional to the capabilities actually affected, without covering every source kind or API capability.
3. **Authorized controlled execution (§§6, 7).** Before any network call, fix the expected request, response, status and error semantics from the current implementation, the official provider documentation and the applicable contracts, together with the scenario boundary. Exercise production code, services, request builders, mappings and production-defined retries, without building an independent business request and without adding a retry to reach success. An ordinary run is never API discovery. Confirm the environment, account, scenario, destination, side-effect class, bounded request and retry count, cost or quota, and cleanup or residual effect within the actual authorization, and stop when that authority is absent or the bounds would be exceeded. Judge the provider's semantic result against the pre-derived expectation, because transport success alone is not a match. Record the revision or ref, scenario, relevant environment, execution date, outcome and limitations of an actual run, without sensitive values. This Skill grants no connection, credential store, tool or live-call permission.
4. **Evidence and fixture promotion (§§8, 8.1, 8.2).** Before a run, reuse relevant accepted evidence when it still applies. Keep raw capture optional, private, bounded in retention and disposition, and out of Git. Prevent leaks through incidental output, logs, PR text and reports as well as through the evidence files. Sanitized evidence is not a fixture until semantic validation, leak validation, review and explicit promotion complete. Sanitization keeps the full contract-relevant semantics, including structure, names, types, nullability, formats, status values and identifier relationships, and does not erase the status or error being proven. Record the source kind (`REAL_PROVIDER_CAPTURE`, `OFFICIAL_PROVIDER_EXAMPLE` or `SYNTHETIC_CONTRACT_CASE`) with discoverable provenance appropriate to that source and proof, and with `contains_real_secrets = false` supported by leak validation. Never label official or synthetic evidence as observed, never let a provider response overwrite a fixture, and never generalize a fixture to a capability it does not prove. This Skill requires no schema, sidecar, register, report or fixture directory.
5. **Outcome, freshness and recovery (§§9, 10, 11).** Classify each actual controlled live run with the Standard's outcome taxonomy. Retained live evidence is classified only when it is interpreted as a verification outcome. Ordinary deterministic PHPUnit or fixture regression results keep their normal runner semantics. Classify from evidence: a mismatch alone is neither provider drift nor a local defect, a blocker or failed proof is never `MATCH`, and `MATCH` covers only the verified scenario and boundary. A mismatch authorizes no automatic runtime change and no fixture rewrite. Renew affected live proof when a §5 trigger applies after a material invalidation. Elapsed time or unrelated metadata alone triggers nothing, and historical evidence is not current after such an invalidation. Recovery is optional, only from sufficient retained evidence, network-free, must not alter source evidence or fabricate missing facts, must preserve provenance explicitly, and is never presented as a new live observation. Maintained verification logic that affects safety or evidence must be deterministically verifiable. Existing Testing, CI and Documentation owners, direct Lead acceptance and Owner authority remain unchanged.

- Invoke `maatify-engineering-execution` when executing an authorized step in this scope.
- Invoke `maatify-lead-engineering-review` when the Lead plans or reviews work in this scope.
- Invoke `maatify-impact-analysis` when the provider contract reaches consumers, other artifacts or a shared contract.
- Invoke `maatify-contract-verification` when a provider-facing interface or consumer guarantee is affected.
- Invoke `maatify-testing-verification` when deterministic provider-contract behavior or a gate needs executable evidence.
- Invoke `maatify-documentation-verification` when a provider-facing claim, capability or example changes.

When a condition applies, open its referenced clause or Skill. Stop the affected step and report the gap to the Lead if an applicable input cannot be resolved.

## Canonical references

- `standards/ai/AI_COLLABORATION_WORKFLOW_AR.md#7.1`

## Conditional references

- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#1`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#3`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#4`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#4.1`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#4.2`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#5`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#6`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#7`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#8`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#8.1`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#8.2`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#9`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#10`
- `standards/integrations/EXTERNAL_PROVIDER_VERIFICATION_STANDARD.md#11`

## Required Skills

- `maatify-standards-context-lifecycle`

## Conditional Skills

- `maatify-engineering-execution`
- `maatify-lead-engineering-review`
- `maatify-impact-analysis`
- `maatify-contract-verification`
- `maatify-testing-verification`
- `maatify-documentation-verification`
