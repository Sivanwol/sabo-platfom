<?php

namespace App\Filament\Resources;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Models\User;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    public static function getNavigationLabel(): string
    {
        return __('backoffice.users.navigation');
    }

    public static function getModelLabel(): string
    {
        return __('backoffice.users.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('backoffice.users.plural');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextInput::make('name')
                ->label(__('backoffice.users.fields.name'))
                ->maxLength(255),
            TextInput::make('email')
                ->label(__('backoffice.users.fields.email'))
                ->email()
                ->maxLength(255),
            TextInput::make('phone_number')
                ->label(__('backoffice.users.fields.phone_number'))
                ->tel()
                ->maxLength(32),
            Select::make('role')
                ->label(__('backoffice.users.fields.role'))
                ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [
                    $role->value => __('backoffice.roles.'.$role->value),
                ])->all())
                ->required(),
            Select::make('status')
                ->label(__('backoffice.users.fields.status'))
                ->options(collect(UserStatus::cases())->mapWithKeys(fn (UserStatus $status): array => [
                    $status->value => __('backoffice.statuses.'.$status->value),
                ])->all())
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label(__('backoffice.users.fields.name'))->searchable(),
                TextColumn::make('email')->label(__('backoffice.users.fields.email'))->searchable(),
                TextColumn::make('phone_number')->label(__('backoffice.users.fields.phone_number')),
                TextColumn::make('role')
                    ->label(__('backoffice.users.fields.role'))
                    ->formatStateUsing(fn (UserRole|string|null $state): string => __('backoffice.roles.'.self::resolveRoleValue($state)))
                    ->color(fn (UserRole|string|null $state): string => match (self::resolveRoleValue($state)) {
                        UserRole::Admin->value => 'warning',
                        UserRole::Support->value => 'info',
                        default => 'gray',
                    })
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('backoffice.users.fields.status'))
                    ->formatStateUsing(fn (UserStatus|string|null $state): string => __('backoffice.statuses.'.self::resolveStatusValue($state)))
                    ->color(fn (UserStatus|string|null $state): string => match (self::resolveStatusValue($state)) {
                        UserStatus::Active->value => 'success',
                        UserStatus::Banned->value => 'danger',
                        UserStatus::Frozen->value => 'warning',
                        UserStatus::PendingGdprDelete->value => 'info',
                        UserStatus::Anonymized->value => 'gray',
                        default => 'gray',
                    })
                    ->badge(),
                TextColumn::make('created_at')->label(__('backoffice.users.fields.created_at'))->dateTime(),
            ])
            ->defaultSort('created_at', 'desc');
    }

    /**
     * @return array<string, string>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    private static function resolveRoleValue(UserRole|string|null $state): string
    {
        if ($state instanceof UserRole) {
            return $state->value;
        }

        return $state ?? UserRole::User->value;
    }

    private static function resolveStatusValue(UserStatus|string|null $state): string
    {
        if ($state instanceof UserStatus) {
            return $state->value;
        }

        return $state ?? UserStatus::Active->value;
    }
}
