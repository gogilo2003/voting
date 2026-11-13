---
name: accessibility
description: Guidelines and WCAG 2.2 AA accessibility standards for building accessible Laravel + Inertia + Vue interfaces (focus, keyboard navigation, contrast, ARIA, and forms).
---

# Accessibility Skill

## Purpose

This skill defines the standard for building consistently accessible UI in the Laravel + Inertia + Vue application.

The goal is not merely to make pages technically usable. New and modified interfaces should be designed so that keyboard users, screen-reader users, users with low vision, users who zoom, and users with different input methods can use the application effectively.

Use WCAG 2.2 AA as the primary accessibility target unless the project explicitly specifies a stricter requirement. WCAG identifies keyboard accessibility as a core requirement, and accessible UI also requires attention to focus, contrast, structure, names/labels, forms, status messages and error handling.

This skill complements:

- `inertia-vue-architecture/SKILL.md`
- `feature-development/SKILL.md`
- `code-review/SKILL.md`
- `.agents/rules/ui-conventions.md`

Accessibility is a design and implementation requirement, not a final polish step.

---

# 1. Core Principle

Every interactive interface must be usable without relying solely on a mouse.

Prefer native HTML semantics over recreating browser behavior with generic elements.

Prefer:

```html
<button>
<a>
<input>
<label>
<select>
<textarea>
<form>
<nav>
<main>
<header>
<footer>
<section>
<article>
```

over generic:

```html
<div @click="...">
<span @click="...">
```

A `div` with a click handler is not automatically an accessible button.

---

# 2. Accessibility Hierarchy

When implementing UI, use this priority (complying strictly with `.agents/rules/ui-conventions.md`):

```text
Existing resources/js/Components (Modal.vue, ConfirmationModal, TextInput, InputLabel, InputError, Checkbox, Banner, Icons/Icon)
        ↓
Existing page pattern
        ↓
Native HTML semantics with proper label associations (or Tailwind-styled native controls)
        ↓
ARIA enhancement where necessary
        ↓
Custom accessibility implementation
```

> [!IMPORTANT]
> - **Modals**: Use `resources/js/Components/Modal.vue` for plain modals; use `ConfirmationModal.vue`/`DialogModal.vue` when you need `#title`, `#content`, and `#footer` slots. `Modal.vue` itself has only a default slot and no focus trap.
> - **Selects**: There is no PrimeVue. Use a native `<select>` with a linked `<InputLabel>` (or `TextInput` for text).
> - **Dates**: Use `vue-tailwind-datepicker` where a date picker is needed; otherwise a labelled native input.

Do not reach for ARIA before checking whether native HTML can solve the problem.

A useful principle is:

> No ARIA is better than incorrect ARIA.

Do not add ARIA attributes merely to make markup appear accessible.

---

# 3. Existing Components First

Before creating an accessible component:

1. Search `resources/js/Components`.
2. Inspect the closest existing page for the same pattern.
3. Check whether an existing component already provides the required semantics.
4. Check whether the existing component supports keyboard interaction, labels, focus and errors.
5. Reuse or improve it before creating another component.

This is especially important for:

- Buttons
- Inputs
- Selects
- Checkboxes
- Radio groups
- Dialogs
- Dropdowns
- Tables
- Alerts
- Tabs
- Tooltips
- Pagination
- Form fields

If an existing shared component has an accessibility defect, prefer fixing the shared component so all consumers benefit.

---

# 4. Semantic HTML

Use the HTML element that best describes the purpose.

Examples:

```html
<button type="button">
  Open filters
</button>
```

not:

```html
<div @click="openFilters">
  Open filters
</div>
```

For navigation:

```html
<a href="/dashboard/members">
  Members
</a>
```

For application navigation with Inertia, use the project's established Inertia link component where appropriate.

Do not use buttons for navigation when a link is semantically correct.

Do not use links for actions when a button is semantically correct.

---

# 5. Keyboard Accessibility

Every interactive feature must be keyboard accessible.

Verify:

- Tab reaches interactive controls.
- Shift+Tab moves backwards.
- Enter activates links/buttons appropriately.
- Space activates buttons where appropriate.
- Escape closes dismissible dialogs/menus where appropriate.
- Arrow keys work where a composite widget requires them.
- Focus is never trapped unintentionally.

WCAG requires functionality to be operable through a keyboard interface and prohibits keyboard traps.

Never implement mouse-only interactions.

Avoid:

```vue
<div @click="open">
```

when the element is intended to behave like a button.

---

# 6. Focus Management

Focus must be visible and predictable.

