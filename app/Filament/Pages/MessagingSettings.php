<?php

namespace App\Filament\Pages;

use App\Actions\Messaging\PruneMessagingContentAction;
use App\Enums\MessageModerationEscalationAction;
use App\Enums\MessagingRetentionWindow;
use App\Enums\UserRole;
use App\Models\SystemSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MessagingSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 41;

    protected static string|\UnitEnum|null $navigationGroup = 'משתמשים';

    protected string $view = 'filament.pages.messaging-settings';

    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->role === UserRole::Admin, 403);

        $settings = $this->getSettingsRecord();
        $rules = $settings->messagingReportReactionRules();

        $this->form->fill([
            'messaging_retention_days' => (int) ($settings->messaging_retention_days?->value ?? MessagingRetentionWindow::default()->value),
            'messaging_report_reaction_window_minutes' => (int) ($settings->messaging_report_reaction_window_minutes ?? 1440),
            'messaging_phone_enabled' => (bool) ($rules['phone']['enabled'] ?? true),
            'messaging_phone_threshold' => (int) ($rules['phone']['threshold'] ?? 3),
            'messaging_phone_action' => $rules['phone']['action'] ?? MessageModerationEscalationAction::Warning->value,
            'messaging_email_enabled' => (bool) ($rules['email']['enabled'] ?? true),
            'messaging_email_threshold' => (int) ($rules['email']['threshold'] ?? 3),
            'messaging_email_action' => $rules['email']['action'] ?? MessageModerationEscalationAction::Warning->value,
            'messaging_card_enabled' => (bool) ($rules['card']['enabled'] ?? true),
            'messaging_card_threshold' => (int) ($rules['card']['threshold'] ?? 1),
            'messaging_card_action' => $rules['card']['action'] ?? MessageModerationEscalationAction::Freeze->value,
        ]);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    public static function getNavigationLabel(): string
    {
        return 'הגדרות הודעות';
    }

    public function getTitle(): string
    {
        return 'הגדרות הודעות';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->schema([
                Section::make('שמירה וניקוי')
                    ->schema([
                        Select::make('messaging_retention_days')
                            ->label('חלון שמירה')
                            ->options(collect(MessagingRetentionWindow::cases())->mapWithKeys(fn (MessagingRetentionWindow $window): array => [
                                $window->value => (string) $window->value,
                            ])->all())
                            ->required(),
                        TextInput::make('messaging_report_reaction_window_minutes')
                            ->label('חלון תגובת דיווח (בדקות)')
                            ->numeric()
                            ->required(),
                    ]),
                Section::make('תגובת דיווח')
                    ->schema([
                        Toggle::make('messaging_phone_enabled')
                            ->label('בדיקת טלפון'),
                        TextInput::make('messaging_phone_threshold')
                            ->label('סף ניסיונות לטלפון')
                            ->numeric()
                            ->required(),
                        Select::make('messaging_phone_action')
                            ->label('הסלמה לטלפון')
                            ->options($this->messagingActionOptions())
                            ->required(),
                        Toggle::make('messaging_email_enabled')
                            ->label('בדיקת אימייל'),
                        TextInput::make('messaging_email_threshold')
                            ->label('סף ניסיונות לאימייל')
                            ->numeric()
                            ->required(),
                        Select::make('messaging_email_action')
                            ->label('הסלמה לאימייל')
                            ->options($this->messagingActionOptions())
                            ->required(),
                        Toggle::make('messaging_card_enabled')
                            ->label('בדיקת כרטיס'),
                        TextInput::make('messaging_card_threshold')
                            ->label('סף ניסיונות לכרטיס')
                            ->numeric()
                            ->required(),
                        Select::make('messaging_card_action')
                            ->label('הסלמה לכרטיס')
                            ->options($this->messagingActionOptions())
                            ->required(),
                        TextInput::make('messaging_system_password')
                            ->label('סיסמת מערכת')
                            ->password()
                            ->revealable()
                            ->dehydrated(false)
                            ->required(),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        if (! hash_equals((string) config('messaging.system_password'), (string) ($data['messaging_system_password'] ?? ''))) {
            Notification::make()
                ->warning()
                ->title('סיסמת המערכת אינה תקינה')
                ->send();

            return;
        }

        $settings = $this->getSettingsRecord();

        $settings->fill([
            'messaging_retention_days' => (int) $data['messaging_retention_days'],
            'messaging_report_reaction_window_minutes' => (int) $data['messaging_report_reaction_window_minutes'],
            'messaging_report_reaction_rules' => [
                'phone' => [
                    'enabled' => (bool) ($data['messaging_phone_enabled'] ?? true),
                    'threshold' => (int) ($data['messaging_phone_threshold'] ?? 3),
                    'action' => $data['messaging_phone_action'] ?? MessageModerationEscalationAction::Warning->value,
                ],
                'email' => [
                    'enabled' => (bool) ($data['messaging_email_enabled'] ?? true),
                    'threshold' => (int) ($data['messaging_email_threshold'] ?? 3),
                    'action' => $data['messaging_email_action'] ?? MessageModerationEscalationAction::Warning->value,
                ],
                'card' => [
                    'enabled' => (bool) ($data['messaging_card_enabled'] ?? true),
                    'threshold' => (int) ($data['messaging_card_threshold'] ?? 1),
                    'action' => $data['messaging_card_action'] ?? MessageModerationEscalationAction::Freeze->value,
                ],
            ],
            'updated_by_id' => auth()->id(),
        ])->save();

        try {
            activity()
                ->useLogName('messaging')
                ->causer(auth()->user())
                ->performedOn($settings)
                ->event('updated')
                ->log('messaging.settings_updated');
        } catch (\Throwable $exception) {
            report($exception);
        }

        Notification::make()
            ->success()
            ->title('הגדרות ההודעות נשמרו')
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('forceFlushMessaging')
                ->label('איפוס חירום')
                ->color('danger')
                ->schema([
                    TextInput::make('system_password')
                        ->label('סיסמת מערכת')
                        ->password()
                        ->revealable()
                        ->required(),
                ])
                ->action(function (array $data): void {
                    if (! hash_equals((string) config('messaging.system_password'), (string) ($data['system_password'] ?? ''))) {
                        Notification::make()
                            ->warning()
                            ->title('סיסמת המערכת אינה תקינה')
                            ->send();

                        return;
                    }

                    app(PruneMessagingContentAction::class)->execute(true);

                    $settings = $this->getSettingsRecord();
                    $settings->forceFill([
                        'messaging_force_flush_last_run_at' => now(),
                        'updated_by_id' => auth()->id(),
                    ])->save();

                    try {
                        activity()
                            ->useLogName('messaging')
                            ->causer(auth()->user())
                            ->performedOn($settings)
                            ->event('force_flushed')
                            ->log('messaging.force_flushed');
                    } catch (\Throwable $exception) {
                        report($exception);
                    }

                    Notification::make()
                        ->success()
                        ->title('האיפוס הושלם')
                        ->send();
                }),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messagingActionOptions(): array
    {
        return collect(MessageModerationEscalationAction::cases())->mapWithKeys(fn (MessageModerationEscalationAction $action): array => [
            $action->value => $action->value,
        ])->all();
    }

    private function getSettingsRecord(): SystemSetting
    {
        $settings = SystemSetting::query()->first();

        if ($settings !== null) {
            return $settings;
        }

        return SystemSetting::query()->create([
            'platform_name' => config('platform.name'),
        ]);
    }
}
