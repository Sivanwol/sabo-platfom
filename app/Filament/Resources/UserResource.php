<?php

namespace App\Filament\Resources;

use App\Actions\Users\BanUserAction;
use App\Actions\Users\CreateUserInvitationsAction;
use App\Actions\Users\FreezeUserAction;
use App\Actions\Users\UnfreezeUserAction;
use App\Enums\BanType;
use App\Enums\FreezeDuration;
use App\Enums\PersonaType;
use App\Enums\SubscriptionStatus;
use App\Enums\TablePaginationOption;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\MessageRooms\MessageRoomResource;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Filament\Resources\UserResource\Pages\ViewUser;
use App\Jobs\ProcessUserInvitationBatchJob;
use App\Models\User;
use App\Models\UserProfile;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';

    protected static ?int $navigationSort = 20;

    protected static string|\UnitEnum|null $navigationGroup = 'משתמשים';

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
                ->disabledOn('edit')
                ->maxLength(255),
            TextInput::make('phone_number')
                ->label(__('backoffice.users.fields.phone_number'))
                ->tel()
                ->disabledOn('edit')
                ->maxLength(32),
            Select::make('persona_type')
                ->label(__('backoffice.users.fields.persona_type'))
                ->options(collect(PersonaType::cases())->mapWithKeys(fn (PersonaType $personaType): array => [
                    $personaType->value => __('backoffice.personas.'.$personaType->value),
                ])->all()),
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with([
                'profile',
                'subscriptions' => fn ($subscriptionQuery) => $subscriptionQuery->latest('created_at'),
            ]))
            ->recordUrl(null)
            ->columns([
                TextColumn::make('name')
                    ->label(__('backoffice.users.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->extraHeaderAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 0rem; --sabo-sticky-width: 11rem;',
                    ])
                    ->extraCellAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 0rem; --sabo-sticky-width: 11rem;',
                    ]),
                TextColumn::make('email')
                    ->label(__('backoffice.users.fields.email'))
                    ->searchable()
                    ->sortable()
                    ->limit(45)
                    ->tooltip(fn (?string $state): ?string => filled($state) && mb_strlen($state) > 45 ? $state : null)
                    ->copyable()
                    ->icon('heroicon-o-clipboard-document')
                    ->iconPosition('after')
                    ->extraHeaderAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 11rem; --sabo-sticky-width: 14rem;',
                    ])
                    ->extraCellAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 11rem; --sabo-sticky-width: 14rem;',
                    ]),
                TextColumn::make('phone_number')
                    ->label(__('backoffice.users.fields.phone_number'))
                    ->searchable()
                    ->sortable()
                    ->extraHeaderAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 25rem; --sabo-sticky-width: 10rem;',
                    ])
                    ->extraCellAttributes([
                        'class' => 'sabo-users-sticky-col',
                        'style' => '--sabo-sticky-offset: 25rem; --sabo-sticky-width: 10rem;',
                    ]),
                TextColumn::make('display_user_type')
                    ->label(__('backoffice.users.fields.user_type'))
                    ->state(fn (User $record): string => self::getUserTypeLabel($record))
                    ->color(fn (User $record): string => self::getUserTypeColor($record))
                    ->sortable(query: function (Builder $query, string $direction): Builder {
                        $direction = self::normalizeSortDirection($direction);

                        return $query
                            ->orderByRaw(
                                "case
                                    when role = ? then 1
                                    when role = ? then 2
                                    when persona_type = ? then 3
                                    when persona_type = ? then 4
                                    else 5
                                end {$direction}",
                                [
                                    UserRole::Admin->value,
                                    UserRole::Support->value,
                                    PersonaType::Delivery->value,
                                    PersonaType::Business->value,
                                ],
                            )
                            ->orderBy('name', $direction);
                    })
                    ->extraHeaderAttributes([
                        'class' => 'sabo-users-sticky-col sabo-users-sticky-col-last',
                        'style' => '--sabo-sticky-offset: 35rem; --sabo-sticky-width: 10rem;',
                    ])
                    ->extraCellAttributes([
                        'class' => 'sabo-users-sticky-col sabo-users-sticky-col-last',
                        'style' => '--sabo-sticky-offset: 35rem; --sabo-sticky-width: 10rem;',
                    ])
                    ->badge(),
                TextColumn::make('profile.city')
                    ->label(__('backoffice.users.fields.city'))
                    ->placeholder('—')
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy(
                        UserProfile::query()
                            ->select('city')
                            ->whereColumn('user_profiles.user_id', 'users.id')
                            ->limit(1),
                        self::normalizeSortDirection($direction),
                    ))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('profile', fn (Builder $profileQuery) => $profileQuery->where('city', 'like', '%'.$search.'%'))),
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
                    ->sortable()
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
                TextColumn::make('subscription_status')
                    ->label(__('backoffice.users.fields.subscription_status'))
                    ->state(fn (User $record): string => self::getSubscriptionStatusLabel($record))
                    ->badge()
                    ->color(fn (User $record): string => self::getSubscriptionStatusColor($record)),
                TextColumn::make('credits_count')
                    ->label(__('backoffice.users.fields.credits_count'))
                    ->state(fn (User $record): string => self::getOperationalPlaceholder($record)),
                TextColumn::make('active_deliveries_count')
                    ->label(__('backoffice.users.fields.active_deliveries_count'))
                    ->state(fn (User $record): string => self::getOperationalPlaceholder($record)),
                TextColumn::make('active_extensions_count')
                    ->label(__('backoffice.users.fields.active_extensions_count'))
                    ->state(fn (User $record): string => self::getOperationalPlaceholder($record)),
                TextColumn::make('created_at')->label(__('backoffice.users.fields.created_at'))->dateTime(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->headerActions([
                Action::make('inviteUsers')
                    ->label(__('backoffice.users.actions.invite'))
                    ->icon('heroicon-o-envelope')
                    ->schema([
                        Radio::make('mode')
                            ->label(__('backoffice.users.invites.mode_label'))
                            ->options([
                                'manual' => __('backoffice.users.invites.modes.manual'),
                                'csv' => __('backoffice.users.invites.modes.csv'),
                            ])
                            ->default('manual')
                            ->required()
                            ->live(),
                        Textarea::make('manual_emails')
                            ->label(__('backoffice.users.invites.manual_emails'))
                            ->placeholder(__('backoffice.users.invites.manual_placeholder'))
                            ->rows(4)
                            ->visible(fn (Get $get): bool => $get('mode') === 'manual'),
                        FileUpload::make('csv_file')
                            ->label(__('backoffice.users.invites.csv_file'))
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'application/vnd.ms-excel',
                            ])
                            ->storeFiles(false)
                            ->visible(fn (Get $get): bool => $get('mode') === 'csv'),
                    ])
                    ->action(function (array $data): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        if (($data['mode'] ?? 'manual') === 'csv') {
                            $csvFile = $data['csv_file'] ?? null;

                            if (! $csvFile instanceof TemporaryUploadedFile && ! $csvFile instanceof UploadedFile) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('backoffice.users.invites.notifications.no_csv'))
                                    ->send();

                                return;
                            }

                            $emails = self::extractEmailsFromCsv($csvFile->getRealPath());

                            if ($emails === []) {
                                Notification::make()
                                    ->danger()
                                    ->title(__('backoffice.users.invites.notifications.no_valid_emails'))
                                    ->send();

                                return;
                            }

                            ProcessUserInvitationBatchJob::dispatch($emails, $actorUser->getKey());

                            Notification::make()
                                ->success()
                                ->title(__('backoffice.users.invites.notifications.queued'))
                                ->send();

                            return;
                        }

                        $manualEmails = self::extractEmailsFromText((string) ($data['manual_emails'] ?? ''));

                        if ($manualEmails === []) {
                            Notification::make()
                                ->danger()
                                ->title(__('backoffice.users.invites.notifications.no_valid_emails'))
                                ->send();

                            return;
                        }

                        if (count($manualEmails) > 3) {
                            Notification::make()
                                ->danger()
                                ->title(__('backoffice.users.invites.notifications.too_many_manual'))
                                ->send();

                            return;
                        }

                        $createdInvitations = app(CreateUserInvitationsAction::class)->execute($manualEmails, $actorUser);

                        Notification::make()
                            ->success()
                            ->title(trans_choice('backoffice.users.invites.notifications.created', count($createdInvitations), [
                                'count' => count($createdInvitations),
                            ]))
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('viewUserCard')
                    ->label(__('backoffice.users.actions.view_card'))
                    ->icon('heroicon-o-identification')
                    ->url(fn (User $record): string => static::getUrl('view', ['record' => $record])),
                Action::make('sendMessage')
                    ->label(__('backoffice.users.actions.send_message'))
                    ->icon('heroicon-o-paper-airplane')
                    ->url(fn (User $record): string => MessageRoomResource::getUrl('create', ['user' => $record->getKey()])),
                Action::make('banUser')
                    ->label(__('backoffice.users.actions.ban'))
                    ->icon('heroicon-o-no-symbol')
                    ->color('danger')
                    ->visible(fn (User $record): bool => self::canManageRecord($record))
                    ->fillForm(fn (User $record): array => [
                        'ban_type' => BanType::Temporary->value,
                        'emails' => array_values(array_filter([$record->email])),
                        'phones' => array_values(array_filter([$record->phone_number])),
                        'ips' => array_values(array_filter([request()->ip()])),
                    ])
                    ->schema([
                        Radio::make('ban_type')
                            ->label(__('backoffice.users.ban.type'))
                            ->options([
                                BanType::Ip->value => __('backoffice.users.ban.types.ip'),
                                BanType::Temporary->value => __('backoffice.users.ban.types.temporary'),
                                BanType::Permanent->value => __('backoffice.users.ban.types.permanent'),
                            ])
                            ->default(BanType::Temporary->value)
                            ->required()
                            ->live(),
                        DateTimePicker::make('ends_at')
                            ->label(__('backoffice.users.ban.ends_at'))
                            ->seconds(false)
                            ->minDate(now()->addYears(3))
                            ->visible(fn (Get $get): bool => in_array($get('ban_type'), [BanType::Ip->value, BanType::Temporary->value], true)),
                        TagsInput::make('emails')
                            ->label(__('backoffice.restrictions.fields.emails'))
                            ->nestedRecursiveRules(['email']),
                        TagsInput::make('phones')
                            ->label(__('backoffice.restrictions.fields.phones')),
                        TagsInput::make('ips')
                            ->label(__('backoffice.restrictions.fields.ips'))
                            ->nestedRecursiveRules(['ip']),
                        Textarea::make('reason')
                            ->label(__('backoffice.users.ban.reason'))
                            ->required()
                            ->rows(4),
                    ])
                    ->action(function (array $data, User $record): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        app(BanUserAction::class)->execute(
                            targetUser: $record,
                            actorUser: $actorUser,
                            banType: BanType::from((string) $data['ban_type']),
                            reason: (string) $data['reason'],
                            emails: $data['emails'] ?? [],
                            phones: $data['phones'] ?? [],
                            ips: $data['ips'] ?? [],
                            endsAt: $data['ends_at'] ?? null,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.users.notifications.banned'))
                            ->send();
                    }),
                Action::make('freezeUser')
                    ->label(__('backoffice.users.actions.freeze'))
                    ->icon('heroicon-o-pause-circle')
                    ->color('warning')
                    ->visible(fn (User $record): bool => self::canManageRecord($record) && ! $record->is_frozen)
                    ->fillForm(fn (User $record): array => [
                        'duration' => FreezeDuration::OneMonth->value,
                        'emails' => array_values(array_filter([$record->email])),
                        'phones' => array_values(array_filter([$record->phone_number])),
                        'ips' => [],
                    ])
                    ->schema([
                        Radio::make('duration')
                            ->label(__('backoffice.users.freeze.duration'))
                            ->options([
                                FreezeDuration::OneMonth->value => __('backoffice.users.freeze.durations.one_month'),
                                FreezeDuration::HalfYear->value => __('backoffice.users.freeze.durations.half_year'),
                                FreezeDuration::OneYear->value => __('backoffice.users.freeze.durations.one_year'),
                                FreezeDuration::Permanent->value => __('backoffice.users.freeze.durations.permanent'),
                            ])
                            ->default(FreezeDuration::OneMonth->value)
                            ->required(),
                        TagsInput::make('emails')
                            ->label(__('backoffice.restrictions.fields.emails'))
                            ->nestedRecursiveRules(['email']),
                        TagsInput::make('phones')
                            ->label(__('backoffice.restrictions.fields.phones')),
                        TagsInput::make('ips')
                            ->label(__('backoffice.restrictions.fields.ips'))
                            ->nestedRecursiveRules(['ip']),
                        Textarea::make('reason')
                            ->label(__('backoffice.users.freeze.reason'))
                            ->required()
                            ->rows(4),
                    ])
                    ->action(function (array $data, User $record): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        app(FreezeUserAction::class)->execute(
                            targetUser: $record,
                            actorUser: $actorUser,
                            freezeDuration: FreezeDuration::from((string) $data['duration']),
                            reason: (string) $data['reason'],
                            emails: $data['emails'] ?? [],
                            phones: $data['phones'] ?? [],
                            ips: $data['ips'] ?? [],
                        );

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.users.notifications.frozen'))
                            ->send();
                    }),
                Action::make('unfreezeUser')
                    ->label(__('backoffice.users.actions.unfreeze'))
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (User $record): bool => self::canManageRecord($record) && $record->is_frozen)
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        app(UnfreezeUserAction::class)->execute(
                            targetUser: $record,
                            actorUser: $actorUser,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.users.notifications.unfrozen'))
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('sendBulkMessage')
                        ->label(__('backoffice.users.actions.send_bulk_message'))
                        ->icon('heroicon-o-paper-airplane')
                        ->action(function ($records, $livewire): void {
                            $userIds = collect($records)
                                ->map(fn (User $user): string => (string) $user->getKey())
                                ->filter()
                                ->implode(',');

                            $livewire->redirect(MessageRoomResource::getUrl('create', [
                                'users' => $userIds,
                            ]));
                        }),
                ]),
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
            'view' => ViewUser::route('/{record}'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    public static function canView(Model $record): bool
    {
        return auth()->user() instanceof User
            && auth()->user()->role?->isBackoffice() === true;
    }

    public static function canEdit(Model $record): bool
    {
        return $record instanceof User && self::canManageRecord($record);
    }

    public static function canManageRecord(User $record): bool
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return false;
        }

        if ($actor->role === UserRole::Admin) {
            return true;
        }

        return $actor->role === UserRole::Support && ! $record->isStaff();
    }

    public static function canImpersonateRecord(User $record): bool
    {
        $actor = auth()->user();

        return $actor instanceof User
            && $actor->role === UserRole::Admin
            && ! $actor->is($record);
    }

    public static function getUserTypeLabel(User $record): string
    {
        if ($record->role === UserRole::Admin) {
            return __('backoffice.users.types.management_admin');
        }

        if ($record->role === UserRole::Support) {
            return __('backoffice.users.types.management_support');
        }

        return match ($record->persona_type) {
            PersonaType::Delivery => __('backoffice.users.types.delivery'),
            PersonaType::Business => __('backoffice.users.types.business'),
            default => __('backoffice.users.types.regular'),
        };
    }

    public static function getUserTypeColor(User $record): string
    {
        if ($record->role === UserRole::Admin) {
            return 'warning';
        }

        if ($record->role === UserRole::Support) {
            return 'info';
        }

        return match ($record->persona_type) {
            PersonaType::Delivery => 'success',
            PersonaType::Business => 'info',
            default => 'gray',
        };
    }

    public static function getSubscriptionStatusLabel(User $record): string
    {
        if ($record->isStaff()) {
            return __('backoffice.users.values.not_relevant');
        }

        $subscription = $record->getLatestSubscriptionRecord();

        if ($subscription === null) {
            return __('backoffice.users.values.free');
        }

        return __('backoffice.users.subscription_statuses.'.str($subscription->status?->value ?? SubscriptionStatus::Active->value)->lower()->value());
    }

    public static function getSubscriptionStatusColor(User $record): string
    {
        if ($record->isStaff()) {
            return 'gray';
        }

        return match ($record->getLatestSubscriptionRecord()?->status) {
            SubscriptionStatus::Active => 'success',
            SubscriptionStatus::Paused => 'warning',
            SubscriptionStatus::Canceled => 'danger',
            default => 'gray',
        };
    }

    public static function getOperationalPlaceholder(User $record): string
    {
        if ($record->isStaff()) {
            return __('backoffice.users.values.not_relevant');
        }

        return __('backoffice.users.values.empty_metric');
    }

    private static function resolveRoleValue(UserRole|string|null $state): string
    {
        if ($state instanceof UserRole) {
            return $state->value;
        }

        return $state ?? UserRole::User->value;
    }

    public static function resolveStatusValue(UserStatus|string|null $state): string
    {
        if ($state instanceof UserStatus) {
            return $state->value;
        }

        return $state ?? UserStatus::Active->value;
    }

    private static function normalizeSortDirection(string $direction): string
    {
        return $direction === 'desc' ? 'desc' : 'asc';
    }

    private static function resolvePersonaValue(PersonaType|string|null $state): string
    {
        if ($state instanceof PersonaType) {
            return $state->value;
        }

        return $state ?? 'unknown';
    }

    /**
     * @return list<string>
     */
    private static function extractEmailsFromText(string $value): array
    {
        return collect(preg_split('/[\s,;]+/', $value) ?: [])
            ->map(fn (string $email): string => str($email)->trim()->lower()->value())
            ->filter(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return list<string>
     */
    private static function extractEmailsFromCsv(string|false $path): array
    {
        if ($path === false || ! is_file($path)) {
            return [];
        }

        $emails = [];

        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $columns = str_getcsv($line);
            $candidate = $columns[0] ?? null;

            if (! is_string($candidate)) {
                continue;
            }

            $candidate = str($candidate)->trim()->lower()->value();

            if (filter_var($candidate, FILTER_VALIDATE_EMAIL) !== false) {
                $emails[] = $candidate;
            }
        }

        return array_values(array_unique($emails));
    }
}
