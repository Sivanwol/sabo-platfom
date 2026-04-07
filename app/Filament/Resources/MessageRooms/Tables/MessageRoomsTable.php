<?php

namespace App\Filament\Resources\MessageRooms\Tables;

use App\Enums\TablePaginationOption;
use App\Filament\Resources\UserResource;
use App\Models\MessageRoom;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MessageRoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['initiatedBy', 'memberships.user']))
            ->columns([
                TextColumn::make('subject')
                    ->label('כותרת')
                    ->state(fn (MessageRoom $record): string => $record->subject ?: ($record->opening_message_excerpt ?: '—'))
                    ->sortable()
                    ->searchable()
                    ->limit(60)
                    ->tooltip(fn (string $state): ?string => mb_strlen($state) > 60 ? $state : null),
                TextColumn::make('opening_message_excerpt')
                    ->label('פתיחה')
                    ->limit(100)
                    ->tooltip(fn (?string $state): ?string => filled($state) && mb_strlen($state) > 100 ? $state : null),
                TextColumn::make('initiatedBy.name')
                    ->label('יוזם')
                    ->state(fn (MessageRoom $record): ?string => $record->initiatedBy?->name ?? $record->initiatedBy?->email)
                    ->sortable()
                    ->url(fn (MessageRoom $record): ?string => $record->initiatedBy === null ? null : UserResource::getUrl('view', ['record' => $record->initiatedBy])),
                TextColumn::make('participants')
                    ->label('משתתפים')
                    ->state(fn (MessageRoom $record): string => $record->memberships
                        ->pluck('user')
                        ->filter()
                        ->map(fn ($user): string => $user->name ?? $user->email ?? (string) $user->getKey())
                        ->join(', '))
                    ->limit(60)
                    ->tooltip(fn (string $state): ?string => mb_strlen($state) > 60 ? $state : null)
                    ->copyable(),
                TextColumn::make('type')
                    ->label('סוג חדר')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'direct' => 'ישיר',
                        'support' => 'תמיכה',
                        'segment_broadcast' => 'סגמנט',
                        'system_broadcast' => 'מערכתי',
                        default => (string) $state,
                    })
                    ->badge(),
                TextColumn::make('latest_message_at')
                    ->label('פעילות אחרונה')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->defaultSort('latest_message_at', 'desc')
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->recordActions([
                ViewAction::make()
                    ->label('פתח חדר'),
                Action::make('openInitiator')
                    ->label('כרטיס יוזם')
                    ->visible(fn (MessageRoom $record): bool => $record->initiatedBy !== null)
                    ->url(fn (MessageRoom $record): ?string => $record->initiatedBy === null ? null : UserResource::getUrl('view', ['record' => $record->initiatedBy])),
            ]);
    }
}
