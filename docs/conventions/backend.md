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
