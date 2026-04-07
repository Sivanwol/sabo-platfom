<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

class PublicVerifyEmailNotification extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('app.auth.mail.verify.subject', ['app_name' => config('platform.name')]))
            ->markdown('emails.auth.verify-email', [
                'appName' => config('platform.name'),
                'recipientName' => $notifiable->name,
                'verificationUrl' => $this->verificationUrl($notifiable),
            ]);
    }

    public function verificationUrl(object $notifiable): string
    {
        return URL::temporarySignedRoute(
            'platform.auth.verification.verify',
            Carbon::now()->addMinutes(config('auth.verification.expire', 60)),
            [
                'user' => $notifiable->getKey(),
                'hash' => sha1((string) $notifiable->getEmailForVerification()),
            ],
        );
    }
}
