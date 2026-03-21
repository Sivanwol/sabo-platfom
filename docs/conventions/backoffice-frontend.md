# Back-Office Frontend Conventions

## Scope

These conventions apply to app-owned back-office frontend code. Filament internals are not rewritten, but custom screens and extensions must follow the same rules.

## Language

- App-owned frontend code defaults to TypeScript.
- New components, helpers, and entrypoints should use `.ts` and `.tsx`.
- Handwritten JavaScript is legacy and should not be extended unless there is a concrete blocker.

## Routing and Requests

- Use Wayfinder-generated route and action objects for app-owned navigation and request targets where possible.
- Do not hardcode app-owned route strings in new back-office React code.
- Use the shared Axios client and request helper for network calls.

## Server State

- TanStack Query is the default server-state layer.
- Query keys must be explicit and stable.
- Mutations should invalidate only the affected query families.

## Data Tables

- Custom JavaScript data grids use TanStack Table.
- Sorting, filtering, and empty states are part of the component contract, not optional extras.
- Use semantic badge/status styling inside cells rather than ad hoc colors.

## Dates

- Use `date-fns` for all JavaScript date formatting, parsing, and relative time output.
- Do not mix manual date formatting, `Intl` shortcuts, and alternative date libraries inside app-owned back-office code.

## Icons

- Use `react-icons` for app-owned React icons unless the user explicitly asks for another source.
- Do not create custom inline SVG icons for normal UI work.

## Visual Rules

- Prefer token-backed classes over one-off visual values.
- Primary actions should feel unambiguous.
- Inputs must stay visible when empty.
- Empty states need icon, title, and explanation.

## Motion

- Motion should be restrained and informative.
- Avoid long-running animations in dense operational screens.
- Respect reduced-motion preferences.
