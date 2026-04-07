<?php

namespace App\Filament\Resources;

use App\Enums\TablePaginationOption;
use App\Enums\UserRole;
use App\Filament\Resources\AuditTrailResource\Actions\ResolveEntityUrlAction;
use App\Filament\Resources\AuditTrailResource\Infolist\AttributeDiffEntry;
use App\Filament\Resources\AuditTrailResource\Pages;
use App\Models\ActivityLog;
use App\Models\AuditTrailWatch;
use App\Models\User;
use App\Support\Audit;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AuditTrailResource extends Resource
{
    protected static ?string $model = ActivityLog::class;

    protected static \BackedEnum|string|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?int $navigationSort = 100;

    public static function getNavigationGroup(): ?string
    {
        return __('backoffice.audit_trail.navigation_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('backoffice.audit_trail.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.audit_trail.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.audit_trail.plural_label');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::isAdminUser(auth()->user());
    }

    public static function canAccess(): bool
    {
        return static::isAdminUser(auth()->user());
    }

    public static function canViewAny(): bool
    {
        return static::isAdminUser(auth()->user());
    }

    public static function canView($record): bool
    {
        return static::isAdminUser(auth()->user());
    }

    public static function table(Table $table): Table
    {
        $resolveUrl = app(ResolveEntityUrlAction::class);

        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['causer', 'subject']))
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->defaultSort('created_at', 'desc')
            ->recordUrl(fn (ActivityLog $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('event')
                    ->label(__('backoffice.audit_trail.columns.event'))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'created' => 'success',
                        'updated' => 'info',
                        'deleted' => 'danger',
                        'banned', 'frozen' => 'warning',
                        'unfrozen' => 'info',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => __("backoffice.audit_trail.events.{$state}", ['value' => $state]))
                    ->sortable(),
                TextColumn::make('log_name')
                    ->label(__('backoffice.audit_trail.columns.category'))
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (?string $state): string => __("backoffice.audit_trail.categories.{$state}", ['value' => $state]))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('log_name', 'like', '%'.$search.'%'))
                    ->sortable(),
                TextColumn::make('subject_display')
                    ->label(__('backoffice.audit_trail.columns.subject'))
                    ->state(fn (ActivityLog $record): string => $record->subjectDisplayLabel())
                    ->limit(45)
                    ->tooltip(fn (ActivityLog $record): string => $record->subjectDisplayLabel())
                    ->copyable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->applyInvestigationFilters([
                        'affected_entity_search' => $search,
                    ]))
                    ->url(function (ActivityLog $record) use ($resolveUrl): ?string {
                        try {
                            return $resolveUrl->execute($record->subject);
                        } catch (\Throwable) {
                            return null;
                        }
                    })
                    ->openUrlInNewTab(),
                TextColumn::make('causer_display')
                    ->label(__('backoffice.audit_trail.columns.causer'))
                    ->state(fn (ActivityLog $record): string => $record->causerDisplayLabel())
                    ->limit(35)
                    ->tooltip(fn (ActivityLog $record): string => $record->causerDisplayLabel())
                    ->copyable()
                    ->color(fn (ActivityLog $record): string => $record->sourceMode() === 'human' ? 'primary' : 'gray')
                    ->url(function (ActivityLog $record) use ($resolveUrl): ?string {
                        try {
                            return $resolveUrl->execute($record->causer);
                        } catch (\Throwable) {
                            return null;
                        }
                    })
                    ->openUrlInNewTab(),
                TextColumn::make('source_display')
                    ->label(__('backoffice.audit_trail.columns.source'))
                    ->state(function (ActivityLog $record): string {
                        if ($record->sourceMode() === 'human') {
                            return __('backoffice.audit_trail.filters.human');
                        }

                        return $record->sourceDisplayLabel();
                    })
                    ->badge()
                    ->color(fn (ActivityLog $record): string => $record->sourceMode() === 'human' ? 'primary' : 'gray'),
                TextColumn::make('created_at')
                    ->label(__('backoffice.audit_trail.columns.occurred_at'))
                    ->dateTime('M j, Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Filter::make('investigation')
                    ->label(__('backoffice.audit_trail.filters.investigation'))
                    ->form([
                        Select::make('actor_user_id')
                            ->label(__('backoffice.audit_trail.filters.actor_user'))
                            ->options(static::staffUserOptions())
                            ->searchable(),
                        Select::make('affected_entity_type')
                            ->label(__('backoffice.audit_trail.filters.affected_entity_type'))
                            ->options(ActivityLog::entityTypeOptions()),
                        TextInput::make('affected_entity_search')
                            ->label(__('backoffice.audit_trail.filters.affected_entity_search'))
                            ->placeholder(__('backoffice.audit_trail.filters.affected_entity_search_placeholder')),
                        TextInput::make('entity_id')
                            ->label(__('backoffice.audit_trail.filters.entity_id'))
                            ->placeholder(__('backoffice.audit_trail.filters.entity_id_placeholder')),
                        TextInput::make('category_search')
                            ->label(__('backoffice.audit_trail.filters.category_search'))
                            ->placeholder(__('backoffice.audit_trail.filters.category_search_placeholder')),
                        Select::make('event')
                            ->label(__('backoffice.audit_trail.filters.event_type'))
                            ->options(static::eventOptions()),
                        Select::make('source_mode')
                            ->label(__('backoffice.audit_trail.filters.source'))
                            ->options([
                                'human' => __('backoffice.audit_trail.filters.human'),
                                'system' => __('backoffice.audit_trail.filters.system'),
                            ])
                            ->live(),
                        Select::make('system_source')
                            ->label(__('backoffice.audit_trail.filters.system_source'))
                            ->options(static::systemSourceOptions())
                            ->visible(fn (Get $get): bool => $get('source_mode') === 'system'),
                        DatePicker::make('from')
                            ->label(__('backoffice.audit_trail.filters.from')),
                        DatePicker::make('until')
                            ->label(__('backoffice.audit_trail.filters.until')),
                    ])
                    ->query(fn (Builder $query, array $data): Builder => $query->applyInvestigationFilters($data)),
            ])
            ->recordActions([
                static::makeWatchEntityAction(),
            ]);
    }

    public static function infolist(Schema $infolist): Schema
    {
        $resolveUrl = app(ResolveEntityUrlAction::class);

        return $infolist
            ->schema([
                Section::make(__('backoffice.audit_trail.sections.event'))
                    ->schema([
                        TextEntry::make('description')
                            ->label(__('backoffice.audit_trail.columns.event')),
                        TextEntry::make('log_name')
                            ->label(__('backoffice.audit_trail.columns.category'))
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => __("backoffice.audit_trail.categories.{$state}", ['value' => $state])),
                        TextEntry::make('event')
                            ->label(__('backoffice.audit_trail.columns.event_type'))
                            ->badge()
                            ->formatStateUsing(fn (?string $state): string => __("backoffice.audit_trail.events.{$state}", ['value' => $state])),
                        TextEntry::make('created_at')
                            ->label(__('backoffice.audit_trail.columns.occurred_at'))
                            ->dateTime('F j, Y H:i:s'),
                    ])
                    ->columns(2),
                Section::make(__('backoffice.audit_trail.sections.actor'))
                    ->schema([
                        TextEntry::make('causer_display')
                            ->label(__('backoffice.audit_trail.columns.causer'))
                            ->state(fn (ActivityLog $record): string => $record->causerDisplayLabel())
                            ->url(function (ActivityLog $record) use ($resolveUrl): ?string {
                                try {
                                    return $resolveUrl->execute($record->causer);
                                } catch (\Throwable) {
                                    return null;
                                }
                            })
                            ->openUrlInNewTab(),
                        TextEntry::make('source_display')
                            ->label(__('backoffice.audit_trail.columns.source'))
                            ->state(function (ActivityLog $record): string {
                                if ($record->sourceMode() === 'human') {
                                    return __('backoffice.audit_trail.filters.human');
                                }

                                return $record->sourceDisplayLabel();
                            }),
                    ])
                    ->columns(2),
                Section::make(__('backoffice.audit_trail.sections.affected_entity'))
                    ->schema([
                        TextEntry::make('subject_display')
                            ->label(__('backoffice.audit_trail.columns.subject'))
                            ->state(fn (ActivityLog $record): string => $record->subjectDisplayLabel())
                            ->url(function (ActivityLog $record) use ($resolveUrl): ?string {
                                try {
                                    return $resolveUrl->execute($record->subject);
                                } catch (\Throwable) {
                                    return null;
                                }
                            })
                            ->openUrlInNewTab(),
                        TextEntry::make('subject_type')
                            ->label(__('backoffice.audit_trail.columns.subject_type'))
                            ->formatStateUsing(fn (?string $state): string => $state ? class_basename($state) : '—'),
                        TextEntry::make('subject_id')
                            ->label(__('backoffice.audit_trail.columns.subject_id')),
                    ])
                    ->columns(3),
                Section::make(__('backoffice.audit_trail.sections.changes'))
                    ->schema([
                        AttributeDiffEntry::make('properties')
                            ->label(__('backoffice.audit_trail.diff.title')),
                    ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditTrailRecords::route('/'),
            'view' => Pages\ViewAuditTrailRecord::route('/{record}'),
        ];
    }

    public static function makeWatchEntityAction(): Action
    {
        return Action::make('watchEntity')
            ->label(__('backoffice.audit_trail.actions.watch_entity'))
            ->icon('heroicon-o-bell-alert')
            ->color('warning')
            ->schema([
                CheckboxList::make('events')
                    ->label(__('backoffice.audit_trail.actions.watch_events'))
                    ->options(static::eventOptions())
                    ->default(['created', 'updated', 'deleted'])
                    ->required(),
            ])
            ->visible(fn (ActivityLog $record): bool => filled($record->subject_type) && filled($record->subject_id))
            ->action(function (ActivityLog $record, array $data): void {
                $user = auth()->user();

                if (! static::isAdminUser($user)) {
                    abort(403);
                }

                AuditTrailWatch::query()->updateOrCreate(
                    [
                        'user_id' => (string) $user->getKey(),
                        'subject_type' => (string) $record->normalizedSubjectType(),
                        'subject_id' => (string) $record->subject_id,
                    ],
                    [
                        'subject_label' => $record->subjectDisplayLabel(),
                        'events' => array_values((array) ($data['events'] ?? [])),
                        'is_active' => true,
                    ],
                );

                Notification::make()
                    ->success()
                    ->title(__('backoffice.audit_trail.notifications.watch_saved'))
                    ->send();
            });
    }

    /**
     * @return array<string, string>
     */
    protected static function eventOptions(): array
    {
        $options = [];

        foreach (ActivityLog::investigationEvents() as $event) {
            $options[$event] = __("backoffice.audit_trail.events.{$event}", ['value' => $event]);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    protected static function systemSourceOptions(): array
    {
        $options = [];

        foreach (Audit::systemSources() as $source) {
            $options[$source] = __("backoffice.audit_trail.system_source.{$source}", ['value' => $source]);
        }

        return $options;
    }

    /**
     * @return array<string, string>
     */
    protected static function staffUserOptions(): array
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin->value, UserRole::Support->value])
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (User $user): array => [
                (string) $user->getKey() => $user->name ?? $user->email ?? (string) $user->getKey(),
            ])
            ->all();
    }

    protected static function isAdminUser(mixed $user): bool
    {
        return $user instanceof User && $user->role === UserRole::Admin;
    }
}
