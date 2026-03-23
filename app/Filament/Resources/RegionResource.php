<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RegionResource\Pages\EditRegion;
use App\Filament\Resources\RegionResource\Pages\ListRegions;
use App\Models\Region;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map';

    protected static ?int $navigationSort = 45;

    protected static string|\UnitEnum|null $navigationGroup = 'מערכת';

    public static function getNavigationLabel(): string
    {
        return __('backoffice.regions.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.regions.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.regions.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextInput::make('nameHe')
                ->label(__('backoffice.regions.fields.name_he'))
                ->required()
                ->maxLength(255),
            TextInput::make('nameEn')
                ->label(__('backoffice.regions.fields.name_en'))
                ->required()
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->paginationPageOptions([])
            ->columns([
                TextColumn::make('nameHe')
                    ->label(__('backoffice.regions.fields.name_he'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('nameEn')
                    ->label(__('backoffice.regions.fields.name_en'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('bound_entities_count')
                    ->label(__('backoffice.regions.fields.bound_entities_count'))
                    ->state(fn (Region $record): int => $record->boundEntitiesCount()),
            ])
            ->recordActions([
                EditAction::make()
                    ->label(__('backoffice.regions.actions.edit')),
                DeleteAction::make()
                    ->label(__('backoffice.regions.actions.delete'))
                    ->visible(fn (Region $record): bool => $record->boundEntitiesCount() === 0),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListRegions::route('/'),
            'edit' => EditRegion::route('/{record}/edit'),
        ];
    }

    public static function configureDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action->before(function (DeleteAction $action, Region $record): void {
            if ($record->boundEntitiesCount() === 0) {
                return;
            }

            Notification::make()
                ->warning()
                ->title(__('backoffice.regions.notifications.delete_blocked'))
                ->body(__('backoffice.regions.notifications.delete_blocked_body', [
                    'count' => $record->boundEntitiesCount(),
                ]))
                ->send();

            $action->halt();
        });
    }
}
