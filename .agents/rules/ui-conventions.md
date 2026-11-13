# Frontend UI & Component Conventions

This repo is stock Jetstream + Tailwind (no PrimeVue, no CSS-variable theme, no helper layer). Match the existing pages rather than importing conventions from other projects.

## 1. Component Resolution & Hierarchy

- **First priority (`resources/js/Components`)**: `PrimaryButton`, `SecondaryButton`, `DangerButton`, `TextInput`, `InputLabel`, `InputError`, `Checkbox`, `Modal`, `ConfirmationModal`, `DialogModal`, `ActionMessage`, `ActionSection`, `FormSection`, `SectionBorder`, `SectionTitle`, `Banner`, `Dropdown`, `DropdownLink`, `NavLink`, `ResponsiveNavLink`, `ApplicationLogo`, `ApplicationMark`, `AuthenticationCard`, `AuthenticationCardLogo`, `Candidate`, `Welcome`, and `Icons/Icon.vue`.
- **Import style**: pages import relatively (`../../Components/PrimaryButton.vue`, `../../Layouts/AppLayout.vue`). `vite.config.js` declares no `@` alias even though `jsconfig.json` does, so prefer relative paths.
- **Buttons**: there is no `BaseButton`, no `size` prop, and no `outline` prop. `PrimaryButton`/`SecondaryButton`/`DangerButton` are the stock Jetstream buttons (`px-4 py-2`, `text-xs`, uppercase) with gray/indigo styling. Do not add `size="xs"` or `!px-*` overrides — they have no effect.
- **Modals**: `Modal.vue` is the stock Jetstream modal with `show`, `maxWidth`, `closeable` props and a single default slot; it emits `close`, closes on `Escape`, and locks body scroll. It has **no `#header`/`#footer` slots**. Use `ConfirmationModal` for destructive confirmations and `DialogModal` where already used.
- **Selects / date pickers**: PrimeVue is not installed. Use native form elements styled with Tailwind, or the existing `TextInput`. Election start/end dates use `vue-tailwind-datepicker` (`VueTailwindDatepicker` in `Elections/Index.vue` and `Elections/Show.vue`).
- **Icons**: `<Icon type="edit" class="h-3.5 w-3.5" />` from `resources/js/Components/Icons/Icon.vue`. Supported types are the component names registered there (`dashboard`, `settings`, `people`, `certificate`, `money`, `event`, `add`, `edit`, `delete`, `key`, `image`, `bar-chart`, `stats-chart`, `pie-chart`, `menu`, `chevron-circle-back`, `chevron-circle-forward`).

## 2. Page Layout

- Pages use `AppLayout` (`resources/js/Layouts/AppLayout.vue`) with a `#header` slot and content in the default slot.
- The established content shell is `<div class="max-w-7xl mx-auto sm:px-6 lg:px-8">` (see `Dashboard.vue`, `Members/Index.vue`). Keep new pages consistent with the surrounding page rather than removing width constraints.
- `AppLayout` is always imported relatively; there is no `AuthenticatedLayout.vue` in this repo.

## 3. Theme Color Tokens

- There are no `primary-*` or `surface-*` Tailwind tokens. Use the existing `gray-*` and `indigo-*` classes (`bg-gray-100`, `text-gray-800`, `bg-indigo-600`).
- Some legacy UI (e.g. `Result.vue`) uses `lime-*` accents; don't refactor unrelated colors.
- Dark mode is not configured as a first-class theme. A handful of Flowbite-copied classes in `Members/Index.vue` use `dark:`; treat those as incidental.

## 4. Dates & Times

- There is no `@/helpers` module and no `formatDate`/`formatDateTime` functions. Do not import them.
- Election dates are formatted server-side in `App\Support\ElectionTrait` with `isoFormat('lll')` and passed to Inertia as strings (`start`, `end`). Follow that pattern for server-rendered dates.
- `dayjs` is installed but currently unused; if you need client-side formatting, use it deliberately rather than adding another library.
- Never render raw ISO strings from the API; format them before passing to the page.

## 5. Inertia Forms & Navigation

- Use `useForm` from `@inertiajs/vue3` and call `form.post` / `form.patch` / `form.delete` / `router.get` directly. There are no visit-option helpers (`modalSubmitOptions`, `tableActionOptions`, etc.) — do not reference them.
- Validation errors come from `form.errors` and render through `InputError`. Use `onSuccess`/`onError` callbacks.
- Flash messages are shared as the `notification` prop (`success`, `warning`, `danger`, `info`) by `HandleInertiaRequests`, not as `flash`. Pages show feedback with SweetAlert2 (`Swal.fire(...)`), usually inside `onSuccess`.
- Preserve scroll/state only where the existing page already does; there is no mandatory partial-reload triad in this app.

## 6. TypeScript & Build Verification

- Pages use `<script setup lang="ts">`, but `tsconfig.json` is empty and `vue-tsc` is not installed. There is **no `npm run tsc` script**.
- Use local interfaces/classes from `resources/js/types.ts` (e.g. `cElection`, `cPosition`, `cMember`, `cNotification`); extend that file if needed.
- Verify frontend changes with `npm run build` (Vite). That is the only configured frontend gate.
