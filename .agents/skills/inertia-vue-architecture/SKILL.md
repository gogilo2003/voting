---
name: inertia-vue-architecture
description: Frontend architecture, conventions, component reuse, and layout guidelines for Vue 3 + Inertia.js in the voting app.
---

# Inertia + Vue Architecture Skill

## Purpose

This skill defines the frontend architecture for the Laravel + Inertia + Vue 3 application.

The frontend uses:

- Vue 3
- Composition API
- `<script setup lang="ts">`
- TypeScript
- Inertia.js
- Tailwind CSS
- Existing reusable components in `resources/js/Components`
- Native HTML controls styled with Tailwind (no PrimeVue is installed)
- Shared types in `resources/js/types.ts`

The primary objective is to build pages that are consistent, reusable, type-safe and naturally integrated with the Laravel/Inertia backend.

---

## 1. Core Frontend Principle

Before creating new frontend code:

1. Inspect the existing application.
2. Find an existing page with similar functionality.
3. Find an existing component that can perform the required UI task.
4. Reuse the existing layout.
5. Reuse existing types in `resources/js/types.ts`.
6. Only create a new component when reuse is genuinely inappropriate.
7. Use native elements/Tailwind only when an existing application component is not sufficient.

Do not treat every page as an opportunity to invent a new UI pattern.

---

## 2. Authenticated Pages MUST Use AppLayout

Every authenticated application page must use the existing:

```text
resources/js/Layouts/AppLayout.vue
```

as its layout.

Do not create another authenticated layout unless explicitly requested.

Typical page structure:

```vue
<script setup lang="ts">
import AppLayout from "../../Layouts/AppLayout.vue";
</script>

<template>
    <AppLayout title="Members">
        <!-- Page content -->
    </AppLayout>
</template>
```

`AppLayout` is the application's primary authenticated application shell.

It is responsible for common authenticated-page concerns such as:

- The `Banner` flash message.
- The `Navbar` (navigation, user menu).
- The page header slot.
- Main content area.
- Shared authenticated UI.

Do not duplicate these concerns inside individual pages.

---

## 3. Never Recreate the Authenticated Shell

Do NOT create page-level implementations of:

- Sidebar.
- Top navigation.
- User navigation.
- Application header.
- Global authenticated navigation.
- Main authenticated shell.
- Global breadcrumbs if already provided by the layout.
- Global notification infrastructure if already provided by the layout.

If the requirement appears to need a layout change, modify or extend `AppLayout.vue` rather than duplicating the layout inside a page.

---

## 4. Page vs Component Responsibility

A page represents a route-level feature.

A component represents reusable UI or a reusable interaction.

Example:

```text
resources/js/
├── Layouts/
│   └── AppLayout.vue
├── Pages/
│   ├── Dashboard.vue
│   ├── Elections/
│   │   ├── Index.vue
│   │   └── Show.vue
│   └── Members/
│       └── Index.vue
└── Components/
    ├── PrimaryButton.vue
    ├── SecondaryButton.vue
    ├── TextInput.vue
    ├── Modal.vue
    ├── Banner.vue
    └── ...
```

Pages should coordinate feature-specific UI.

Reusable UI should live in `Components`.

---

## 5. Component Resolution Hierarchy

When implementing UI, use this resolution order:

### Level 1 — Existing application components

First inspect:

```text
resources/js/Components/
```

Use an existing component whenever it provides the required behavior.

Examples include:

```text
PrimaryButton
SecondaryButton
DangerButton
TextInput
InputLabel
InputError
Checkbox
Modal
ConfirmationModal
DialogModal
ActionMessage
ActionSection
FormSection
SectionBorder
SectionTitle
Banner
Dropdown / DropdownLink
NavLink / ResponsiveNavLink
ApplicationLogo / ApplicationMark
AuthenticationCard / AuthenticationCardLogo
Candidate
Welcome
Icons/Icon
```

Do not reference `StatusBadge`, `FeeStatCard`, `ActionCard`, `ListItem`, `Paginator`, or `BaseButton` — they do not exist in this repo.

### Level 2 — Existing feature patterns

There are no `Pages/*/Components/` subdirectories. Inspect the closest existing page for a similar pattern (`Elections/Index.vue`, `Elections/Show.vue`, `Members/Index.vue`, `Dashboard.vue`) and reuse its markup/flow.

### Level 3 — Create a new application component

Create a new Vue component only when:

- No suitable existing component exists.
- The component represents a reusable UI pattern.
- Creating it improves consistency or reduces duplication.

