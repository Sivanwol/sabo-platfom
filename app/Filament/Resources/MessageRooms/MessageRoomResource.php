<?php

namespace App\Filament\Resources\MessageRooms;

use App\Filament\Resources\MessageRooms\Pages\CreateMessageRoom;
use App\Filament\Resources\MessageRooms\Pages\ListMessageRooms;
use App\Filament\Resources\MessageRooms\Pages\ViewMessageRoom;
use App\Filament\Resources\MessageRooms\Schemas\MessageRoomForm;
use App\Filament\Resources\MessageRooms\Schemas\MessageRoomInfolist;
use App\Filament\Resources\MessageRooms\Tables\MessageRoomsTable;
use App\Models\MessageRoom;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class MessageRoomResource extends Resource
{
    protected static ?string $model = MessageRoom::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-chat-bubble-left-right';

    protected static ?int $navigationSort = 40;

    protected static string|\UnitEnum|null $navigationGroup = 'משתמשים';

    public static function getNavigationLabel(): string
    {
        return 'הודעות';
    }

    public static function getModelLabel(): string
    {
        return 'חדר הודעות';
    }

    public static function getPluralModelLabel(): string
    {
        return 'חדרי הודעות';
    }

    public static function form(Schema $schema): Schema
    {
        return MessageRoomForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return MessageRoomInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MessageRoomsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMessageRooms::route('/'),
            'create' => CreateMessageRoom::route('/create'),
            'view' => ViewMessageRoom::route('/{record}'),
        ];
    }
}
