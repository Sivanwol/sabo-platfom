<?php

namespace App\Livewire\Backoffice;

use App\Actions\Users\BuildAccessRestrictionCsvAction;
use App\Actions\Users\DeleteAccessRestrictionCaseAction;
use App\Actions\Users\ImportAccessRestrictionCasesAction;
use App\Actions\Users\UnfreezeUserAction;
use App\Actions\Users\UpsertAccessRestrictionCaseAction;
use App\Enums\BanType;
use App\Enums\RestrictionIdentifierType;
use App\Enums\RestrictionType;
use App\Enums\TablePaginationOption;
use App\Enums\UserStatus;
use App\Filament\Resources\UserResource;
use App\Models\AccessRestrictionCase;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class RestrictedUserCasesTable extends Tables\TableComponent
{
    public function table(Table $table): Table
    {
        return $table
            ->query(
                AccessRestrictionCase::query()
                    ->with(['user', 'identifiers'])
                    ->currentlyActive(),
            )
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('backoffice.restrictions.fields.user_name'))
                    ->placeholder('—')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_id')
                    ->label(__('backoffice.restrictions.fields.user_id'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('restriction_type')
                    ->label(__('backoffice.restrictions.fields.restriction_type'))
                    ->formatStateUsing(fn ($state): string => __('backoffice.restrictions.types.'.($state?->value ?? $state)))
                    ->badge(),
                Tables\Columns\TextColumn::make('user.status')
                    ->label(__('backoffice.restrictions.fields.user_status'))
                    ->state(fn (AccessRestrictionCase $record): string => $record->user?->status?->value ?? '—')
                    ->formatStateUsing(function (string $state, AccessRestrictionCase $record): string {
                        if (! $record->user instanceof User) {
                            return '—';
                        }

                        return __('backoffice.statuses.'.UserResource::resolveStatusValue($state));
                    })
                    ->color(function (string $state, AccessRestrictionCase $record): string {
                        if (! $record->user instanceof User) {
                            return 'gray';
                        }

                        return match (UserResource::resolveStatusValue($state)) {
                            UserStatus::Active->value => 'success',
                            UserStatus::Banned->value => 'danger',
                            UserStatus::Frozen->value => 'warning',
                            UserStatus::PendingGdprDelete->value => 'info',
                            UserStatus::Anonymized->value => 'gray',
                            default => 'gray',
                        };
                    })
                    ->badge(),
                Tables\Columns\TextColumn::make('reason')
                    ->label(__('backoffice.restrictions.fields.reason'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('emails_summary')
                    ->label(__('backoffice.restrictions.fields.emails'))
                    ->toggleable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('identifiers', fn (Builder $identifierQuery) => $identifierQuery->where('identifier_type', 'email')->where('normalized_value', 'like', '%'.str($search)->lower()->value().'%'))),
                Tables\Columns\TextColumn::make('phones_summary')
                    ->label(__('backoffice.restrictions.fields.phones'))
                    ->toggleable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('identifiers', fn (Builder $identifierQuery) => $identifierQuery->where('identifier_type', 'phone')->where('normalized_value', 'like', '%'.preg_replace('/\D+/', '', $search).'%'))),
                Tables\Columns\TextColumn::make('ips_summary')
                    ->label(__('backoffice.restrictions.fields.ips'))
                    ->toggleable()
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('identifiers', fn (Builder $identifierQuery) => $identifierQuery->where('identifier_type', 'ip')->where('normalized_value', 'like', '%'.str($search)->lower()->value().'%'))),
                Tables\Columns\TextColumn::make('starts_at')
                    ->label(__('backoffice.restrictions.fields.starts_at'))
                    ->dateTime(),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label(__('backoffice.restrictions.fields.ends_at'))
                    ->placeholder('—')
                    ->dateTime(),
            ])
            ->defaultPaginationPageOption(TablePaginationOption::defaultValue())
            ->paginationPageOptions(TablePaginationOption::values())
            ->headerActions([
                Action::make('downloadTemplate')
                    ->label(__('backoffice.restrictions.actions.download_template'))
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        $csv = app(BuildAccessRestrictionCsvAction::class)->template();

                        return response()->streamDownload(function () use ($csv): void {
                            echo $csv;
                        }, 'restriction-cases-template.csv', [
                            'Content-Type' => 'text/csv',
                        ]);
                    }),
                Action::make('exportCsv')
                    ->label(__('backoffice.restrictions.actions.export'))
                    ->icon('heroicon-o-document-arrow-down')
                    ->action(function () {
                        $csv = app(BuildAccessRestrictionCsvAction::class)->export($this->getExportRecords());

                        return response()->streamDownload(function () use ($csv): void {
                            echo $csv;
                        }, 'restriction-cases.csv', [
                            'Content-Type' => 'text/csv',
                        ]);
                    }),
                Action::make('importCsv')
                    ->label(__('backoffice.restrictions.actions.import'))
                    ->icon('heroicon-o-arrow-up-tray')
                    ->schema([
                        FileUpload::make('csv_file')
                            ->label(__('backoffice.restrictions.fields.csv_file'))
                            ->acceptedFileTypes([
                                'text/csv',
                                'text/plain',
                                'application/csv',
                                'application/vnd.ms-excel',
                            ])
                            ->storeFiles(false)
                            ->required(),
                    ])
                    ->action(function (array $data): void {
                        $actorUser = auth()->user();
                        $csvFile = $data['csv_file'] ?? null;

                        if (! $actorUser instanceof User || (! $csvFile instanceof TemporaryUploadedFile && ! $csvFile instanceof UploadedFile)) {
                            return;
                        }

                        try {
                            app(ImportAccessRestrictionCasesAction::class)->execute($csvFile, $actorUser);
                        } catch (ValidationException $exception) {
                            $this->notifyValidationFailure($exception);

                            throw $exception;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.restrictions.notifications.imported'))
                            ->send();
                    }),
                Action::make('createCase')
                    ->label(__('backoffice.restrictions.actions.create'))
                    ->icon('heroicon-o-plus')
                    ->schema($this->getCaseSchema())
                    ->action(function (array $data): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        try {
                            app(UpsertAccessRestrictionCaseAction::class)->execute(
                                restrictionCase: null,
                                targetUser: filled($data['user_id'] ?? null) ? User::query()->find($data['user_id']) : null,
                                actorUser: $actorUser,
                                restrictionType: RestrictionType::from((string) $data['restriction_type']),
                                reason: (string) $data['reason'],
                                emails: $data['emails'] ?? [],
                                phones: $data['phones'] ?? [],
                                ips: $data['ips'] ?? [],
                                banType: filled($data['ban_type'] ?? null) ? BanType::from((string) $data['ban_type']) : null,
                                startsAt: $data['starts_at'] ?? null,
                                endsAt: $data['ends_at'] ?? null,
                            );
                        } catch (ValidationException $exception) {
                            $this->notifyValidationFailure($exception);

                            throw $exception;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.restrictions.notifications.saved'))
                            ->send();
                    }),
            ])
            ->recordActions([
                Action::make('viewCase')
                    ->label(__('backoffice.restrictions.actions.view'))
                    ->icon('heroicon-o-eye')
                    ->modalSubmitAction(false)
                    ->schema([
                        Placeholder::make('user_status')
                            ->label(__('backoffice.restrictions.fields.user_status'))
                            ->content(function (AccessRestrictionCase $record): string {
                                if (! $record->user instanceof User) {
                                    return '—';
                                }

                                return __('backoffice.statuses.'.UserResource::resolveStatusValue($record->user->status));
                            }),
                        Placeholder::make('reason')
                            ->label(__('backoffice.restrictions.fields.reason'))
                            ->content(fn (AccessRestrictionCase $record): string => $record->reason),
                        Placeholder::make('emails')
                            ->label(__('backoffice.restrictions.fields.emails'))
                            ->content(fn (AccessRestrictionCase $record): string => $record->emails_summary ?: '—'),
                        Placeholder::make('phones')
                            ->label(__('backoffice.restrictions.fields.phones'))
                            ->content(fn (AccessRestrictionCase $record): string => $record->phones_summary ?: '—'),
                        Placeholder::make('ips')
                            ->label(__('backoffice.restrictions.fields.ips'))
                            ->content(fn (AccessRestrictionCase $record): string => $record->ips_summary ?: '—'),
                        Placeholder::make('freeze_release_state')
                            ->label(__('backoffice.restrictions.fields.freeze_release_state'))
                            ->visible(fn (AccessRestrictionCase $record): bool => $record->restriction_type === RestrictionType::Freeze && $record->user instanceof User)
                            ->content(function (AccessRestrictionCase $record): string {
                                if (! $record->user instanceof User) {
                                    return '—';
                                }

                                return $record->user->is_frozen
                                    ? __('backoffice.restrictions.values.can_release_freeze')
                                    : __('backoffice.restrictions.values.freeze_already_released');
                            }),
                    ]),
                Action::make('releaseFrozenUser')
                    ->label(__('backoffice.restrictions.actions.release_frozen_user'))
                    ->icon('heroicon-o-lock-open')
                    ->color('success')
                    ->visible(fn (AccessRestrictionCase $record): bool => $this->canReleaseFrozenUser($record))
                    ->requiresConfirmation()
                    ->action(function (AccessRestrictionCase $record): void {
                        $actorUser = auth()->user();
                        $targetUser = $record->user;

                        if (! $actorUser instanceof User || ! $targetUser instanceof User || ! UserResource::canManageRecord($targetUser) || ! $targetUser->is_frozen) {
                            return;
                        }

                        app(UnfreezeUserAction::class)->execute(
                            targetUser: $targetUser,
                            actorUser: $actorUser,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.users.notifications.unfrozen'))
                            ->send();
                    }),
                Action::make('editCase')
                    ->label(__('backoffice.restrictions.actions.edit'))
                    ->icon('heroicon-o-pencil-square')
                    ->fillForm(fn (AccessRestrictionCase $record): array => [
                        'user_id' => $record->user_id,
                        'restriction_type' => $record->restriction_type?->value,
                        'ban_type' => $record->ban_type?->value,
                        'reason' => $record->reason,
                        'starts_at' => $record->starts_at,
                        'ends_at' => $record->ends_at,
                        'emails' => $record->getIdentifiersByType(RestrictionIdentifierType::Email)->pluck('display_value')->values()->all(),
                        'phones' => $record->getIdentifiersByType(RestrictionIdentifierType::Phone)->pluck('display_value')->values()->all(),
                        'ips' => $record->getIdentifiersByType(RestrictionIdentifierType::Ip)->pluck('display_value')->values()->all(),
                    ])
                    ->schema($this->getCaseSchema())
                    ->action(function (array $data, AccessRestrictionCase $record): void {
                        $actorUser = auth()->user();

                        if (! $actorUser instanceof User) {
                            return;
                        }

                        try {
                            app(UpsertAccessRestrictionCaseAction::class)->execute(
                                restrictionCase: $record,
                                targetUser: filled($data['user_id'] ?? null) ? User::query()->find($data['user_id']) : null,
                                actorUser: $actorUser,
                                restrictionType: RestrictionType::from((string) $data['restriction_type']),
                                reason: (string) $data['reason'],
                                emails: $data['emails'] ?? [],
                                phones: $data['phones'] ?? [],
                                ips: $data['ips'] ?? [],
                                banType: filled($data['ban_type'] ?? null) ? BanType::from((string) $data['ban_type']) : null,
                                startsAt: $data['starts_at'] ?? null,
                                endsAt: $data['ends_at'] ?? null,
                            );
                        } catch (ValidationException $exception) {
                            $this->notifyValidationFailure($exception);

                            throw $exception;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.restrictions.notifications.saved'))
                            ->send();
                    }),
                Action::make('deleteCase')
                    ->label(__('backoffice.restrictions.actions.delete_case'))
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (AccessRestrictionCase $record): void {
                        app(DeleteAccessRestrictionCaseAction::class)->execute($record);

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.restrictions.notifications.deleted'))
                            ->send();
                    }),
                Action::make('deleteUserCases')
                    ->label(__('backoffice.restrictions.actions.delete_user_cases'))
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->visible(fn (AccessRestrictionCase $record): bool => filled($record->user_id))
                    ->requiresConfirmation()
                    ->action(function (AccessRestrictionCase $record): void {
                        AccessRestrictionCase::query()
                            ->where('user_id', $record->user_id)
                            ->get()
                            ->each(fn (AccessRestrictionCase $case) => app(DeleteAccessRestrictionCaseAction::class)->execute($case));

                        Notification::make()
                            ->success()
                            ->title(__('backoffice.restrictions.notifications.deleted_user_cases'))
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<int, Component>
     */
    private function getCaseSchema(): array
    {
        return [
            Select::make('user_id')
                ->label(__('backoffice.restrictions.fields.user_id'))
                ->searchable()
                ->options(User::query()->orderBy('name')->pluck('name', 'id')->all()),
            Select::make('restriction_type')
                ->label(__('backoffice.restrictions.fields.restriction_type'))
                ->options([
                    RestrictionType::Ban->value => __('backoffice.restrictions.types.ban'),
                    RestrictionType::Freeze->value => __('backoffice.restrictions.types.freeze'),
                ])
                ->default(RestrictionType::Ban->value)
                ->required()
                ->live(),
            Select::make('ban_type')
                ->label(__('backoffice.restrictions.fields.ban_type'))
                ->options([
                    BanType::Ip->value => __('backoffice.users.ban.types.ip'),
                    BanType::Temporary->value => __('backoffice.users.ban.types.temporary'),
                    BanType::Permanent->value => __('backoffice.users.ban.types.permanent'),
                ])
                ->visible(fn (Get $get): bool => $get('restriction_type') === RestrictionType::Ban->value),
            Textarea::make('reason')
                ->label(__('backoffice.restrictions.fields.reason'))
                ->required()
                ->rows(3),
            DateTimePicker::make('starts_at')
                ->label(__('backoffice.restrictions.fields.starts_at'))
                ->seconds(false),
            DateTimePicker::make('ends_at')
                ->label(__('backoffice.restrictions.fields.ends_at'))
                ->seconds(false),
            Placeholder::make('identifier_requirement')
                ->label(__('backoffice.restrictions.fields.identifier_requirement'))
                ->content(__('backoffice.restrictions.validation.minimum_identifier_types')),
            TagsInput::make('emails')
                ->label(__('backoffice.restrictions.fields.emails'))
                ->nestedRecursiveRules(['email']),
            TagsInput::make('phones')
                ->label(__('backoffice.restrictions.fields.phones')),
            TagsInput::make('ips')
                ->label(__('backoffice.restrictions.fields.ips'))
                ->nestedRecursiveRules(['ip']),
        ];
    }

    public function render(): View
    {
        return view('livewire.backoffice.restricted-user-cases-table');
    }

    /**
     * @return Collection<int, AccessRestrictionCase>
     */
    private function getExportRecords(): Collection
    {
        return $this->getFilteredTableQuery()
            ?->with(['user', 'identifiers'])
            ->get() ?? AccessRestrictionCase::query()
            ->with(['user', 'identifiers'])
            ->currentlyActive()
            ->get();
    }

    private function canReleaseFrozenUser(AccessRestrictionCase $record): bool
    {
        return $record->restriction_type === RestrictionType::Freeze
            && $record->user instanceof User
            && $record->user->is_frozen
            && UserResource::canManageRecord($record->user);
    }

    private function notifyValidationFailure(ValidationException $exception): void
    {
        $message = collect($exception->errors())
            ->flatten()
            ->filter(fn (mixed $value): bool => is_string($value) && filled($value))
            ->first() ?? __('backoffice.restrictions.notifications.validation_failed');

        Notification::make()
            ->danger()
            ->title(__('backoffice.restrictions.notifications.validation_failed'))
            ->body($message)
            ->send();
    }
}
