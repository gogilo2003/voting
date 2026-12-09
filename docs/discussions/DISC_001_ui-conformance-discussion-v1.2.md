# UI Conformance Discussion — Public & Voting Flow

**Discussion ID:** `DISC_001`
**Version:** `v1.2`
**Type:** Discussion
**Status:** Draft
**Date:** 2026-12-09
**Related report:** [`RPT_004_public-ui-ux-inconsistencies-report-v1.1.md`](../reports/RPT_004_public-ui-ux-inconsistencies-report-v1.1.md)
**Earlier discussion:** [`DISC_001_ui-conformance-discussion-v1.1.md`](./DISC_001_ui-conformance-discussion-v1.1.md)
**Related decision:** [`ADR_001_ui-conformance-decision.md`](../decisions/ADR_001_ui-conformance-decision.md)
**Scope:** Follow-up handling of public and voting UI discrepancies found after implementation of the original conformance work.

---

## 1. Purpose

This discussion accepts the findings in RPT_004 as the working basis for deciding how to handle the discrepancies. It does not authorize implementation. Its purpose is to agree how the existing public and voting flow should be brought back into line with the approved design direction and what should happen where the design record is silent.

This version adds a post-implementation follow-up to the original discussion. The original ballot architecture, authentication behavior, results behavior, responsive scope and other decisions in DISC_001 v1.1 and ADR_001 remain in force unless a later decision explicitly changes them.

---

## 2. Accepted reference principle

Figma is the source of truth for screen layout, copy, controls, visual hierarchy, interaction states and responsive behavior whenever a relevant frame or state exists.

When Figma has no relevant reference, implement only what is needed for the flow to function. Any added copy or UI should be minimal and consistent with the existing public design system. Do not retain or invent extra content merely because it is useful if it conflicts with a referenced Figma design.

The report's cited frames and captured screenshots are the starting evidence for comparison. A finding that the report marks as needing visual confirmation should be checked against those frames before choosing a screen-specific change.

---

## 3. Discussion areas and proposed handling

### D1 — Clear visual and interaction defects (F1, F2, F5)

**Findings:** auth fields and checkbox omit the base border utility; the progress indicator omits the review stage and shows the last position as active during review; candidate cards change border thickness when selected and retain hover styling when locked.

**Proposed direction:** correct these against the Figma states and the existing ADR. Keep selected and unselected candidate cards the same outer border width, using color/background or another treatment shown in Figma to distinguish selection. Locked recorded choices should not present a hover affordance. The ballot progress model should include the review stage and show the active state accurately.

The exact visual treatment should follow the relevant Figma frames. The behavioral requirement that review is a distinct step is already established in ADR_001.

### D2 — Screens needing frame-by-frame comparison (F3, F4, F6, F7, F8)

**Findings:** sign-in composition/copy, results action placement and summary copy, responsive navigation, recovery screen details, and review/confirmation content have not been fully verified against the corresponding frames.

**Proposed direction:** compare each screen at the reference widths and states listed in RPT_004. Where Figma specifies the layout, copy, control or state, match it. Remove or revise unsupported additions such as extra copy or actions when they conflict with the frame. If the frame leaves a detail unspecified, use the accepted reference principle in section 2.

This comparison includes the results download action, login hero and privacy copy, mobile center-label behavior, review warning/helper content/reset action, and confirmation copy/actions. Existing functionality should be retained only in a way that fits the specified design and the approved behavior in ADR_001.

### D3 — Shared notification feedback (F9)

**Finding:** redesigned public screens do not render the shared Inertia `notification` prop, so redirect flash messages can be invisible.

**Options**

| Option | Advantages | Disadvantages |
|---|---|---|
| A. Render a shared notification treatment on the affected public screens | Makes shared redirect feedback visible and consistent | Figma may not define a transient notification treatment for every screen |
| B. Render notifications only where a relevant Figma state exists; define a minimal consistent fallback for other cases | Honors the design reference while preserving feedback for states the frames do not cover | Requires a small design-consistent fallback for undocumented states |
| C. Remove redirect notifications from these flows and rely on inline form/status errors | Avoids introducing an unreferenced treatment | Unexpected redirect feedback may be lost or become invisible |

**Proposed direction:** Option B. If Figma defines notification placement and style for the state, follow it. If it does not, display the message with a minimal treatment consistent with the existing public components and colors. Continue to use inline validation errors for form validation.

### D4 — Minor implementation drift and configuration concern (F10)

The report groups together unused Dashboard props, a hand-styled results download link, and direct `env('MINUS_VOTERS')` use.

**Proposed direction:** treat the unused props and results action styling as cleanup within the UI correction work where they affect maintainability or visual consistency. Treat moving `MINUS_VOTERS` into configuration as a separate small configuration correction, preserving the existing displayed-voter calculation unless a separate domain decision changes it. This configuration item does not determine the Figma treatment.

The already-resolved disabled-link behavior in `AppButton` remains resolved and is not reopened.

---

## 4. Scope and sequencing proposal

1. Compare the listed uncertain screens against the captured Figma references and record any concrete differences.
2. Correct the code-confirmed defects in D1.
3. Apply the frame-backed changes for D2 and the feedback behavior agreed in D3.
4. Include low-risk UI cleanup from D4; handle the `MINUS_VOTERS` configuration correction without changing its domain meaning.
5. Verify the affected screens at 1440, 834 and 390 widths where those frames apply, including default, selected, locked, review, error and confirmation states.

This follow-up does not expand into administration screens, PDF generator/report redesign, vote-model changes, or changes to the approved ballot and authentication architecture.

---

## 5. Approval questions

1. Is Figma accepted as the controlling reference as stated in section 2, with only minimal design-consistent additions where it has no relevant reference?
2. Is the proposed direction for D1–D4 accepted, including the minimal notification fallback in D3 and the separate treatment of the `MINUS_VOTERS` configuration correction?
3. Are the comparison and verification scope and sequence in section 4 accepted as the basis for a follow-up implementation plan?

On approval of this discussion, the next workflow stage is a new decision document if these outcomes require changing or supplementing ADR_001, followed by a draft implementation plan. Implementation should wait until the plan is approved and moved to `docs/plans/pending/`.

---

## 6. Related documents

- [`RPT_004_public-ui-ux-inconsistencies-report-v1.1.md`](../reports/RPT_004_public-ui-ux-inconsistencies-report-v1.1.md) — accepted findings and frame checklist.
- [`DISC_001_ui-conformance-discussion-v1.1.md`](./DISC_001_ui-conformance-discussion-v1.1.md) — original approved discussion.
- [`ADR_001_ui-conformance-decision.md`](../decisions/ADR_001_ui-conformance-decision.md) — current approved design and behavior decisions.
- [`PLN_001_ui-conformance-plan.md`](../plans/implemented/PLN_001_ui-conformance-plan.md) — completed implementation plan for the original conformance work.
