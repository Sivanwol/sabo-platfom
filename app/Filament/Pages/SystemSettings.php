<?php

namespace App\Filament\Pages;

use App\Models\SystemSetting;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SystemSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?int $navigationSort = 10;

    protected static string|\UnitEnum|null $navigationGroup = 'מערכת';

    protected string $view = 'filament.pages.system-settings';

    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->role?->isBackoffice(), 403);

        $settings = $this->getSettingsRecord();

        $this->form->fill([
            ...$settings->attributesToArray(),
        ]);
    }

    public static function getNavigationLabel(): string
    {
        return __('backoffice.system_settings.navigation');
    }

    public function getTitle(): string
    {
        return __('backoffice.system_settings.title');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->schema([
                Section::make(__('backoffice.system_settings.title'))
                    ->schema([
                        Toggle::make('maintenance_mode')
                            ->label(__('backoffice.system_settings.fields.maintenance_mode')),
                        TextInput::make('platform_name')
                            ->label(__('backoffice.system_settings.fields.platform_name'))
                            ->required(),
                        TextInput::make('contact_email')
                            ->label(__('backoffice.system_settings.fields.contact_email'))
                            ->email(),
                        TextInput::make('contact_phone')
                            ->label(__('backoffice.system_settings.fields.contact_phone'))
                            ->tel(),
                        TextInput::make('sales_email')
                            ->label(__('backoffice.system_settings.fields.sales_email'))
                            ->email(),
                        Textarea::make('system_message_he')
                            ->label(__('backoffice.system_settings.fields.system_message_he'))
                            ->rows(3),
                        Textarea::make('maintenance_messages_he')
                            ->label(__('backoffice.system_settings.fields.maintenance_message_he'))
                            ->rows(3),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $settings = $this->getSettingsRecord();

        $settings->fill([
            ...$data,
            'updated_by_id' => auth()->id(),
        ])->save();

        Notification::make()
            ->success()
            ->title(__('backoffice.system_settings.saved'))
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('telescope')
                ->label(__('backoffice.system_settings.actions.telescope'))
                ->color('gray')
                ->visible(fn (): bool => auth()->user()?->role?->value === 'admin')
                ->url(fn (): string => url(trim((string) config('telescope.path'), '/')))
                ->openUrlInNewTab(),
        ];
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
