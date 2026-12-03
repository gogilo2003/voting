# Workflow Documents

Persisted workflow documents use type-specific folders, prefixes and version rules.

## Naming

| Stage | Folder | Naming | Versioned |
|---|---|---|---|
| Report | `docs/reports/` | `RPT_###_<topic>-report-v<major>.<minor>.md` | Yes |
| Discussion | `docs/discussions/` | `DISC_###_<topic>-discussion-v<major>.<minor>.md` | Yes |
| Decision | `docs/decisions/` | `ADR_###_<topic>-decision.md` | No |
| Plan | `docs/plans/<status>/` | `PLN_###_<topic>-plan.md` | No |

Examples:

```
docs/reports/RPT_001_ui-conformance-report-v1.0.md
docs/discussions/DISC_001_ui-conformance-discussion-v1.0.md
docs/decisions/ADR_001_ui-conformance-decision.md
docs/plans/draft/PLN_001_ui-conformance-plan.md
```

- `###` is the next unused zero-padded serial for that document type (`001`, `002`, …).
- Reports and discussions reuse their `RPT_###`/`DISC_###` serial across versions. Create a new file for each version and retain earlier versions.
- Use `v1.0` initially, minor versions (`v1.1`, `v1.2`, …) for clarifications or additions that do not change the core conclusions, and major versions (`v2.0`, …) when conclusions or the architecture materially change.
- Decisions and plans have no version suffix and are single-instance documents. An `ADR_###` or `PLN_###` is immutable once approved; do not edit it into a new version. A changed decision gets a new `ADR_###`, and a changed plan gets a new `PLN_###`.

## Plan status folders

- `docs/plans/draft/`: the plan is being drafted or is waiting for approval.
- `docs/plans/pending/`: the plan is approved and is waiting for implementation or is being implemented.
- `docs/plans/implemented/`: implementation of the plan is complete.
- `docs/plans/archived/`: the plan was drafted but not implemented, and its implementation has been overtaken by events or shelved in favour of another approach.

Move a plan between folders as its status changes; do not rename its `PLN_###` serial.

## Changing an approved or implemented plan

1. Move the existing plan to `docs/plans/archived/`.
2. Create a new version of the relevant discussion in `docs/discussions/`, reusing its `DISC_###` serial.
3. After discussion approval, create a new `ADR_###` decision. Do not version the previous decision.
4. After review and approval of the decision, create a new `PLN_###` plan in `docs/plans/draft/`.

Cross-reference the archived plan, the new discussion version, the new decision and the new plan.

## Rules

1. Create and update workflow documents only in the documented folders, using the correct prefix and version rules for the stage.
2. Each stage requires explicit user approval before the next document is created.
3. Do not implement application code until the approved plan is in `docs/plans/pending/`.
4. Durable repository-wide conventions belong in `AGENTS.md`; do not scatter new instruction files.
5. If a change alters an architecture described in `AGENTS.md`, update `AGENTS.md` in the same change.
6. Planning/discussion agents must not reference nonexistent paths or invent a separate documentation lifecycle.
