# Messaging Architecture

## Overview

Messaging is implemented as a first-party Laravel domain.
Laravel Reverb is used only for realtime transport.
REST endpoints remain the source of truth for reads and writes.

The flow is:

1. A room or campaign request is validated.
2. The write is persisted in the database.
3. Moderation/redaction is applied before exposed content is stored.
4. Reverb events are broadcast for live clients.
5. Clients resync on reconnect and every minute as a fallback.

## Core Entities

- `message_rooms`: shared conversation or broadcast containers
- `message_room_memberships`: participants and reply permissions
- `message_messages`: persisted message timeline
- `message_read_states`: per-user read markers
- `message_polls`, `message_poll_options`, `message_poll_votes`: poll support
- `message_campaigns`, `message_campaign_deliveries`: bulk and segment send tracking
- `message_moderation_events`: redaction hits, counters, and escalation context

## Room Types

- `direct`: replyable conversation, usually staff-to-user or user-to-user
- `support`: replyable shared support room
- `segment_broadcast`: one-way broadcast room for a filtered audience
- `system_broadcast`: one-way admin system room

## Visibility Rules

- Admin-created backoffice rooms are shared with admins.
- Support-created backoffice rooms are shared with support and visible to admins.
- User participation still grants direct room access regardless of role-based sharing.

## Delivery Model

- Web clients use session-authenticated routes plus Reverb.
- External clients use Passport-authenticated API routes plus Reverb auth.
- Inbox pages fetch room data from the API layer and subscribe to:
  - `messaging.room.{roomId}`
  - `messaging.user.{userId}.unread`

## Retention

- Messaging retention is configurable in system settings.
- Message bodies, room content, and old poll payloads are pruned.
- Moderation history survives prune operations.
- Emergency force flush uses the same prune action in force mode.
