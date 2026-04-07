<?php

namespace App\Actions\Messaging;

use App\Actions\Users\BanUserAction;
use App\Actions\Users\FreezeUserAction;
use App\Enums\BanType;
use App\Enums\FreezeDuration;
use App\Enums\MessageKind;
use App\Enums\MessageModerationEscalationAction;
use App\Enums\UserStatus;
use App\Events\MessageCreated;
use App\Events\PollUpdated;
use App\Events\UnreadCountUpdated;
use App\Models\MessageMessage;
use App\Models\MessageModerationEvent;
use App\Models\MessagePoll;
use App\Models\MessagePollOption;
use App\Models\MessageRoom;
use App\Models\MessageRoomMembership;
use App\Models\User;
use App\Notifications\MessageRoomNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

class SendMessageAction
{
    public function __construct(
        private readonly ApplyMessageModerationAction $applyMessageModerationAction,
        private readonly AuthorizeMessageRoomAccessAction $authorizeMessageRoomAccessAction,
        private readonly MarkRoomReadAction $markRoomReadAction,
        private readonly FreezeUserAction $freezeUserAction,
        private readonly BanUserAction $banUserAction,
    ) {}

    public function execute(MessageRoom $room, User $actor, array $payload): MessageMessage
    {
        $kind = $payload['kind'] instanceof MessageKind
            ? $payload['kind']
            : MessageKind::from((string) ($payload['kind'] ?? MessageKind::Plain->value));

        if (! $this->authorizeMessageRoomAccessAction->execute($room, $actor)) {
            throw new AuthorizationException;
        }

        if (! $room->allowsReplies() && ! $actor->isStaff()) {
            throw new AuthorizationException;
        }

        $moderation = $this->applyMessageModerationAction->execute((string) ($payload['body'] ?? ''), $actor);

        $message = DB::transaction(function () use ($room, $actor, $payload, $moderation, $kind): MessageMessage {
            MessageRoomMembership::query()->firstOrCreate(
                [
                    'room_id' => $room->getKey(),
                    'user_id' => $actor->getKey(),
                ],
                [
                    'is_staff' => $actor->isStaff(),
                    'can_reply' => true,
                    'is_initiator' => false,
                    'joined_at' => now(),
                ],
            );

            $message = MessageMessage::query()->create([
                'room_id' => $room->getKey(),
                'sender_user_id' => $actor->getKey(),
                'kind' => $kind,
                'source' => $payload['source'] ?? ($actor->isStaff() ? 'backoffice' : 'platform'),
                'body' => $moderation['body'],
                'is_redacted' => $moderation['is_redacted'],
                'metadata' => $payload['metadata'] ?? null,
                'moderation_summary' => $moderation['summary'],
            ]);

            foreach ($moderation['hits'] as $hit) {
                MessageModerationEvent::query()->create([
                    'room_id' => $room->getKey(),
                    'message_id' => $message->getKey(),
                    'actor_user_id' => $actor->getKey(),
                    'affected_user_id' => $actor->getKey(),
                    'match_type' => $hit['match_type'],
                    'matched_value_preview' => $hit['matched_value_preview'],
                    'matched_value_hash' => $hit['matched_value_hash'],
                    'occurrences' => $hit['occurrences'],
                    'escalation_action' => $hit['escalation_action'],
                    'happened_at' => now(),
                    'context' => [
                        'room_id' => $room->getKey(),
                        'message_kind' => $message->kind?->value,
                    ],
                ]);
            }

            $room->forceFill([
                'opening_message_excerpt' => $room->opening_message_excerpt ?: (string) str((string) $moderation['body'])->limit(100),
                'latest_message_at' => $message->created_at,
            ])->save();

            if ($kind === MessageKind::Poll) {
                $poll = MessagePoll::query()->create([
                    'room_id' => $room->getKey(),
                    'message_id' => $message->getKey(),
                    'type' => $payload['poll']['type'],
                    'question' => $payload['poll']['question'],
                    'settings' => $payload['poll']['settings'] ?? null,
                    'closes_at' => $payload['poll']['closes_at'] ?? null,
                ]);

                foreach ($payload['poll']['options'] ?? [] as $index => $option) {
                    MessagePollOption::query()->create([
                        'poll_id' => $poll->getKey(),
                        'label' => $option['label'],
                        'sort_order' => $index,
                    ]);
                }
            }

            return $message;
        });

        $this->markRoomReadAction->execute($room, $actor, $message->getKey());
        $this->applyEscalationActions($actor, $moderation['summary']['escalations'] ?? []);
        $this->notifyRecipients($room, $message, $actor);
        MessageCreated::dispatch($room, $message);

        try {
            activity()
                ->useLogName('messaging')
                ->causer($actor)
                ->performedOn($room)
                ->withProperties([
                    'message_id' => $message->getKey(),
                    'room_type' => $room->type?->value,
                    'message_kind' => $message->kind?->value,
                    'is_redacted' => $message->is_redacted,
                ])
                ->event($actor->isStaff() ? 'staff_message_sent' : 'user_replied')
                ->log('messaging.message_sent');
        } catch (\Throwable $exception) {
            report($exception);
        }

        if ($message->kind === MessageKind::Poll && $message->poll !== null) {
            PollUpdated::dispatch($message->poll);
        }

        return $message->load(['sender', 'poll.options', 'room']);
    }

