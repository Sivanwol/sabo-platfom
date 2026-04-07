# Audit Trail Convention

`AGENTS.md` is the normative source for audit-trail requirements in this repository.
This document is the companion explainer for humans.

## Purpose

- Make backoffice mutations traceable.
- Separate human-caused changes from system-caused changes.
- Give admins an investigation surface for "who changed this" and "what did this operator affect."
- Support operational review without turning application logs into the source of truth.

## Decision Tree

Ask whether the work:

- adds a new backoffice feature
- mutates persisted state
- changes users, permissions, settings, or business data
- introduces a managed entity or resource
- runs from a queue, event listener, command, cron, or other system context
- opens a sensitive read/open/view flow where access itself matters

If any answer is yes, audit-trail scope must be considered explicitly.

## Proactive Question Policy

When the scope is not already specified, ask:

- Should this feature create audit-trail entries?
- Which actions in this feature must be logged?
- Should CRUD on this entity be automatically tracked?
- Should this background mutation be logged as a system activity?
- Should this sensitive read/open action also be tracked?

## Scope Rules For New Features

Use this checklist when a feature is introduced:

- Does it mutate persisted state?
- Does it affect users or business data?
- Does it change permissions, access, or settings?
- Does it introduce a managed entity or Filament resource?
- Does it run asynchronously?
- Does it need model-level CRUD logging, manual action logging, system logging, selective read logging, or no logging?

## What Usually Must Be Logged

- bans, freezes, unfreezes, deletes
- role changes and permission changes
- feature-toggle changes
- invitations
- impersonation
- backoffice-managed configuration CRUD
- imports and bulk admin operations

## What Usually Does Not Need Logging

- cache refreshes
- formatting-only work
- internal recalculations with no business significance
- low-value technical background operations that do not change managed state

## Implementation Patterns

### Model-level logging

- Use `LogsActivity` and `getActivitylogOptions()`.
- Track the managed attributes, not random unrelated columns.
- Register the model in `ResolveEntityUrlAction::RESOURCE_MAP` when the entity has a Filament resource.

### Manual action logging

- Log only after the main mutation succeeds.
- Set a stable `log_name` and `event`.
- Use `performedOn()` for the affected entity and `causer()` for the acting user.
- Put investigative context in `withProperties()` only when it adds value.
- Catch and report logging failures without rolling back the primary action.

### System logging

- Use `\App\Support\Audit::systemActivity(...)`.
- Use one of `queue`, `cron`, `event`, `job`, or `system` as the source.
- Keep system event naming aligned with the equivalent human mutation when possible.

## Investigation UI Expectations

The backoffice audit-trail screen is admin-only and should support:

- actor-based investigation
- affected-entity investigation
- source separation between human and system activity
- category, event, entity ID, and date-range filtering
- direct links to related resources when available
- watch alerts for specific affected entities

## Codebase Examples

- User bans, freezes, and unfreezes should be logged manually.
- `VehicleType`, `BusinessType`, `Region`, and `DeliveryPackageType` CRUD can use model-level logging.
- Feature-toggle changes should be logged because they change platform behavior.
- Invitation flows and bulk imports should be evaluated explicitly for audit coverage.
- Impersonation and similar privileged access flows may justify selective read/open logging.