Never remove focus indicators simply because they do not match the visual design.

Avoid:

```css
outline: none;
```

unless a replacement focus indicator is provided.

Prefer a consistent application-wide focus style.

Focus indicators should have sufficient visual contrast. WCAG guidance includes a 3:1 contrast requirement for non-text UI components and focus indicators.

For dynamic interfaces, manage focus intentionally.

Examples:

### Dialog opens

Move focus to an appropriate control inside the dialog.

### Dialog closes

Return focus to the element that opened it when appropriate.

### Form submission fails

Move or direct attention to the validation problem without causing disorientation.

### New content appears

Do not steal focus unnecessarily.

---

# 7. Dialogs and Modals

Use an existing accessible dialog component before creating a custom modal.

A dialog should have:

- Accessible name.
- Appropriate role/semantics.
- Keyboard access.
- Escape handling where appropriate.
- Focus management.
- Focus containment while open where required.
- Correct focus restoration when closed.

Do not implement a modal using only:

```html
<div v-if="open">
```

without handling its accessibility behavior.

If using a component library in future, verify the component's actual accessibility behavior rather than assuming the library makes the application accessible automatically.

---

# 8. Buttons

Every button must have an accessible name.

Good:

```html
<button type="button">
  Save member
</button>
```

For icon-only buttons:

```html
<button
  type="button"
  aria-label="Delete member"
>
  <TrashIcon aria-hidden="true" />
</button>
```

Do not rely on an icon alone to communicate the action.

Always specify the button type inside forms when appropriate:

```html
<button type="submit">
  Save
</button>

<button type="button">
  Cancel
</button>
```

This prevents accidental form submission.

---

# 9. Links

Links should describe their destination.

Prefer:

```html
<a href="/dashboard/members">
  View member profile
</a>
```

Avoid:

```html
<a href="/dashboard/members">
  Click here
</a>
```

Do not use a link purely to perform an application action when a button is more appropriate.

---

# 10. Images and Icons

Every meaningful image requires an appropriate text alternative.

```html
<img
  src="/images/candidate.jpg"
  alt="Candidate profile photograph"
/>
```

Decorative images should use:

```html
alt=""
```

Decorative icons should normally be hidden from assistive technology:

```html
<Icon aria-hidden="true" />
```

Do not make screen readers announce decorative SVGs or icons.

If an icon communicates information that is not represented by nearby text, provide an accessible name.

---

# 11. Form Accessibility

Every form control must have an accessible label.

Prefer:

```html
<label for="email">
  Email address
</label>

<input
  id="email"
  name="email"
  type="email"
/>
```

Do not use placeholder text as the only label.

Placeholder text is not a replacement for a persistent field label.

---

# 12. Shared Form Components

When using application form components, ensure the component supports:

- Label.
- Input association.
- Required state.
- Description/help text.
- Validation error.
- Accessible error association.
- Disabled state.
- Read-only state where applicable.

A field component should ideally generate a stable ID and associate:

```text
label
  ↓
input

help text
  ↓
input

error message
  ↓
input
```

For example:

```html
<label :for="id">
  {{ label }}
</label>

<input
  :id="id"
  :aria-describedby="describedBy"
  :aria-invalid="hasError"
/>

<p v-if="help" :id="helpId">
  {{ help }}
</p>

<p v-if="error" :id="errorId">
  {{ error }}
</p>
```

Use the project's existing form components when available.

---

# 13. Required Fields

Do not communicate required state only through color or an asterisk.

Where appropriate, expose required state programmatically:

```html
<input required>
```

or through the component's appropriate semantics.

If an asterisk is used visually, ensure the form also communicates what it means.

---

# 14. Validation Errors

Validation errors must be understandable and discoverable.

Good:

```text
Email address
[ invalid value ]

Please enter a valid email address.
```

Avoid:

```text
Invalid!
```

without identifying the affected field or the correction required.

Where appropriate:

```html
<input
  aria-invalid="true"
  aria-describedby="email-error"
/>

<p id="email-error">
  Enter a valid email address.
</p>
```

Do not rely only on red borders.

---

# 15. Form Submission States

Forms should communicate:

- Loading/submitting state.
- Success.
- Failure.
- Validation errors.

When a form is submitting:

- Prevent unintended duplicate submissions.
- Keep the user informed.
- Do not make the interface unusable for keyboard users.
- Do not remove the accessible name of the submit button.

Example:

```vue
<button
  type="submit"
  :disabled="form.processing"
>
  {{ form.processing ? 'Saving…' : 'Save member' }}
</button>
```

---

