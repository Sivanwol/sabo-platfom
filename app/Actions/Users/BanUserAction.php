<?php

namespace App\Actions\Users;

use App\Enums\AuditActionKey;
use App\Enums\BanType;
use App\Enums\RestrictionType;
use App\Models\AccessRestrictionCase;
use App\Models\EntityAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BanUserAction
{
    public function __construct(private readonly UpsertAccessRestrictionCaseAction $upsertAccessRestrictionCaseAction) {}

    /**
     * @param  array<int, string>  $emails
     * @param  array<int, string>  $phones
     * @param  array<int, string>  $ips
     */
    public function execute(User $targetUser, User $actorUser, BanType $banType, string $reason, array $emails = [], array $phones = [], array $ips = [], ?\DateTimeInterface $endsAt = null): AccessRestrictionCase
    {
        $minimumEndsAt = now()->addYears(3);
        $resolvedEndsAt = $banType->isPermanent()
            ? null
            : (($endsAt === null || $endsAt->getTimestamp() < $minimumEndsAt->getTimestamp()) ? $minimumEndsAt : $endsAt);

        return DB::transaction(function () use ($targetUser, $actorUser, $banType, $reason, $emails, $phones, $ips, $resolvedEndsAt) {
            $restrictionCase = $this->upsertAccessRestrictionCaseAction->execute(
                restrictionCase: null,
                targetUser: $targetUser,
                actorUser: $actorUser,
                restrictionType: RestrictionType::Ban,
                reason: $reason,
                emails: $emails !== [] ? $emails : array_filter([$targetUser->email]),
                phones: $phones !== [] ? $phones : array_filter([$targetUser->phone_number]),
                ips: $ips !== [] ? $ips : array_filter([request()->ip()]),
                banType: $banType,
                endsAt: $resolvedEndsAt,
            );

            EntityAuditLog::query()->create([
                'actor_user_id' => $actorUser->getKey(),
                'action_key' => AuditActionKey::UserBanned->value,
                'title' => 'User banned',
                'entity_type' => User::class,
                'entity_id' => $targetUser->getKey(),
                'change_summary' => [
                    'reason' => $reason,
                    'ban_type' => $banType->value,
                    'ends_at' => $resolvedEndsAt?->format(DATE_ATOM),
                ],
            ]);

            try {
                activity()
                    ->useLogName('users')
                    ->causer(auth()->user())
                    ->performedOn($targetUser)
                    ->withProperties([
                        'ban_type' => $banType->value ?? null,
                        'reason' => $reason ?? null,
                    ])
                    ->event('banned')
                    ->log('user.banned');
            } catch (\Throwable $e) {
                \Sentry\captureException($e);
            }

            return $restrictionCase;
        });
    }
}
