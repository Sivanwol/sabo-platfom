<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\AuthorizeMessageRoomAccessAction;
use App\Http\Controllers\Controller;
use App\Models\MessageRoom;
use App\Models\User;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class RoomShowController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly AuthorizeMessageRoomAccessAction $authorizeMessageRoomAccessAction) {}

    public function __invoke(MessageRoom $room): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        if (! $this->authorizeMessageRoomAccessAction->execute($room, $user)) {
            throw new AuthorizationException;
        }

        $room->load([
            'memberships.user',
            'messages.sender',
            'messages.poll.options.votes',
            'readStates',
        ]);

        $messages = $room->messages
            ->sortBy('created_at')
            ->values()
            ->map(fn ($message): array => [
                'id' => $message->getKey(),
                'sender' => $message->sender?->only(['id', 'name', 'email', 'role']),
                'kind' => $message->kind?->value,
                'source' => $message->source,
                'body' => $message->body,
                'is_redacted' => $message->is_redacted,
                'metadata' => $message->metadata,
                'moderation_summary' => $message->moderation_summary,
                'created_at' => $message->created_at?->toIso8601String(),
                'poll' => $message->poll === null ? null : [
                    'id' => $message->poll->getKey(),
                    'type' => $message->poll->type?->value,
                    'question' => $message->poll->question,
                    'closes_at' => $message->poll->closes_at?->toIso8601String(),
                    'options' => $message->poll->options
                        ->sortBy('sort_order')
                        ->map(fn ($option): array => [
                            'id' => $option->getKey(),
                            'label' => $option->label,
                            'sort_order' => $option->sort_order,
                            'votes_count' => $option->votes->count(),
                        ])
                        ->values()
                        ->all(),
                ],
            ])
            ->all();

        return $this->apiSuccess(
            message: 'Room retrieved successfully.',
            data: [
                'room' => [
                    'id' => $room->getKey(),
                    'type' => $room->type?->value,
                    'subject' => $room->subject,
                    'source' => $room->source,
                    'participants' => $room->memberships
                        ->pluck('user')
                        ->filter()
                        ->map(fn ($participant) => $participant->only(['id', 'name', 'email', 'role']))
                        ->values()
                        ->all(),
                    'messages' => $messages,
                ],
            ],
        );
    }
}
