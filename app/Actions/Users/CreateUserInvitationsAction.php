<?php

namespace App\Actions\Users;

use App\Enums\AuditActionKey;
use App\Enums\InvitationStatus;
use App\Models\EntityAuditLog;
use App\Models\RegistrationInvitation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CreateUserInvitationsAction
{
    /**
     * @param  array<int, string>  $emails
     * @return Collection<int, RegistrationInvitation>
     */
    public function execute(array $emails, User $actorUser): Collection
    {
        $normalizedEmails = collect($emails)
            ->map(fn (string $email): string => str($email)->lower()->trim()->value())
            ->filter()
            ->unique()
            ->values();

        return DB::transaction(function () use ($normalizedEmails, $actorUser): Collection {
            $existingUserEmails = User::query()
                ->whereIn('normalized_email', $normalizedEmails)
                ->pluck('normalized_email');

            $existingInvitationEmails = RegistrationInvitation::query()
                ->whereIn('normalized_email', $normalizedEmails)
                ->where('status', InvitationStatus::Pending)
                ->pluck('normalized_email');

            $emailsToInvite = $normalizedEmails
                ->reject(fn (string $email): bool => $existingUserEmails->contains($email) || $existingInvitationEmails->contains($email))
                ->values();

            $invitations = $emailsToInvite->map(function (string $email) use ($actorUser): RegistrationInvitation {
                $invitation = RegistrationInvitation::query()->create([
                    'email' => $email,
                    'normalized_email' => $email,
                    'status' => InvitationStatus::Pending,
                    'token' => Str::random(64),
                    'expires_at' => now()->addDays(14),
                ]);

                Mail::raw(__('backoffice.users.invites.mail_body', ['url' => url('/register/'.$invitation->token)]), function ($message) use ($email): void {
                    $message->to($email)->subject(__('backoffice.users.invites.mail_subject'));
                });

                EntityAuditLog::query()->create([
                    'actor_user_id' => $actorUser->getKey(),
                    'action_key' => AuditActionKey::UserInvitationCreated->value,
                    'title' => 'User invitation created',
                    'entity_type' => RegistrationInvitation::class,
                    'entity_id' => $invitation->getKey(),
                    'change_summary' => [
                        'email' => $email,
                    ],
                ]);

                return $invitation;
            });

            if ($invitations->count() > 1) {
                EntityAuditLog::query()->create([
                    'actor_user_id' => $actorUser->getKey(),
                    'action_key' => AuditActionKey::UserInvitationBulkCreated->value,
                    'title' => 'Bulk user invitations created',
                    'entity_type' => RegistrationInvitation::class,
                    'entity_id' => null,
                    'change_summary' => [
                        'count' => $invitations->count(),
                    ],
                ]);
            }

            return $invitations;
        });
    }
}
