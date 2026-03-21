<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Actions\Users\SendUserMessageAction;
use App\Enums\AuditActionKey;
use App\Filament\Resources\UserResource;
use App\Models\User;
use App\Services\Observability\AuditLogger;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    public function mount(int|string $record): void
    {
        parent::mount($record);

        $actor = auth()->user();

        if ($actor instanceof User) {
            app(AuditLogger::class)->log(
                actor: $actor,
                actionKey: AuditActionKey::UserCardViewed->value,
                title: 'User card viewed',
                entityType: User::class,
                entityId: (string) $this->getRecord()->getKey(),
                changeSummary: [
                    'target_name' => $this->getRecord()->name,
                ],
            );
        }
    }

    public function getTitle(): string
    {
        return (string) $this->getRecord()->name;
    }

    public function infolist(Schema $schema): Schema
    {
        /** @var User $record */
        $record = $this->getRecord();
        $subscription = $record->getLatestSubscriptionRecord();

        return $schema
            ->columns(3)
            ->components([
                Section::make(__('backoffice.users.card.sections.identity'))
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('backoffice.users.fields.name')),
                        TextEntry::make('email')
                            ->label(__('backoffice.users.fields.email')),
                        TextEntry::make('phone_number')
                            ->label(__('backoffice.users.fields.phone_number'))
                            ->placeholder('—'),
                        TextEntry::make('city')
                            ->label(__('backoffice.users.fields.city'))
                            ->state($record->profile?->city)
                            ->placeholder('—'),
                        TextEntry::make('user_type')
                            ->label(__('backoffice.users.fields.user_type'))
                            ->state(UserResource::getUserTypeLabel($record))
                            ->badge()
                            ->color(UserResource::getUserTypeColor($record)),
                        TextEntry::make('status')
                            ->label(__('backoffice.users.fields.status'))
                            ->state(__('backoffice.statuses.'.UserResource::resolveStatusValue($record->status)))
                            ->badge(),
                    ]),
                Section::make(__('backoffice.users.card.sections.profile'))
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('first_name')
                            ->label(__('backoffice.users.fields.first_name'))
                            ->state($record->profile?->first_name)
                            ->placeholder('—'),
                        TextEntry::make('last_name')
                            ->label(__('backoffice.users.fields.last_name'))
                            ->state($record->profile?->last_name)
                            ->placeholder('—'),
                        TextEntry::make('country_code')
                            ->label(__('backoffice.users.fields.country_code'))
                            ->state($record->profile?->country_code)
                            ->placeholder('—'),
                        TextEntry::make('created_at')
                            ->label(__('backoffice.users.fields.created_at'))
                            ->state(optional($record->created_at)?->toDateTimeString())
                            ->placeholder('—'),
                    ]),
                Section::make(__('backoffice.users.card.sections.subscription'))
                    ->columnSpan(1)
                    ->schema([
                        TextEntry::make('subscription_status')
                            ->label(__('backoffice.users.fields.subscription_status'))
                            ->state(UserResource::getSubscriptionStatusLabel($record))
                            ->badge()
                            ->color(UserResource::getSubscriptionStatusColor($record)),
                        TextEntry::make('plan_type')
                            ->label(__('backoffice.users.fields.subscription_plan'))
                            ->state($record->isStaff() ? __('backoffice.users.values.not_relevant') : ($subscription?->plan_type ?? __('backoffice.users.values.free')))
                            ->placeholder('—'),
                        TextEntry::make('renews_at')
                            ->label(__('backoffice.users.fields.subscription_renews_at'))
                            ->state($subscription?->renews_at?->toDateString())
                            ->placeholder('—'),
                        TextEntry::make('paused_at')
                            ->label(__('backoffice.users.fields.subscription_paused_at'))
                            ->state($subscription?->paused_at?->toDateString())
                            ->placeholder('—'),
                        TextEntry::make('canceled_at')
                            ->label(__('backoffice.users.fields.subscription_canceled_at'))
                            ->state($subscription?->canceled_at?->toDateString())
                            ->placeholder('—'),
                        TextEntry::make('credits_count')
                            ->label(__('backoffice.users.fields.credits_count'))
                            ->state(UserResource::getOperationalPlaceholder($record)),
                        TextEntry::make('active_deliveries_count')
                            ->label(__('backoffice.users.fields.active_deliveries_count'))
                            ->state(UserResource::getOperationalPlaceholder($record)),
                        TextEntry::make('active_extensions_count')
                            ->label(__('backoffice.users.fields.active_extensions_count'))
                            ->state(UserResource::getOperationalPlaceholder($record)),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        /** @var User $record */
        $record = $this->getRecord();

        return [
            Action::make('editUser')
                ->label(__('backoffice.users.actions.edit'))
                ->icon('heroicon-o-pencil-square')
                ->visible(UserResource::canManageRecord($record))
                ->url(UserResource::getUrl('edit', ['record' => $record])),
            Action::make('sendMessage')
                ->label(__('backoffice.users.actions.send_message'))
                ->icon('heroicon-o-paper-airplane')
                ->visible(UserResource::canManageRecord($record))
                ->schema([
                    TextInput::make('subject')
                        ->label(__('backoffice.users.message.subject'))
                        ->required()
                        ->maxLength(255),
                    Textarea::make('body')
                        ->label(__('backoffice.users.message.body'))
                        ->required()
                        ->rows(6),
                ])
                ->action(function (array $data) use ($record): void {
                    $actor = auth()->user();

                    if (! $actor instanceof User) {
                        return;
                    }

                    app(SendUserMessageAction::class)->execute(
                        actorUser: $actor,
                        targetUser: $record,
                        subject: (string) $data['subject'],
                        body: (string) $data['body'],
                    );

                    Notification::make()
                        ->success()
                        ->title(__('backoffice.users.notifications.message_sent'))
                        ->send();
                }),
            Action::make('impersonateUser')
                ->label(__('backoffice.users.actions.impersonate'))
                ->icon('heroicon-o-arrow-right-circle')
                ->visible(UserResource::canImpersonateRecord($record))
                ->url(route('platform.impersonation.start', ['user' => $record])),
        ];
    }
}
