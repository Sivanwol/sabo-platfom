<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InboxController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $notifications = $request->user()?->unreadNotifications()
            ->latest()
            ->limit(6)
            ->get()
            ->map(fn ($notification): array => [
                'id' => $notification->getKey(),
                'title' => (string) data_get($notification->data, 'title', ''),
                'body' => (string) data_get($notification->data, 'body', ''),
                'room_id' => data_get($notification->data, 'room_id'),
                'created_at' => $notification->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('Messaging/Inbox', [
            'currentRoomId' => $request->route('room')?->getKey(),
            'notifications' => $notifications,
            'routes' => [
                'rooms' => route('platform.messaging.rooms.index'),
                'markRead' => route('platform.messaging.rooms.read', ['room' => '__ROOM__']),
                'sendMessage' => route('platform.messaging.rooms.messages.store', ['room' => '__ROOM__']),
            ],
        ]);
    }
}
