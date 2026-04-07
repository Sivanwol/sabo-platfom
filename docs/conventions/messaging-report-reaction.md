# Messaging Report Reaction

## Purpose

The report-reaction policy governs sensitive-content handling inside messaging.
It is designed to redact risky content before it is shown back to clients while still preserving an internal moderation trail.

## Default Detection

The current implementation detects:

- phone numbers
- email addresses
- payment-card-like values with Luhn validation

Additional patterns can be added by extending `ApplyMessageModerationAction`.

## Storage Rules

- Exposed message content stores the sanitized body only.
- Raw moderation matches are recorded as `message_moderation_events`.
- Each event stores:
  - the match type
  - a shortened preview
  - a hash of the matched value
  - escalation context

## Escalation

System settings control:

- rolling reaction window in minutes
- per-pattern enablement
- per-pattern threshold
- per-pattern escalation action

Supported escalation actions:

- `warning`
- `freeze`
- `ban`

## Operational Notes

- Card matches are evaluated before phone matches to avoid downgrading card-like strings into phone redactions.
- Automatic freeze and ban flows reuse the existing restriction actions where possible.
- Backoffice investigations should use both:
  - the room timeline
  - the audit trail category `messaging`
