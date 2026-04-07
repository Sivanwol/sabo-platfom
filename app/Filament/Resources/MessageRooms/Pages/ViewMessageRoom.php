<?php

namespace App\Filament\Resources\MessageRooms\Pages;

use App\Filament\Resources\MessageRooms\MessageRoomResource;
use Filament\Resources\Pages\ViewRecord;

class ViewMessageRoom extends ViewRecord
{
    protected static string $resource = MessageRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
