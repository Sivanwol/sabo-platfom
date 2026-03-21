<?php

namespace App\Filament\Auth\Pages;

use Filament\Auth\Pages\Login as BaseLogin;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    public static string|Alignment $formActionsAlignment = Alignment::Center;

    protected string $view = 'filament.auth.pages.login';

    protected Width|string|null $maxContentWidth = Width::ScreenExtraLarge;

    protected array $extraBodyAttributes = [
        'class' => 'sabo-auth-body',
    ];

    public function getTitle(): string|Htmlable
    {
        return __('backoffice.auth.login.meta_title');
    }

    public function getHeading(): string|Htmlable|null
    {
        return null;
    }

    public function getSubheading(): string|Htmlable|null
    {
        return null;
    }

    public function hasLogo(): bool
    {
        return false;
    }

    protected function getEmailFormComponent(): Component
    {
        return TextInput::make('email')
            ->label(__('backoffice.auth.login.fields.email_label'))
            ->placeholder(__('backoffice.auth.login.fields.email_placeholder'))
            ->email()
            ->required()
            ->autocomplete()
            ->autofocus();
    }

    protected function getPasswordFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('backoffice.auth.login.fields.password_label'))
            ->placeholder(__('backoffice.auth.login.fields.password_placeholder'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required();
    }

    protected function getRememberFormComponent(): Component
    {
        return parent::getRememberFormComponent()
            ->label(__('backoffice.auth.login.fields.remember_label'));
    }
}