# 16. Error and Status Messages

Important dynamic messages must be perceivable by assistive technology.

Examples:

- Save succeeded.
- Vote failed.
- Member created.
- Validation failed.
- Network operation failed.
- Results loaded.

Use an appropriate live region where necessary.

Example:

```html
<div
  v-if="message"
  role="status"
  aria-live="polite"
>
  {{ message }}
</div>
```

Use assertive announcements sparingly.

Do not make every UI update an announcement.

---

# 17. Page Structure

Pages should have a logical document structure.

Prefer:

```html
<header>
<nav>
<main>
<section>
<footer>
```

Use headings in a logical hierarchy:

```text
h1
  h2
    h3
```

Do not choose heading levels merely for visual size.

Use CSS for visual styling.

Normally, an application page should have one clear primary heading.

---

# 18. Navigation

Navigation should be understandable and consistent.

Use semantic navigation:

```html
<nav aria-label="Main navigation">
```

When multiple navigation regions exist, provide useful labels where needed:

```html
<nav aria-label="Main navigation">
```

```html
<nav aria-label="Pagination">
```

Do not make navigation dependent on hover.

---

# 19. Tables

Use tables for tabular data.

Provide:

- Appropriate table headers.
- Correct header associations.
- Meaningful captions or surrounding headings where appropriate.
- Responsive behavior that does not destroy comprehension.

Example:

```html
<table>
  <caption>
    Election vote counts
  </caption>

  <thead>
    <tr>
      <th scope="col">Candidate</th>
      <th scope="col">Votes</th>
    </tr>
  </thead>
</table>
```

Do not use tables merely for page layout.

---

# 20. Color and Contrast

Do not communicate information using color alone.

Bad:

```text
Green = Paid
Red = Unpaid
```

Better:

```text
✓ Paid
! Outstanding
```

with color providing additional visual distinction.

Normal text should generally meet WCAG AA contrast requirements:

- 4.5:1 for normal text.
- 3:1 for large text.

UI components and graphical objects have additional non-text contrast requirements.

Do not introduce text colors that are too subtle merely because they look visually minimal.

---

# 21. Focus, Hover and Active States

Interactive elements should have distinguishable states:

```text
Default
Hover
Focus
Active
Disabled
```

Keyboard focus must remain visible.

Do not make `:focus` visually indistinguishable from the default state.

Do not rely on hover as the only way to reveal important information.

---

# 22. Responsive and Zoom Accessibility

UI must remain usable when:

- Viewport width changes.
- Text is enlarged.
- Browser zoom is increased.
- Content becomes longer.
- Tables contain long values.
- Validation messages appear.

Avoid fixed heights that clip important content.

Avoid layouts that require horizontal scrolling for ordinary page content when a responsive alternative is practical.

Do not hide essential information solely at smaller breakpoints.

---

# 23. Motion and Animation

Animations should not interfere with usability.

Avoid unnecessary motion.

Where appropriate, respect:

```css
prefers-reduced-motion
```

Example:

```css
@media (prefers-reduced-motion: reduce) {
  *,
  *::before,
  *::after {
    animation-duration: 0.01ms;
    animation-iteration-count: 1;
    transition-duration: 0.01ms;
    scroll-behavior: auto;
  }
}
```

Do not use animation as the only indication that something changed.

---

# 24. Tooltips

Do not use tooltips as the only source of essential information.

If an icon-only control requires a tooltip, it must still have an accessible name.

For example:

```html
<button
  type="button"
  aria-label="Edit member"
>
  <EditIcon aria-hidden="true" />
</button>
```

The tooltip provides visual assistance; the accessible name provides the semantic name.

---

# 25. Dropdowns and Menus

Use existing accessible menu/select components whenever possible.

Do not implement complex keyboard interactions from scratch unless necessary.

A menu-like component must have predictable:

- Keyboard navigation.
- Focus behavior.
- Open/close behavior.
- Accessible names.
- Escape behavior.

Do not confuse a normal select field with an application menu.

Use native `<select>` where it provides the required behavior.

---

# 26. Tabs

If implementing tabs, use proper tab semantics.

A tab interface generally requires:

```text
Tablist
    ↓
Tab
    ↓
Tabpanel
```

Manage:

- Selected state.
- Keyboard navigation.
- Focus.
- Panel association.

If simple navigation links are sufficient, use links instead of implementing a tab widget.

---

# 27. Search

Search inputs should have an accessible name.

If search results update dynamically, communicate meaningful result changes where appropriate.

Do not make every keystroke trigger a disruptive announcement.

