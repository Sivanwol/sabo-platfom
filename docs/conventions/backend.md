# Backend Conventions

## Controllers and validation

- Controllers remain transport-only.
- Body, query, route, and callback input must pass through Form Requests.
- Validated input is mapped into DTOs before domain handling.

## Logging contract

- Every controller-facing request must produce an entry log and an exit log.
- Every structured log payload must carry `sanitized => true` once request parameters or bindings are redacted.
- API responses should use the unified envelope.

## External integrations

- No controller, model, job, or React component talks directly to PayPlus, Resend, Twilio, S3, PostHog, Sentry, or Debugbar.
- Integrations are always resolved through contracts and adapters.

## Localization

- No hard-coded application copy in platform or back-office screens.
- User-facing text must come from translation files or translation-backed data.

## Performance

- Prevent N+1 queries with deliberate eager loading.
- Use caching for feature toggles and expensive read models.
- Keep SQL visibility enabled with sanitized bindings in every environment.

### Audit Trail Convention

All backoffice mutation actions must be evaluated for audit logging.
See `AGENTS.md` for the decision framework on when to ask about logging.

Tracked entities use `spatie/laravel-activitylog` with the `LogsActivity` trait.
Manual actions use the `activity()` helper. System contexts use `\App\Support\Audit::systemActivity()`.

**Log names** must be `snake_case` plural matching the model's domain category:

| Log name | Model |
|---|---|
| `vehicle_types` | `VehicleType` |
| `business_types` | `BusinessType` |
| `regions` | `Region` |
| `delivery_package_types` | `DeliveryPackageType` |
| `users` | `User` (manual actions only) |

**Access control:** The Audit Trail backoffice section (`AuditTrailResource`) is restricted
to the primary admin role via `shouldRegisterNavigation()` and `canAccess()` gates.

**Error handling:** Manual activity logging must be wrapped in `try/catch` reporting to Sentry.
Never allow a logging failure to roll back the primary action.
