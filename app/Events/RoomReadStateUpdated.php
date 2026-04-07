<?php

namespace App\Events;

use App\Models\MessageReadState;
use App\Models\MessageRoom;
use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class RoomReadStateUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public MessageRoom $room,
        public User $user,
        public MessageReadState $readState,
    ) {}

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
        return 'messaging.room.read_state.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'room_id' => $this->room->getKey(),
            'user_id' => $this->user->getKey(),
            'read_state' => [
                'last_read_message_id' => $this->readState->last_read_message_id,
                'read_at' => $this->readState->read_at?->toIso8601String(),
                'last_synced_at' => $this->readState->last_synced_at?->toIso8601String(),
            ],
        ];
    }
}
