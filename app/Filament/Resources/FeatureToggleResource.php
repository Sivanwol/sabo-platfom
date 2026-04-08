<?php

namespace App\Filament\Resources;

use App\Actions\FeatureToggles\SyncFeatureToggleToPennantAction;
use App\Enums\TablePaginationOption;
use App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle;
use App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle;
use App\Filament\Resources\FeatureToggleResource\Pages\ListFeatureToggles;
use App\Filament\Resources\FeatureToggleResource\Schemas\FeatureToggleForm;
use App\Models\FeatureToggle;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FeatureToggleResource extends Resource
{
    protected static ?string $model = FeatureToggle::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-adjustments-horizontal';

    protected static ?int $navigationSort = 30;

    protected static string|\UnitEnum|null $navigationGroup = 'משתמשים';

    public static function getNavigationLabel(): string
    {
        return __('backoffice.feature_toggles.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.feature_toggles.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.feature_toggles.plural');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('backoffice.users.navigation');
    }

    public static function form(Schema $schema): Schema
    {
        return FeatureToggleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label(__('backoffice.feature_toggles.fields.key'))
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->tooltip(fn (FeatureToggle $record): string => (string) $record->key)
                    ->limit(32)
                    ->color('warning')
                    ->badge(),
                TextColumn::make('description')
                    ->label(__('backoffice.feature_toggles.fields.description'))
                    ->limit(120)
                    ->tooltip(fn (FeatureToggle $record): ?string => $record->description)
                    ->toggleable(),
                IconColumn::make('enabled')
                    ->label(__('backoffice.feature_toggles.fields.enabled'))
                    ->boolean(),
                TextColumn::make('pending_sync')
                    ->label(__('backoffice.feature_toggles.fields.pending_sync'))
                    ->formatStateUsing(fn (bool $state): string => $state ? __('backoffice.feature_toggles.statuses.pending_sync') : __('backoffice.feature_toggles.statuses.synced'))
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'warning' : 'success'),
                TextColumn::make('last_synced_at')
                    ->label(__('backoffice.feature_toggles.fields.last_synced_at'))
                    ->since()
                    ->placeholder('—')
                    ->sortable(),
                TextColumn::make('audience_size')
                    ->label(__('backoffice.feature_toggles.fields.audience_size'))
                    ->state(fn (FeatureToggle $record): string => (string) data_get($record->conditions, 'snapshot.matched_count', 0))
                    ->badge()
                    ->color('info'),
                TextColumn::make('audience_summary')
                    ->label(__('backoffice.feature_toggles.fields.audience_summary'))
                    ->state(fn (FeatureToggle $record): string => static::summarizeAudience($record))
                    ->tooltip(fn (FeatureToggle $record): string => static::summarizeAudienceTooltip($record))
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label(__('backoffice.feature_toggles.fields.updated_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->defaultSort('updated_at', 'desc')
            ->recordActions([
                Action::make('audiencePreview')
                    ->label(__('backoffice.feature_toggles.actions.audience_preview'))
                    ->icon('heroicon-o-users')
                    ->modalHeading('תצוגת קהל יעד')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('סגור')
                    ->modalContent(fn (FeatureToggle $record) => view('filament.resources.feature-toggles.record-audience-preview', [
                        'record' => $record,
                    ])),
                Action::make('enable')
                    ->label(__('backoffice.feature_toggles.actions.enable'))
                    ->icon('heroicon-o-bolt')
                    ->color('success')
                    ->visible(fn (FeatureToggle $record): bool => ! $record->enabled)
                    ->action(function (FeatureToggle $record): void {
                        $record->forceFill([
                            'enabled' => true,
                            'pending_sync' => true,
                        ])->save();

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.feature_toggles.notifications.marked_pending_sync'))
                            ->send();
                    }),
                Action::make('disable')
                    ->label(__('backoffice.feature_toggles.actions.disable'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('gray')
                    ->visible(fn (FeatureToggle $record): bool => $record->enabled)
                    ->action(function (FeatureToggle $record): void {
                        $record->forceFill([
                            'enabled' => false,
                            'pending_sync' => true,
                        ])->save();

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.feature_toggles.notifications.marked_pending_sync'))
                            ->send();
                    }),
                Action::make('sync')
                    ->label(__('backoffice.feature_toggles.actions.sync'))
                    ->icon('heroicon-o-arrow-path')
                    ->action(function (FeatureToggle $record): void {
                        $audience = app(SyncFeatureToggleToPennantAction::class)($record->fresh('targets'));

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.feature_toggles.notifications.synced_one', [
                                'count' => (int) ($audience['matched_count'] ?? 0),
                            ]))
                            ->send();
                    }),
                EditAction::make()
                    ->label(__('backoffice.feature_toggles.actions.edit')),
                DeleteAction::make()
                    ->label(__('backoffice.feature_toggles.actions.delete')),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListFeatureToggles::route('/'),
            'create' => CreateFeatureToggle::route('/create'),
            'edit' => EditFeatureToggle::route('/{record}/edit'),
        ];
    }

    private static function summarizeAudience(FeatureToggle $record): string
    {
        $conditions = $record->conditions ?? [];

        if ((bool) data_get($conditions, 'snapshot.is_global', false)) {
            return 'כל היוזרים';
        }

        $presets = collect(data_get($conditions, 'audience_presets', []))
            ->map(fn (string $preset): string => __('backoffice.feature_toggles.presets.'.$preset))
            ->filter()
            ->values();

        $roles = collect(data_get($conditions, 'roles', []))
            ->filter()
            ->values();

        if ($presets->count() === 1 && $roles->isEmpty()) {
            return (string) $presets->first();
        }

        if ($roles->count() === 1) {
            return 'רול: '.__('backoffice.roles.'.$roles->first());
        }

        if ($presets->isNotEmpty()) {
            return $presets->implode(' + ');
        }

        return 'סגמנט מותאם';
    }

    private static function summarizeAudienceTooltip(FeatureToggle $record): string
    {
        $conditions = $record->conditions ?? [];
        $parts = [];

        $parts[] = 'כמות משתמשים: '.((int) data_get($conditions, 'snapshot.matched_count', 0));

        if ((bool) data_get($conditions, 'snapshot.is_global', false)) {
            $parts[] = 'מיועד לכל המשתמשים במערכת';
        } else {
            $presets = collect(data_get($conditions, 'audience_presets', []))
                ->map(fn (string $preset): string => __('backoffice.feature_toggles.presets.'.$preset))
                ->filter()
                ->values();

            if ($presets->isNotEmpty()) {
                $parts[] = 'קבוצות בסיס: '.$presets->implode(', ');
            }

            $roles = collect(data_get($conditions, 'roles', []))
                ->filter()
                ->values();

            if ($roles->isNotEmpty()) {
                $parts[] = 'רולים: '.$roles->map(fn (string $role): string => __('backoffice.roles.'.$role))->implode(', ');
            }

            $statuses = collect(data_get($conditions, 'statuses', []))
                ->filter()
                ->values();

            if ($statuses->isNotEmpty()) {
                $parts[] = 'סטטוסים: '.$statuses->map(fn (string $status): string => __('backoffice.statuses.'.$status))->implode(', ');
            }

            if (! empty($conditions['advanced_filters'] ?? [])) {
                $parts[] = 'כולל מסננים מתקדמים';
            }

            if (! empty($conditions['csv_emails'] ?? [])) {
                $parts[] = 'כולל קהל מתוך CSV';
            }
        }

        return implode(' | ', $parts);
    }
}
