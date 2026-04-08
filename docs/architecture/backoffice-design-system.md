# Back-Office Design System

## Goal

The back office must feel like a single professional product, not default Filament screens with isolated styling patches. The visual system is Hebrew-first, RTL-native, warm, precise, and operational.

## Design Principles

1. Interfaces must read clearly at a glance.
2. Data density is allowed, but hierarchy must stay obvious.
3. Motion should support orientation, not decoration for its own sake.
4. Status, urgency, and interactivity must be visible without relying on copy alone.
5. App-owned UI should extend the same token system as Filament customizations.

## Token Layers

### Brand Tokens

- `--sabo-brand-primary`: warm amber for primary actions and highlights
- `--sabo-brand-primary-strong`: darker amber for hover and active states
- `--sabo-brand-secondary`: deep espresso for headings and strong text
- `--sabo-brand-tertiary`: muted sand for low-emphasis surfaces

### Surface Tokens

- `--sabo-surface-page`: global page background
- `--sabo-surface-panel`: primary panel/card background
- `--sabo-surface-panel-strong`: higher-emphasis surface for tables, forms, and modals
- `--sabo-surface-soft`: low-contrast support surface
- `--sabo-surface-overlay`: overlay surface for drawers and dialogs

### Theme Modes

- Light mode remains the default operational palette.
- Dark mode uses a dedicated token map and may not reuse the light palette with only inverted text.
- Theme switching must update page background, sidebar, topbar, cards, tables, dropdowns, notification drawers, auth shells, and overlays together.
- Filament theme switching is driven by the `html.dark` class, so every back-office override must support both neutral and dark tokens through that selector.
- Reliability rule: dark mode may not place foreground and background colors from the same immediate tone neighborhood on top of each other. Surfaces, borders, helper text, and inactive UI must keep intentional step separation.
- The same reliability rule applies to light mode: bright-on-bright and dark-on-dark combinations are not acceptable even if they technically use different brand hues.
- Auth screens in dark mode must keep form controls visually opposite from the page background. Input shells, autofill states, placeholders, reveal controls, and remembered-state controls must remain readable without relying on browser defaults.

### Text Tokens

- `--sabo-text-strong`
- `--sabo-text-primary`
- `--sabo-text-secondary`
- `--sabo-text-muted`
- `--sabo-text-on-brand`

### Border and Focus Tokens

- `--sabo-border-soft`
- `--sabo-border-default`
- `--sabo-border-strong`
- `--sabo-ring-focus`

### Status Tokens

- Success: emerald
- Warning: amber
- Danger: rose
- Info: sky
- Neutral: stone

Each status token needs:

- background
- border
- text
- subtle elevated variant for badges and pills

### Effect Tokens

- `--sabo-shadow-soft`
- `--sabo-shadow-panel`
- `--sabo-shadow-raised`
- `--sabo-shadow-pressed`
- `--sabo-glow-brand`
- `--sabo-blur-surface`

## Typography

- Primary UI font: `Heebo`
- Secondary support font: `Assistant`
- Headings use tighter tracking and stronger contrast
- Dense data surfaces keep consistent line-height instead of shrinking typography aggressively

### Typography Scale

- Hero/auth title
- page title
- section title
- card title
- body
- compact body
- meta / overline

## Spacing and Radius

- Use a clear 4px-derived rhythm
- Standard card padding should feel generous on desktop and compact on mobile
- Radii:
  - small for controls
  - medium for inputs and badges
  - large for cards and auth containers
  - extra-large for hero/auth shells

## Motion Rules

- Page and card entrances use short fade-and-lift transitions
- Inputs animate border, background, and ring only
- Buttons use hover elevation and subtle press compression
- Decorative glow motion is limited to auth/hero zones
- Respect reduced-motion preferences

## Component Standards

### Buttons

- One dominant primary button per form/action cluster
- Primary actions are centered on auth screens
- Secondary actions use quieter fills or outlines
- Text-link styling should be reserved for tertiary actions only
- Filament internal loading spinners may not remain visible on auth buttons while idle. The back-office auth flow uses the dedicated overlay/inline loading system only when the submit action is actually in flight.

### Inputs

- Input boundaries must remain visible when empty
- Focus states require border change and ring support
- Labels must stay visually separate from placeholders
- Password reveal controls must always be localized
- Browser autofill colors may not override the token system on auth screens. Dark mode must explicitly restyle autofill so text and surface contrast remain stable.

### Footer Signature

- The back-office signature footer is shared across login, dashboard, and resource screens.
- Footer wording must stay consistent across the panel and is rendered through the panel footer hook, not duplicated per page.
- Footer link treatment must remain readable in both light and dark modes.
- Footer copy and separators must use explicit contrast values; decorative amber is not allowed to reduce legibility of legal or attribution text.

### Selects and Multi-Selects

- Multi-select values render as removable chips
- Error, disabled, hover, and focus states mirror text inputs
- Searchable selects must reuse the same control shell

### Badges and Status Pills

- Use semantic colors, not arbitrary color picking
- Roles and statuses should be readable with both color and label

### Tables

- Default back-office tables are warm neutral surfaces with clear row separation
- Headers use quieter contrast than body text, but remain readable
- Sorting controls must have explicit affordances
- Empty states must look deliberate, not like blank whitespace
- Custom JavaScript data grids use TanStack Table
- Dark-mode table headers, toolbars, row hover states, and badges must use dedicated contrast values rather than inheriting the light-mode palette.

### Dropdowns and Notifications

- Dropdown menus must define surface, text, hover, and border contrast in both light and dark modes.
- Notification drawers and empty states must define their own icon container, heading, description, close-button, and card colors.
- White-on-white and dark-on-dark combinations are design-system failures, not acceptable defaults.

### Filters, Tabs, Modals, Drawers

- Filters are compact chips or segmented controls
- Tabs should read as navigation, not buttons
- Modals and drawers must inherit the same panel, border, and shadow tokens

### Wizards

- Stepper states:
  - inactive
  - active
  - complete
  - blocked/error
- Multi-step screens keep sticky action zones and clear progress feedback

### Feature Toggle Preview

- Feature-toggle preview surfaces use a compact two-column desktop layout.
- The audience rail stays narrow on the left and contains summary KPI cards, a chart, and compact breakdown rows.
- The main details area stays on the right and contains the key, description, metrics, and targeting-rule cards.
- Audience visualization for app-owned preview surfaces should use the shared React chart component rather than ad hoc Blade gradients or custom SVG experiments.
- Dark-mode backoffice preview surfaces must use panel-level surface and border contrast, not light cards embedded inside dark screens.

## Filament Customization Boundaries

- Keep Filament as the structural back-office framework
- Override theme, tokens, control styling, table presentation, and auth layout
- Do not rebuild Filament internals when a theme-level customization is enough

## App-Owned JavaScript Standards

- TanStack Query manages server state
- Axios is the shared transport layer
- `date-fns` handles all JavaScript date formatting and parsing
- TanStack Table powers custom back-office data grids
- Wayfinder is the source of truth for app-owned route/action generation
- Icons in app-owned React UI must come from `react-icons`

## Accessibility and RTL

- Every control must work cleanly in RTL
- Focus visibility is mandatory
- Contrast must stay sufficient across empty, hover, focus, error, and disabled states
- Motion must degrade safely under reduced-motion preferences
