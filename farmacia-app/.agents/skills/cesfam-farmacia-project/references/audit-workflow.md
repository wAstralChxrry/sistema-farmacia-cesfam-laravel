# Audit and verification workflow

Use this reference for a full audit or a focused module review. Keep the result in the task's requested format; if none is specified, provide a concise Markdown ledger in the response or an explicitly requested project artifact. Do not create or overwrite project documentation just to hold an audit.

## Trace each requirement

For a full audit, cover HU-01 through HU-12 from Evaluation 2 and the applicable architectural, data, security, UI, and quality decisions. For focused work, include the selected HU(s), dependencies, and material adjacent risks. For each item, record:

| Field | Record |
| --- | --- |
| ID/source | HU ID or design decision, PDF section/page, and any linked prototype screen |
| Expected behavior | Concise statement grounded in the approved source |
| Code evidence | File/class/route/migration/view location, or “not found” |
| Status | One of the controlled statuses below |
| Verification evidence | Executed test/check and result, or “not run” with reason |
| Gap/decision | Inconsistency, missing artifact, risk, or question; otherwise “none” |

Allowed statuses (use exactly):

- `implementado y verificado` — code evidence exists and a relevant check was executed successfully.
- `implementado sin verificar` — code evidence appears to implement it, but relevant verification was not executed or did not establish it.
- `pendiente` — implementation is absent or materially incomplete.
- `inconsistente` — implementation conflicts with approved requirements/design, or relevant sources conflict.
- `no aplicable` — explain why the requirement does not apply to this repository/task; do not use for merely uninspected work.

Do not infer success from route/view presence alone where the requirement needs end-to-end behavior, authorization, data integrity, or audit evidence. Record failed and skipped checks; never report them as passing.

## Review order and risk focus

First establish the source baseline and actual code/configuration. Trace user action through routes, middleware/policies, controller, service/domain logic, persistence/migrations, and UI. Review dependency direction and keep business rules in the layer used by the project architecture rather than duplicating them in Blade/controllers.

Prioritize findings that can expose data or secrets, bypass role boundaries or controlled-drug approval, corrupt/oversell stock under concurrent dispensing, violate FEFO/expiry or quota rules, permit alteration/deletion of controlled-drug history, or lose traceability. Tie each finding to evidence and consequence; do not invent clinical or pharmacy rules to fill gaps.

Compare responsive behavior and visual details with existing approved screenshots when present. Include loading, empty, validation, error, and permission-denied states where the approved design or task covers them. Use accessibility and contrast requirements documented in the report; do not introduce a new visual system.

## Close-out

Summarize changes made, checks actually executed (exact command and result), requirements still pending or inconsistent, unavailable source material, and decisions needing an owner. A design statement, static inspection, or unexecuted test is not verification. Keep changes within the requested module/task; clearly label any suggested enhancement beyond HU-01–HU-12 as a proposal.
