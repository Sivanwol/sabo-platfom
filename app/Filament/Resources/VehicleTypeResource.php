<?php

namespace App\Filament\Resources;

use App\Enums\TablePaginationOption;
use App\Filament\Resources\VehicleTypeResource\Pages\CreateVehicleType;
use App\Filament\Resources\VehicleTypeResource\Pages\EditVehicleType;
use App\Filament\Resources\VehicleTypeResource\Pages\ListVehicleTypes;
use App\Models\VehicleType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class VehicleTypeResource extends Resource
{
    protected static ?string $model = VehicleType::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 35;

    protected static string|\UnitEnum|null $navigationGroup = 'מערכת';

    public static function getNavigationLabel(): string
    {
        return __('backoffice.vehicle_types.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.vehicle_types.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.vehicle_types.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Select::make('license_type_id')
                ->label(__('backoffice.vehicle_types.fields.license_type'))
                ->relationship('licenseType', 'name_he')
                ->searchable()
                ->preload(),
            TextInput::make('name_he')
                ->label(__('backoffice.vehicle_types.fields.name_he'))
                ->required()
                ->unique(ignoreRecord: true)
                ->maxLength(255),
            TextInput::make('name_en')
                ->label(__('backoffice.vehicle_types.fields.name_en'))
                ->maxLength(255),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('licenseType'))
            ->columns([
                TextColumn::make('licenseType.name_he')
                    ->label(__('backoffice.vehicle_types.fields.license_type'))
                    ->placeholder('—')
                    ->badge()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('licenseType', fn (Builder $licenseTypeQuery): Builder => $licenseTypeQuery->where('name_he', 'like', '%'.$search.'%'))),
                TextColumn::make('name_he')
                    ->label(__('backoffice.vehicle_types.fields.name_he'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name_en')
                    ->label(__('backoffice.vehicle_types.fields.name_en'))
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('updated_at')
                    ->label(__('backoffice.vehicle_types.fields.updated_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->recordActions([
                EditAction::make()
                    ->label(__('backoffice.vehicle_types.actions.edit')),
                DeleteAction::make()
                    ->label(__('backoffice.vehicle_types.actions.delete')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('backoffice.vehicle_types.actions.delete_bulk')),
                ]),
            ])
            ->defaultSort(fn (Builder $query): Builder => $query
                ->leftJoin('license_types as vehicle_type_license_types', 'vehicle_type_license_types.id', '=', 'vehicle_types.license_type_id')
                ->orderByRaw(
                    "case vehicle_type_license_types.key
                        when 'a' then 2
                        when 'b' then 3
                        when 'c' then 4
                        else 1
                    end asc"
                )
                ->orderByRaw('case when vehicle_types.sort_order is null then 1 else 0 end asc')
                ->orderBy('vehicle_types.sort_order')
                ->orderBy('vehicle_types.name_he')
                ->select('vehicle_types.*'));
    }

    /**
     * @return array<string, string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListVehicleTypes::route('/'),
            'create' => CreateVehicleType::route('/create'),
            'edit' => EditVehicleType::route('/{record}/edit'),
        ];
    }
}
