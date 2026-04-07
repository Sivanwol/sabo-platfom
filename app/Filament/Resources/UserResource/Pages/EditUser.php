<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\AuditActionKey;
use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\UserResource;
use App\Models\User;
use App\Services\Observability\AuditLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    /**
     * @var array<string, mixed>
     */
    protected array $auditSnapshot = [];

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var User $user */
        $user = $this->getRecord()->loadMissing('profile');
        $this->auditSnapshot = $this->buildAuditSnapshot($user);

        $actor = auth()->user();

        if ($actor instanceof User) {
            app(AuditLogger::class)->log(
                actor: $actor,
                actionKey: AuditActionKey::UserEditOpened->value,
                title: 'User edit opened',
                entityType: User::class,
                entityId: (string) $user->getKey(),
                changeSummary: [
                    'target_name' => $user->name,
                ],
            );
        }
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->schema([
                Section::make(__('backoffice.users.card.sections.identity'))
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label(__('backoffice.users.fields.name'))
                            ->required()
                            ->maxLength(255),
                        TextInput::make('city')
                            ->label(__('backoffice.users.fields.city'))
                            ->maxLength(255),
                        TextInput::make('email')
                            ->label(__('backoffice.users.fields.email'))
                            ->email()
                            ->disabled(),
                        TextInput::make('phone_number')
                            ->label(__('backoffice.users.fields.phone_number'))
                            ->disabled(),
                        Select::make('persona_type')
                            ->label(__('backoffice.users.fields.persona_type'))
                            ->options(collect(PersonaType::cases())->mapWithKeys(fn (PersonaType $personaType): array => [
                                $personaType->value => __('backoffice.personas.'.$personaType->value),
                            ])->all()),
                        Select::make('status')
                            ->label(__('backoffice.users.fields.status'))
                            ->options(collect(UserStatus::cases())->mapWithKeys(fn (UserStatus $status): array => [
                                $status->value => __('backoffice.statuses.'.$status->value),
                            ])->all())
                            ->required(),
                        Select::make('role')
                            ->label(__('backoffice.users.fields.role'))
                            ->visible(fn (): bool => auth()->user()?->role === UserRole::Admin)
                            ->options(collect(UserRole::cases())->mapWithKeys(fn (UserRole $role): array => [
                                $role->value => __('backoffice.roles.'.$role->value),
                            ])->all())
                            ->required(),
                        TextInput::make('first_name')
                            ->label(__('backoffice.users.fields.first_name'))
                            ->maxLength(255),
                        TextInput::make('last_name')
                            ->label(__('backoffice.users.fields.last_name'))
                            ->maxLength(255),
                        TextInput::make('country_code')
                            ->label(__('backoffice.users.fields.country_code'))
                            ->maxLength(8),
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var User $record */
        $record = $this->getRecord()->loadMissing('profile');

        return [
            ...$data,
            'city' => $record->profile?->city,
            'first_name' => $record->profile?->first_name,
            'last_name' => $record->profile?->last_name,
            'country_code' => $record->profile?->country_code,
        ];
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var User $record */
        $record->fill([
            'name' => $data['name'],
            'persona_type' => $data['persona_type'] ?: null,
            'status' => $data['status'],
        ]);

        if (array_key_exists('role', $data) && auth()->user()?->role === UserRole::Admin) {
            $record->role = $data['role'];
        }

        $record->save();

        $record->profile()->updateOrCreate(
            ['user_id' => $record->getKey()],
            [
                'first_name' => $data['first_name'] ?: null,
                'last_name' => $data['last_name'] ?: null,
                'country_code' => $data['country_code'] ?: null,
                'city' => $data['city'] ?: null,
            ],
        );

        return $record;
    }

    protected function afterSave(): void
    {
        /** @var User $user */
        $user = $this->getRecord()->fresh(['profile']);
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return;
        }

        $currentSnapshot = $this->buildAuditSnapshot($user);
        $diff = [];

        foreach ($currentSnapshot as $key => $value) {
            if (($this->auditSnapshot[$key] ?? null) !== $value) {
                $diff[$key] = [
                    'from' => $this->auditSnapshot[$key] ?? null,
                    'to' => $value,
                ];
            }
        }

        app(AuditLogger::class)->log(
            actor: $actor,
            actionKey: AuditActionKey::UserUpdated->value,
            title: 'User updated',
            entityType: User::class,
            entityId: (string) $user->getKey(),
            changeSummary: $diff,
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('close')
                ->label(__('backoffice.users.actions.close'))
                ->color('gray')
                ->icon('heroicon-o-x-mark')
                ->action(function (): void {
                    $actor = auth()->user();

                    if ($actor instanceof User) {
                        app(AuditLogger::class)->log(
                            actor: $actor,
                            actionKey: AuditActionKey::UserEditCancelled->value,
                            title: 'User edit cancelled',
                            entityType: User::class,
                            entityId: (string) $this->getRecord()->getKey(),
                        );
                    }

                    $this->redirect(UserResource::getUrl('view', ['record' => $this->getRecord()]));
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return UserResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildAuditSnapshot(User $user): array
    {
        return [
            'name' => $user->name,
            'role' => $user->role?->value,
            'status' => $user->status?->value,
            'persona_type' => $user->persona_type?->value,
            'first_name' => $user->profile?->first_name,
            'last_name' => $user->profile?->last_name,
            'country_code' => $user->profile?->country_code,
            'city' => $user->profile?->city,
        ];
    }
}
