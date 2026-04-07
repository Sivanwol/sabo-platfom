<?php

namespace App\Actions\Users;

use App\Enums\AuditActionKey;
use App\Enums\FreezeDuration;
use App\Enums\RestrictionType;
use App\Models\EntityAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class FreezeUserAction
{
    public function __construct(private readonly UpsertAccessRestrictionCaseAction $upsertAccessRestrictionCaseAction) {}

    /**
     * @param  array<int, string>  $emails
     * @param  array<int, string>  $phones
     * @param  array<int, string>  $ips
     */
    public function execute(User $targetUser, User $actorUser, FreezeDuration $freezeDuration, string $reason, array $emails = [], array $phones = [], array $ips = []): User
    {
        return DB::transaction(function () use ($targetUser, $actorUser, $freezeDuration, $reason, $emails, $phones, $ips): User {
            $this->upsertAccessRestrictionCaseAction->execute(
                restrictionCase: null,
                targetUser: $targetUser,
                actorUser: $actorUser,
                restrictionType: RestrictionType::Freeze,
                reason: $reason,
                emails: $emails !== [] ? $emails : array_filter([$targetUser->email]),
                phones: $phones !== [] ? $phones : array_filter([$targetUser->phone_number]),
                ips: $ips,
                endsAt: $freezeDuration->resolveUntil(),
            );

            EntityAuditLog::query()->create([
                'actor_user_id' => $actorUser->getKey(),
                'action_key' => AuditActionKey::UserFrozen->value,
                'title' => 'User frozen',
                'entity_type' => User::class,
                'entity_id' => $targetUser->getKey(),
                'change_summary' => [
                    'reason' => $reason,
                    'duration' => $freezeDuration->value,
                    'frozen_until' => $freezeDuration->resolveUntil()?->format(DATE_ATOM),
                ],
            ]);

            try {
                activity()
                    ->useLogName('users')
                    ->causer(auth()->user())
                    ->performedOn($targetUser)
                    ->withProperties([
                        'duration' => $freezeDuration->value ?? null,
                    ])
                    ->event('frozen')
                    ->log('user.frozen');
            } catch (\Throwable $e) {
                \Sentry\captureException($e);
            }

            return $targetUser->refresh();
        });
    }
}
