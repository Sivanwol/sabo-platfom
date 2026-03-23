<?php

namespace App\Filament\Resources;

use App\Enums\TablePaginationOption;
use App\Filament\Resources\BusinessTypeResource\Pages\CreateBusinessType;
use App\Filament\Resources\BusinessTypeResource\Pages\EditBusinessType;
use App\Filament\Resources\BusinessTypeResource\Pages\ListBusinessTypes;
use App\Models\BusinessType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class BusinessTypeResource extends Resource
{
    protected static ?string $model = BusinessType::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = 40;

    protected static string|\UnitEnum|null $navigationGroup = 'מערכת';

    public static function getNavigationLabel(): string
    {
        return __('backoffice.business_types.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.business_types.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.business_types.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextInput::make('name')
                ->label(__('backoffice.business_types.fields.name'))
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label(__('backoffice.business_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('linked_businesses_count')
                    ->label(__('backoffice.business_types.fields.linked_businesses_count'))
                    ->state(fn (BusinessType $record): int => $record->linkedBusinessesCount()),
                TextColumn::make('createdAt')
                    ->label(__('backoffice.business_types.fields.created_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->recordActions([
                EditAction::make()
                    ->label(__('backoffice.business_types.actions.edit')),
                self::configureDeleteAction(
                    DeleteAction::make()
                        ->label(__('backoffice.business_types.actions.delete'))
                ),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    self::configureDeleteBulkAction(
                        DeleteBulkAction::make()
                            ->label(__('backoffice.business_types.actions.delete_bulk'))
                    ),
                ]),
            ]);
    }

    /**
     * @return array<string, string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListBusinessTypes::route('/'),
            'create' => CreateBusinessType::route('/create'),
            'edit' => EditBusinessType::route('/{record}/edit'),
        ];
    }

    public static function configureDeleteAction(DeleteAction $action): DeleteAction
    {
        return $action->before(function (DeleteAction $action, BusinessType $record): void {
            if ($record->linkedBusinessesCount() === 0) {
                return;
            }

            Notification::make()
                ->warning()
                ->title(__('backoffice.business_types.notifications.delete_blocked'))
                ->body(__('backoffice.business_types.notifications.delete_blocked_body', [
                    'count' => $record->linkedBusinessesCount(),
                ]))
                ->send();

            $action->halt();
        });
    }

    public static function configureDeleteBulkAction(DeleteBulkAction $action): DeleteBulkAction
    {
        return $action->before(function (DeleteBulkAction $action, Collection $records): void {
            $blockedCount = $records
                ->filter(fn (BusinessType $record): bool => $record->linkedBusinessesCount() > 0)
                ->count();

            if ($blockedCount === 0) {
                return;
            }

            Notification::make()
                ->warning()
                ->title(__('backoffice.business_types.notifications.delete_blocked'))
                ->body(__('backoffice.business_types.notifications.bulk_delete_blocked', [
                    'count' => $blockedCount,
                ]))
                ->send();

            $action->halt();
        });
    }
}
