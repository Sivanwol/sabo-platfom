<?php

namespace App\Filament\Resources\MessageRooms\Pages;

use App\Filament\Resources\MessageRooms\MessageRoomResource;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditMessageRoom extends EditRecord
{
    protected static string $resource = MessageRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