Do not create a global component for something meaningful only to one page.

### Level 4 — Native elements + Tailwind

There is no PrimeVue dependency. When no existing component fits, use native HTML (`<select>`, `<input>`, `<button>`) styled with Tailwind classes consistent with the surrounding page.

---

## 6. Component Duplication Is Forbidden

Before creating a component such as:

```text
CustomSelect.vue
CustomModal.vue
CustomButton.vue
CustomTable.vue
CustomDatePicker.vue
```

search the application for an existing implementation.

First determine whether the existing component can be:

- Configured through props.
- Extended.
- Composed.
- Styled appropriately.
- Improved without breaking existing consumers.

---

## 7. Vue Style

All new Vue components must use:

```vue
<script setup lang="ts">
```

Use Vue 3 Composition API.

Do not introduce Options API into new code.

Prefer TypeScript interfaces/types for component contracts.

Example:

```vue
<script setup lang="ts">
interface Member {
    id: number;
    name: string;
    phone: string;
}

interface Props {
    member: Member;
    disabled?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
    disabled: false,
});
</script>
```

Avoid `any` unless there is no practical alternative.

---

## 8. Page Components

Pages should primarily:

- Receive Inertia props.
- Coordinate feature components.
- Manage page-local UI state.
- Submit forms/actions through Inertia.
- Display server-provided data.
- Compose reusable components.

Avoid putting large reusable UI structures directly into pages.

---

## 9. Inertia Is the Default Communication Mechanism

This is an Inertia application.

Do not automatically use:

```ts
fetch();
axios();
```

for ordinary application interactions.

Prefer Inertia navigation and forms.

Use the application's established Inertia patterns, such as:

```ts
router.visit(...)
router.get(...)
router.post(...)
router.put(...)
router.patch(...)
router.delete(...)
```

Do not create JSON API endpoints merely because Vue can call them.

---

## 10. Server-Driven Page Architecture

The preferred architecture is:

```text
Laravel Route
      ↓
Laravel Controller
      ↓
Form Request / Eloquent + ElectionTrait
      ↓
Inertia::render()
      ↓
Vue Page
      ↓
Reusable Components
```

The frontend should not unnecessarily reconstruct server-side application state that Laravel already owns.

If Laravel already provides data through Inertia props, consume those props rather than making another request for the same data.

---

## 11. Inertia Props

Use explicit TypeScript types for important Inertia props, reusing `resources/js/types.ts` (`cElection`, `cPosition`, `cMember`, `cNotification`).

Prefer:

```ts
import { cElection } from "../../types";

interface Props {
    elections: cElection[];
    notification: object;
}

const props = defineProps<Props>();
```

When backend changes alter an Inertia prop contract, update the corresponding frontend types.

---

## 12. Shared Page Data

Use Inertia shared props for genuinely global information.

Examples:

- Authenticated user.
- Permissions.
- Flash messages.
- Application configuration.
- Global navigation data.

Do not pass the same global data manually through every controller/page.

---

## 13. Forms

Use Inertia forms for normal CRUD operations.

The normal flow is:

```text
User input
    ↓
Vue form
    ↓
Inertia request
    ↓
Laravel FormRequest
    ↓
Controller / Model
    ↓
Database
    ↓
Redirect / validation errors
    ↓
Vue
```

Do not duplicate Laravel validation rules in Vue as the authoritative source.

Client-side validation may improve UX, but Laravel remains authoritative.

---

## 14. Error Handling

Use Laravel/Inertia validation errors through the application's established form mechanism.

Do not manually create a second validation/error protocol unless explicitly required.

Prefer existing components such as:

```text
InputError
```

when applicable.

---

## 15. Tables and Data Lists

Before creating a custom table:

1. Search `resources/js/Components`.
2. Inspect the existing table pages (`Members/Index.vue`, `Elections/Index.vue`, `Elections/Show.vue`).
3. Reuse the existing markup/pagination pattern (`members.links`).
4. There is no PrimeVue `DataTable`; do not add it.

Do not implement multiple competing table systems.

---

## 16. Select Inputs

There is no PrimeVue and no existing select component. Use a native `<select>` styled with Tailwind classes consistent with `TextInput`, or `TextInput` itself for free text. If a reusable select is needed, create one component and reuse it.

---

## 17. Date & Calendar Pickers

Use the installed `vue-tailwind-datepicker` for date/date-range selection:

```vue
import VueTailwindDatepicker from 'vue-tailwind-datepicker'
```