    /**
     * @param  array<string, string>  $escalations
     */
    private function applyEscalationActions(User $actor, array $escalations): void
    {
        $highestAction = collect($escalations)
            ->map(fn (string $action): ?MessageModerationEscalationAction => MessageModerationEscalationAction::tryFrom($action))
            ->filter()
            ->sortByDesc(fn (MessageModerationEscalationAction $action): int => match ($action) {
                MessageModerationEscalationAction::Ban => 3,
                MessageModerationEscalationAction::Freeze => 2,
                MessageModerationEscalationAction::Warning => 1,
            })
            ->first();

        if ($highestAction === null || $highestAction === MessageModerationEscalationAction::Warning) {
            return;
        }

        $systemActor = User::query()->where('role', 'admin')->oldest()->first() ?? $actor;

        if ($highestAction === MessageModerationEscalationAction::Freeze) {
            $this->freezeUserAction->execute(
                targetUser: $actor,
                actorUser: $systemActor,
                freezeDuration: FreezeDuration::OneMonth,
                reason: 'Messaging moderation escalation',
                emails: array_filter([$actor->email]),
                phones: array_filter([$actor->phone_number]),
                ips: array_filter([request()->ip()]),
            );

            $actor->forceFill([
                'status' => UserStatus::Frozen,
                'is_frozen' => true,
                'blocked_from_login' => true,
                'frozen_at' => now(),
                'frozen_reason' => 'Messaging moderation escalation',
            ])->save();

            return;
        }

        $this->banUserAction->execute(
            targetUser: $actor,
            actorUser: $systemActor,
            banType: BanType::Temporary,
            reason: 'Messaging moderation escalation',
            emails: array_filter([$actor->email]),
            phones: array_filter([$actor->phone_number]),
            ips: array_filter([request()->ip()]),
        );

        $actor->forceFill([
            'status' => UserStatus::Banned,
            'banned' => true,
            'blocked_from_login' => true,
        ])->save();
    }

    private function notifyRecipients(MessageRoom $room, MessageMessage $message, User $actor): void
    {
        $recipients = $room->memberships()
            ->with('user')
            ->where('user_id', '!=', $actor->getKey())
            ->get()
            ->pluck('user')
            ->filter();

        foreach ($recipients as $recipient) {
            $recipient->notify(new MessageRoomNotification($room, $message));
            UnreadCountUpdated::dispatch($recipient);
        }
    }
}
