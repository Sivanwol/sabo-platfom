<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PublicResetPasswordNotification extends Notification
{
    public function __construct(
        private readonly string $token,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('app.auth.mail.reset.subject', ['app_name' => config('platform.name')]))
            ->markdown('emails.auth.reset-password', [
                'appName' => config('platform.name'),
                'recipientName' => $notifiable->name,
                'resetUrl' => $this->resetUrl($notifiable),
            ]);
    }

    public function resetUrl(object $notifiable): string
    {
        return route('platform.auth.password.reset.form', [
            'token' => $this->token,
            'email' => $notifiable->email,
        ]);
    }
}