It is already used in `Elections/Index.vue` and `Elections/Show.vue`. There is no PrimeVue `Calendar`; do not import it. Avoid native `<input type="date">` where the datepicker is the established pattern.

---

## 18. Buttons and Actions

Before creating a button, check:

```text
PrimaryButton
SecondaryButton
DangerButton
```

Use the appropriate existing component.

Do not recreate button styling with arbitrary Tailwind classes when an existing button component provides the required behavior.

---

## 19. Modals and Dialogs

Use the existing application modal:

```text
resources/js/Components/Modal.vue
```

- **API**: `show` (Boolean), `maxWidth` (`sm`–`7xl`), `closeable` (Boolean). Emits `close`, closes on `Escape` when `closeable`, and locks body scroll while open.
- **No header/footer slots**: `Modal.vue` has a single default slot. It is stock Jetstream — there is no floating pill header, theme integration, or `#footer` slot. Do not write `<template #header>` against it.
- **Titled/confirmation dialogs**: use `ConfirmationModal.vue` (or `DialogModal.vue`), which wrap `Modal` and expose `#title`, `#content`, and `#footer` slots.
- **No PrimeVue**: `primevue/dialog` is not installed. Do not import it.

Example:

```vue
<ConfirmationModal :show="showModal" @close="showModal = false">
    <template #title>Delete member</template>
    <template #content>This action cannot be undone.</template>
    <template #footer>
        <SecondaryButton @click="showModal = false">Cancel</SecondaryButton>
        <DangerButton class="ml-2" @click="destroy">Delete</DangerButton>
    </template>
</ConfirmationModal>
```

---

## 20. Icons

Use the existing application icon abstraction:

```text
resources/js/Components/Icons/Icon.vue
```

Pass the icon name via `type` (`<Icon type="edit" />`) and style with Tailwind classes. The supported set is defined inside `Icon.vue`. Do not introduce another icon library.

---

## 21. Styling

Follow the application's existing Tailwind conventions.

Use the established `gray-*` and `indigo-*` classes (e.g. `bg-gray-100`, `text-gray-800`, `bg-indigo-600`). There are no `primary-*`/`surface-*` tokens.

Follow `ui-conventions.md` as the authoritative source for detailed styling conventions.

---

## 22. Page Width

The established page shell is:

```html
<div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
```

used inside `AppLayout` (see `Dashboard.vue`, `Members/Index.vue`). Keep that pattern for new top-level pages.

Bounded widths are also appropriate for dialogs and focused panels.

---

## 23. Date and Time Display

Never display raw timestamps directly to users.

Do not render:

```text
2026-01-04T21:00:00.000000Z
2026-01-04 21:00:00
```

There is no `@/helpers` date module. Election dates are formatted server-side in `ElectionTrait` via `isoFormat('lll')` and sent as strings (`start`, `end`). Follow that pattern; if a new client-side format is needed, use the installed `dayjs` deliberately.

Handle null and invalid dates gracefully.

Follow `ui-conventions.md` for exact formatting conventions.

---

## 24. Composables

Create a composable when logic is:

- Reusable between components.
- Stateful.
- Complex enough to deserve isolation.
- Closely related to a frontend concern rather than a server-side business rule.

Do not move business logic into composables simply because it is easier to write there.

Business rules that belong to Laravel should remain on the backend.

---

## 25. Frontend Business Logic Boundary

Vue may handle:

- UI state.
- Form state.
- Presentation logic.
- Interaction state.
- Client-side filtering for already-loaded data.
- Temporary UI calculations.

Laravel should remain authoritative for:

- Permissions / `is_admin`.
- Election windows (`start_at`/`end_at`).
- Duplicate-vote prevention.
- Vote counts and turnout.
- Candidate/position election scoping.
- Database consistency.
- Other domain rules.

Never rely on Vue alone to enforce a business rule.

---

## 26. Component Extraction Rule

Do not extract every HTML fragment into a component.

Extract a component when at least one of the following is true:

- It is reused.
- It has meaningful independent behavior.
- It has a clear domain/UI responsibility.
- It significantly improves page readability.
- It is likely to become reusable.

Prefer cohesive components over excessive fragmentation.

---

## 27. Page Organization

Use feature-oriented page organization.

Example:

```text
resources/js/Pages/
├── Dashboard.vue
├── Result.vue
├── Elections/
│   ├── Index.vue
│   └── Show.vue
├── Members/
│   └── Index.vue
├── Candidates/
│   └── Index.vue
├── Positions/
│   └── Index.vue
└── Profile/
    └── Show.vue
```

