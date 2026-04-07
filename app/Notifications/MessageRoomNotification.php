<?php

namespace App\Notifications;

use App\Models\MessageMessage;
use App\Models\MessageRoom;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class MessageRoomNotification extends Notification
{
    public function __construct(
        private readonly MessageRoom $room,
        private readonly MessageMessage $message,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $title = $this->message->kind?->value === 'system'
            ? __('app.messaging.notifications.new_system_message')
            : __('app.messaging.notifications.new_message');

        $payload = FilamentNotification::make()
            ->title($title)
            ->body((string) str((string) $this->message->body)->limit(120))
            ->actions([
                Action::make('openMessageRoom')
                    ->label(__('app.messaging.notifications.open'))
                    ->url(route('platform.messaging.inbox.show', ['room' => $this->room]))
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();

        return [
            ...$payload,
            'title' => $title,
            'body' => (string) str((string) $this->message->body)->limit(120),
            'room_id' => $this->room->getKey(),
            'message_id' => $this->message->getKey(),
            'message_kind' => $this->message->kind?->value,
        ];
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }
}
