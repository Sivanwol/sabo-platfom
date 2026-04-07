# Architecture Overview

This application is organized around explicit transport, domain, integration, persistence, and observability boundaries.

## Surfaces

- Platform: Laravel + Inertia + React + Tailwind.
- Back office: Filament panel mounted at `/backoffice`.

## Request chain

1. Routes resolve to thin controllers.
2. Form Requests validate transport input.
3. DTOs normalize body/query payloads.
4. Domain services/actions execute business logic.
5. Provider-backed integration adapters call external systems.
6. Unified API responses return `status`, `message`, `data`, optional `errors`, `meta`, and gated `debug`.

## Source of truth

- Finite domain states are represented by enums.
- Feature toggle keys are code-defined and database-managed only at runtime.
- External systems are accessed through contracts registered in `IntegrationServiceProvider`.

## Observability

- Every API request emits entry and exit logs.
- SQL queries are logged through a dedicated `sql` channel with sanitized bindings.
- Audit records are stored in `entity_audit_logs`.
- Telescope is restricted to admin/support users.
- Debugbar is disabled for API responses and can be enabled in production only behind an env flag plus admin/support access.

## Core persistence

- `users` stores platform, support, and admin users with UUID keys.
- `user_profiles`, `registration_invitations`, `user_subscriptions`, `feature_toggles`, `feature_toggle_targets`, `api_keys`, and `entity_audit_logs` provide the initial application foundation.
- Spatie Permission manages role assignment and permission caching.

### Audit Trail

The system maintains an immutable audit trail using `spatie/laravel-activitylog`.
All records are stored in the `activity_log` PostgreSQL table with JSONB properties.

**Access:** Restricted to the primary admin role via Filament resource gates.

**Automatic logging:** Models with the `LogsActivity` trait (`VehicleType`, `BusinessType`,
`Region`, `DeliveryPackageType`) log all configured attribute mutations with old/new diffs
stored in `properties`.

**Manual logging:** Action classes (`BanUserAction`, `FreezeUserAction`, `UnfreezeUserAction`)
call `activity()` directly after successful mutations, including contextual properties.

**System logging:** Queue jobs and event listeners use `\App\Support\Audit::systemActivity($source)`
to include a `system_source` property (`queue`, `cron`, `event`, `job`, `system`) when no
authenticated user is present.

**Backoffice UI:** The `AuditTrailResource` provides search, category/event filters,
date range filtering, a diff view showing attribute changes, and clickable deep-links
to affected entity records via `ResolveEntityUrlAction`.

**Retention:** Configurable via `ACTIVITYLOG_RETENTION_DAYS` env variable.
Use `php artisan activitylog:clean` for manual pruning.