Provide useful empty and error states.

---

# 28. Loading States

Do not communicate loading only through a spinner.

Prefer:

```text
Loading members…
```

where the status needs to be communicated.

For important asynchronous operations, ensure the user can understand:

- What is loading.
- Whether interaction is temporarily unavailable.
- When the operation has completed.
- Whether it failed.

---

# 29. Destructive Actions

Destructive operations should be clearly identified.

Examples:

```text
Delete member
Remove candidate
Reset password
Deactivate account
```

Avoid ambiguous labels such as:

```text
Continue
Proceed
Submit
```

when the action has irreversible consequences.

Use confirmation when the application's business rules require it.

The confirmation dialog itself must be accessible.

---

# 30. Accessibility and Inertia

When navigating with Inertia:

- Ensure page titles are meaningful.
- Preserve predictable focus behavior.
- Ensure dynamic page changes are perceivable.
- Do not rely on a full browser reload for accessibility.
- Do not introduce custom client-side routing behavior unnecessarily.

Use the application's existing Inertia architecture.

---

# 31. Accessibility and Vue

Use Vue for interaction and state, but do not replace semantic HTML with custom abstractions unnecessarily.

Good:

```vue
<button
  type="button"
  @click="open = true"
>
  Filters
</button>
```

Avoid:

```vue
<div
  role="button"
  tabindex="0"
  @click="open = true"
  @keydown.enter="open = true"
>
  Filters
</div>
```

The first implementation is simpler and inherently provides more correct browser behavior.

Use `<script setup lang="ts">` for Vue components in accordance with the project's frontend architecture.

---

# 32. Accessibility Review Checklist

Before completing a UI feature, verify:

```text
[ ] Semantic HTML used
[ ] All interactive controls keyboard accessible
[ ] No mouse-only interaction
[ ] Focus indicators visible
[ ] Focus order is logical
[ ] Dialog focus is managed
[ ] Focus returns appropriately after dialogs
[ ] Buttons have accessible names
[ ] Links have meaningful names
[ ] Images have appropriate alt text
[ ] Decorative icons are hidden from assistive technology
[ ] Form controls have associated labels
[ ] Required fields are communicated
[ ] Validation errors identify affected fields
[ ] Error messages are accessible
[ ] Important status messages are perceivable
[ ] Heading hierarchy is logical
[ ] Navigation landmarks are meaningful
[ ] Tables use proper headers
[ ] Color is not the only means of communication
[ ] Text contrast meets the target
[ ] UI component contrast is sufficient
[ ] UI works at increased zoom
[ ] Content is not clipped
[ ] Motion respects reduced-motion preferences
[ ] Tooltips are not the only source of essential information
[ ] Loading states are understandable
[ ] Destructive actions are clearly identified
```

---

# 33. Accessibility Testing

Where practical, test the interface using:

### Keyboard

Test the complete workflow without a mouse.

```text
Tab
Shift + Tab
Enter
Space
Escape
Arrow keys where appropriate
```

### Browser

Test at different viewport sizes and increased zoom.

### Screen Reader

Where available, verify:

- Page title.
- Headings.
- Landmarks.
- Form labels.
- Buttons.
- Links.
- Dialogs.
- Validation errors.
- Status messages.

### Automated Tools

Use the accessibility tooling already available in the project or development environment.

Automated testing is useful but does not replace manual keyboard and interaction testing.

---

# 34. Accessibility During Code Review

When reviewing UI, ask:

```text
Can I operate this without a mouse?

Can I identify what every control does?

Can I identify every form field?

Can I understand validation errors?

Can I tell when an operation succeeded or failed?

Can I navigate the page with headings and landmarks?

Can I see where keyboard focus is?

Does the UI remain usable when text becomes larger?

Is color being used as the only indication of state?

Did the developer create a custom widget when native HTML would have been better?

Could an existing accessible component have been reused?
```

---

# 35. Definition of Done

A UI feature is not accessibility-complete merely because it passes an automated accessibility scanner.

It should satisfy:

```text
[ ] Semantic structure
[ ] Keyboard operation
[ ] Visible focus
[ ] Accessible names
[ ] Accessible forms
[ ] Accessible errors
[ ] Accessible dynamic status
[ ] Appropriate color contrast
[ ] Responsive/zoom-friendly layout
[ ] Reduced-motion consideration
[ ] Accessible dialogs/menus/widgets
[ ] Existing accessible components reused
[ ] Manual keyboard verification completed
[ ] Automated accessibility checks run where available
```

Accessibility should be considered during design and implementation, not postponed until the final review.
