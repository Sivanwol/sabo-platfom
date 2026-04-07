<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UnreadCountUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public User $user) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('messaging.user.'.$this->user->getKey().'.unread'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'messaging.unread.updated';
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        $unreadCount = $this->user->messageRoomMemberships()
            ->with(['room.messages', 'user.messageReadStates'])
            ->get()
            ->sum(function ($membership): int {
                $readState = $this->user->messageReadStates->firstWhere('room_id', $membership->room_id);

                return $membership->room->messages
                    ->filter(fn ($message): bool => $message->sender_user_id !== $this->user->getKey())
                    ->filter(fn ($message): bool => $readState === null || $readState->read_at === null || $message->created_at?->gt($readState->read_at))
                    ->count();
            });

        return [
            'user_id' => $this->user->getKey(),
            'unread_count' => $unreadCount,
        ];
    }
}
