<?php

namespace App\Actions\Users;

use App\Enums\AuditActionKey;
use App\Models\User;
use App\Services\Observability\AuditLogger;
use Illuminate\Support\Facades\Mail;

class SendUserMessageAction
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function execute(User $actorUser, User $targetUser, string $subject, string $body): void
    {
        Mail::raw($body, function ($message) use ($targetUser, $subject): void {
            $message->to($targetUser->email)->subject($subject);
        });

        $this->auditLogger->log(
            actor: $actorUser,
            actionKey: AuditActionKey::UserMessageSent->value,
            title: 'User message sent',
            entityType: User::class,
            entityId: (string) $targetUser->getKey(),
            changeSummary: [
                'subject' => $subject,
            ],
        );
    }
}
