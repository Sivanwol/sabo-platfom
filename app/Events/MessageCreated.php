<?php

namespace App\Events;

use App\Models\MessageMessage;
use App\Models\MessageRoom;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public MessageRoom $room, public MessageMessage $message) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('messaging.room.'.$this->room->getKey()),
        ];
    }

    public function broadcastAs(): string
    {
        return 'messaging.message.created';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'room_id' => $this->room->getKey(),
            'message' => [
                'id' => $this->message->getKey(),
                'room_id' => $this->message->room_id,
                'sender_user_id' => $this->message->sender_user_id,
                'kind' => $this->message->kind?->value,
                'source' => $this->message->source,
                'body' => $this->message->body,
                'is_redacted' => $this->message->is_redacted,
                'metadata' => $this->message->metadata,
                'created_at' => $this->message->created_at?->toIso8601String(),
            ],
        ];
    }
}
