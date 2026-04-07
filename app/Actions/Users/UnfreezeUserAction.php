<?php

namespace App\Actions\Users;

use App\Enums\AuditActionKey;
use App\Enums\RestrictionType;
use App\Models\AccessRestrictionCase;
use App\Models\EntityAuditLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class UnfreezeUserAction
{
    public function __construct(private readonly RefreshAccessRestrictionsCacheAction $refreshAccessRestrictionsCacheAction, private readonly RecalculateUserRestrictionStateAction $recalculateUserRestrictionStateAction) {}

    public function execute(User $targetUser, User $actorUser): User
    {
        return DB::transaction(function () use ($targetUser, $actorUser): User {
            AccessRestrictionCase::query()
                ->where('user_id', $targetUser->getKey())
                ->where('restriction_type', RestrictionType::Freeze->value)
                ->delete();

            $targetUser->forceFill([
                'last_unfrozen_at' => now(),
                'last_unfrozen_by_user_id' => $actorUser->getKey(),
            ])->save();

            $this->recalculateUserRestrictionStateAction->execute($targetUser);
            $this->refreshAccessRestrictionsCacheAction->execute();

            EntityAuditLog::query()->create([
                'actor_user_id' => $actorUser->getKey(),
                'action_key' => AuditActionKey::UserUnfrozen->value,
                'title' => 'User unfrozen',
                'entity_type' => User::class,
                'entity_id' => $targetUser->getKey(),
                'change_summary' => null,
            ]);

            try {
                activity()
                    ->useLogName('users')
                    ->causer(auth()->user())
                    ->performedOn($targetUser)
                    ->event('unfrozen')
                    ->log('user.unfrozen');
            } catch (\Throwable $e) {
                \Sentry\captureException($e);
            }

            return $targetUser->refresh();
        });
    }
}
