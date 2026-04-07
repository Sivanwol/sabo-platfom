<?php

namespace App\Actions\Messaging;

use App\Events\RoomReadStateUpdated;
use App\Events\UnreadCountUpdated;
use App\Models\MessageReadState;
use App\Models\MessageRoom;
use App\Models\User;
use App\Notifications\MessageRoomNotification;
use Illuminate\Auth\Access\AuthorizationException;

class MarkRoomReadAction
{
    public function __construct(private readonly AuthorizeMessageRoomAccessAction $authorizeMessageRoomAccessAction) {}

    public function execute(MessageRoom $room, User $actor, ?string $messageId = null): MessageReadState
    {
        if (! $this->authorizeMessageRoomAccessAction->execute($room, $actor)) {
            throw new AuthorizationException;
        }

        $lastReadMessageId = $messageId;

        if ($lastReadMessageId === null) {
            $lastReadMessageId = $room->messages()->latest()->value('id');
        }

        $readState = MessageReadState::query()->updateOrCreate(
            [
                'room_id' => $room->getKey(),
                'user_id' => $actor->getKey(),
            ],
            [
                'last_read_message_id' => $lastReadMessageId,
                'read_at' => now(),
                'last_synced_at' => now(),
            ],
        );

        $delivery = $actor->messageCampaignDeliveries()
            ->where('room_id', $room->getKey())
            ->first();

        if ($delivery !== null && $delivery->read_at === null) {
            $delivery->forceFill(['read_at' => now()])->save();
        }

        $actor->unreadNotifications()
            ->where('type', MessageRoomNotification::class)
            ->where('data->room_id', $room->getKey())
            ->update(['read_at' => now()]);

        RoomReadStateUpdated::dispatch($room, $actor, $readState);
        UnreadCountUpdated::dispatch($actor);

        return $readState;
    }
}
