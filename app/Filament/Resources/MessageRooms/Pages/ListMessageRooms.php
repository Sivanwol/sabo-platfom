<?php

namespace App\Filament\Resources\MessageRooms\Pages;

use App\Filament\Pages\MessagingSettings;
use App\Filament\Resources\MessageRooms\MessageRoomResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListMessageRooms extends ListRecords
{
    protected static string $resource = MessageRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createCampaign')
                ->label('שליחת הודעה חדשה')
                ->icon('heroicon-o-paper-airplane')
                ->url(MessageRoomResource::getUrl('create')),
            Action::make('messagingSettings')
                ->label('הגדרות הודעות')
                ->icon('heroicon-o-cog-6-tooth')
                ->visible(fn (): bool => auth()->user()?->role?->value === 'admin')
                ->url(MessagingSettings::getUrl(panel: 'backoffice')),
        ];
    }
}
