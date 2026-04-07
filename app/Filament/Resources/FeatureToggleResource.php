<?php

namespace App\Filament\Resources;

use App\Enums\FeatureTargetScope;
use App\Enums\FeatureToggleKey;
use App\Enums\TablePaginationOption;
use App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle;
use App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle;
use App\Filament\Resources\FeatureToggleResource\Pages\ListFeatureToggles;
use App\Models\FeatureToggle;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

    protected static string|\UnitEnum|null $navigationGroup = 'מערכת';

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

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Select::make('key')
                ->label(__('backoffice.feature_toggles.fields.key'))
                ->options(collect(FeatureToggleKey::cases())->mapWithKeys(fn (FeatureToggleKey $key): array => [
                    $key->value => __('backoffice.feature_keys.'.$key->value),
                ])->all())
                ->required(),
            Toggle::make('enabled')
                ->label(__('backoffice.feature_toggles.fields.enabled'))
                ->default(false),
            Textarea::make('description')
                ->label(__('backoffice.feature_toggles.fields.description'))
                ->rows(3),
            Repeater::make('targets')
                ->relationship()
                ->label(__('backoffice.feature_toggles.fields.targets'))
                ->schema([
                    Select::make('scope')
                        ->label(__('backoffice.feature_toggles.fields.scope'))
                        ->options(collect(FeatureTargetScope::cases())->mapWithKeys(fn (FeatureTargetScope $scope): array => [
                            $scope->value => __('backoffice.feature_scopes.'.$scope->value),
                        ])->all())
                        ->required(),
                    TextInput::make('value')
                        ->label(__('backoffice.feature_toggles.fields.value'))
                        ->required(),
                    Toggle::make('enabled')
                        ->label(__('backoffice.feature_toggles.fields.enabled'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('key')
                    ->label(__('backoffice.feature_toggles.fields.key'))
                    ->formatStateUsing(function (FeatureToggleKey|string $state): string {
                        $value = $state instanceof FeatureToggleKey ? $state->value : $state;

                        return __('backoffice.feature_keys.'.$value);
                    })
                    ->color('warning')
                    ->badge(),
                IconColumn::make('enabled')
                    ->label(__('backoffice.feature_toggles.fields.enabled'))
                    ->boolean(),
                TextColumn::make('updated_at')->label(__('backoffice.feature_toggles.fields.updated_at'))->dateTime()->sortable(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->defaultSort('updated_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('הוסף פיצ׳ר'),
            ])
            ->recordActions([
                EditAction::make()
                    ->label('ערוך'),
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
}
