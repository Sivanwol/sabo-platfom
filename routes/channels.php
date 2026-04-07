<?php

use App\Actions\Messaging\AuthorizeMessageRoomAccessAction;
use App\Models\MessageRoom;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('messaging.room.{roomId}', function ($user, string $roomId) {
    $room = MessageRoom::query()->findOrFail($roomId);

    return app(AuthorizeMessageRoomAccessAction::class)->execute($room, $user);
});

Broadcast::channel('messaging.user.{id}.unread', function ($user, string $id) {
    return $user->getKey() === $id;
});
