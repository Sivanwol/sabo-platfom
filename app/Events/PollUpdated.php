<?php

namespace App\Events;

use App\Models\MessagePoll;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class PollUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MessagePoll $poll) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('messaging.room.'.$this->poll->room_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'messaging.poll.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $this->poll->loadMissing(['options.votes', 'votes']);

        return [
            'poll' => [
                'id' => $this->poll->getKey(),
                'room_id' => $this->poll->room_id,
                'message_id' => $this->poll->message_id,
                'type' => $this->poll->type?->value,
                'question' => $this->poll->question,
                'closes_at' => $this->poll->closes_at?->toIso8601String(),
                'options' => $this->poll->options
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
        ];
    }
}
