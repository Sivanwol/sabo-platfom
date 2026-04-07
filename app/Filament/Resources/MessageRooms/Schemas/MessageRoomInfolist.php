<?php

namespace App\Filament\Resources\MessageRooms\Schemas;

use App\Models\MessageRoom;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MessageRoomInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('פרטי חדר')
                    ->schema([
                        TextEntry::make('type')
                            ->label('סוג חדר')
                            ->state(fn (MessageRoom $record): ?string => match ($record->type?->value) {
                                'direct' => 'ישיר',
                                'support' => 'תמיכה',
                                'segment_broadcast' => 'סגמנט',
                                'system_broadcast' => 'מערכתי',
                                default => $record->type?->value,
                            })
                            ->badge(),
                        TextEntry::make('subject')
                            ->label('כותרת')
                            ->placeholder('—'),
                        TextEntry::make('initiated_by_user_id')
                            ->label('יוזם')
                            ->state(fn (MessageRoom $record): ?string => $record->initiatedBy?->name ?? $record->initiatedBy?->email),
                        TextEntry::make('participants')
                            ->label('משתתפים')
                            ->state(fn (MessageRoom $record): string => $record->memberships()
                                ->with('user')
                                ->get()
                                ->pluck('user')
                                ->filter()
                                ->map(fn ($user): string => $user->name ?? $user->email ?? (string) $user->getKey())
                                ->join(', ')),
                        TextEntry::make('latest_message_at')
                            ->label('פעילות אחרונה')
                            ->dateTime(),
                        TextEntry::make('opening_message_excerpt')
                            ->label('תקציר פתיחה')
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ]),
                Section::make('ציר שיחה')
                    ->columnSpanFull()
                    ->schema([
                        TextEntry::make('timeline')
                            ->label('שיחה')
                            ->state(fn (MessageRoom $record): string => $record->messages()
                                ->with(['sender', 'poll.options.votes'])
                                ->oldest()
                                ->get()
                                ->map(function ($message): string {
                                    $sender = $message->sender?->name ?? $message->sender?->email ?? 'System';
                                    $stamp = $message->created_at?->format('Y-m-d H:i') ?? '—';
                                    $body = $message->body ?? '';

                                    if ($message->poll !== null) {
                                        $options = $message->poll->options
                                            ->sortBy('sort_order')
                                            ->map(fn ($option): string => sprintf('%s (%d)', $option->label, $option->votes->count()))
                                            ->join(', ');

                                        $body = trim($body."\nסקר: ".$message->poll->question."\nאפשרויות: ".$options);
                                    }

                                    return sprintf('[%s] %s via %s%s%s', $stamp, $sender, $message->source, PHP_EOL, $body);
                                })
                                ->join(PHP_EOL.PHP_EOL))
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