There are no `Pages/*/Components/` subdirectories. Keep reusable UI in `resources/js/Components`, and feature-specific markup in the page that uses it.

---

## 28. Before Creating a Page

Before creating a new page:

1. Find the Laravel route.
2. Find the controller action.
3. Determine the Inertia page name.
4. Inspect similar existing pages.
5. Identify `AppLayout`.
6. Identify reusable components.
7. Identify the Inertia props.
8. Determine whether the feature needs new components.
9. Implement using the existing architecture.

Do not design the Vue page independently of the Laravel/Inertia contract.

---

## 29. Before Creating a Component

Before creating a component:

1. Search `resources/js/Components`.
2. Search for similar usage across the application.
3. Determine whether an existing component can be extended.
4. Only then create a new component.
5. Use native elements + Tailwind only if no suitable application component exists.

This rule is mandatory.

---

## 30. Avoid Unnecessary API Endpoints

Do not create a Laravel JSON endpoint simply because a component needs data.

First ask:

> Can this interaction be handled naturally through Inertia?

If yes, use Inertia.

Use a JSON endpoint only when there is a real architectural requirement for an API-style interaction.

Examples where JSON may be appropriate:

- Autocomplete against a very large dataset.
- Polling or live data.
- Third-party API proxying.
- Specialized asynchronous widgets.
- External consumers.
- Data that should not trigger an Inertia page navigation.

---

## 31. Backend/Frontend Contract

When implementing a feature spanning Laravel and Vue, treat the Inertia prop structure as an explicit contract.

The flow is:

```text
Laravel
    ↓
Inertia Props
    ↓
TypeScript Page Props
    ↓
Components
```

If the backend contract changes, update the corresponding frontend types and consumers deliberately.

Do not silently adapt around backend inconsistencies in Vue.

---

## 32. Anti-Patterns

Do NOT:

- Create a second authenticated layout.
- Duplicate navigation or sidebar structures.
- Create a component that already exists in `resources/js/Components`.
- Add PrimeVue or another UI framework for a component the app already has.
- Create JSON endpoints for ordinary Inertia interactions.
- Use Axios/fetch when Inertia already provides the required interaction.
- Put domain business rules (vote duplication, election windows, admin checks) in Vue.
- Use `any` as a substitute for understanding Inertia props.
- Hardcode colors outside the existing `gray`/`indigo` palette.
- Add `size`/`outline` props to stock Jetstream buttons.
- Create tiny components that provide no reusable or semantic value.

---

## 33. Inertia Form Submission & Reloads

There is no visit-option helper layer (`@/helpers`) and no mandatory partial-reload triad in this app.

- Call `form.post` / `form.patch` / `form.delete` directly.
- Use `preserveScroll`/`preserveState` only where the existing page already relies on them.
- Flash data arrives as the `notification` prop (`success`, `warning`, `danger`, `info`), not `flash`.
- If you add a partial reload, include the props the page actually needs; do not invent a `notification`/`errors`/`flash` triad.

---

## 34. Backend Controller Data Loading

Inertia props should contain only what the page renders. Existing controllers eager-load the relations they use (e.g. `positions.candidates` scoped to the election). Follow that pattern; lazy closures are optional and are not used in this repo.

```php
return Inertia::render('Elections/Show', [
    'election' => $this->mapElection($election),
    'positions' => $positions->map(fn ($item) => $this->mapPosition($item)),
    'members' => Member::where('is_admin', 0)->get()->map(fn ($item) => $this->mapMember($item)),
]);
```

---

## 35. Decision Rule

When uncertain, use this order:

1. Existing `AppLayout`.
2. Existing page pattern.
3. Existing `resources/js/Components`.
4. Existing `resources/js/types.ts` type.
5. Native element + Tailwind.
6. New reusable application component.
7. New architecture only when explicitly justified.

The default assumption should always be:

> Reuse before creating.
>
> Inertia before JSON.
>
> Existing architecture before new architecture.
>
> Server-side business rules before client-side duplication.

---

## 36. TypeScript Verification

There is no `npm run tsc` script and `vue-tsc` is not installed. `tsconfig.json` is empty, so there is no authoritative type-check gate.

- Write accurate prop contracts using `resources/js/types.ts` and obvious inline interfaces.
- Do not suppress errors with `// @ts-ignore` or blanket `as any`; keep types aligned with the backend props deliberately.
- Verify frontend changes with:

```bash
npm run build
```

`npm run build` runs Vite only. Do not claim a TypeScript check passed — none exists.

