<?php

namespace App\Actions\Users;

use App\Enums\RestrictionType;
use App\Enums\UserStatus;
use App\Models\AccessRestrictionCase;
use App\Models\User;

class RecalculateUserRestrictionStateAction
{
    public function execute(User $user): User
    {
        $activeCases = AccessRestrictionCase::query()
            ->where('user_id', $user->getKey())
            ->currentlyActive()
            ->get();

        $hasBan = $activeCases->contains(fn (AccessRestrictionCase $case): bool => $case->restriction_type === RestrictionType::Ban);
        $freezeCases = $activeCases->filter(fn (AccessRestrictionCase $case): bool => $case->restriction_type === RestrictionType::Freeze);
        $hasFreeze = $freezeCases->isNotEmpty();
        $latestFreezeCase = $freezeCases->sortByDesc('created_at')->first();
        $freezeUntil = $freezeCases->contains(fn (AccessRestrictionCase $case): bool => $case->ends_at === null)
            ? null
            : $freezeCases->max('ends_at');

        $user->forceFill([
            'status' => $hasBan ? UserStatus::Banned : ($hasFreeze ? UserStatus::Frozen : UserStatus::Active),
            'banned' => $hasBan,
            'is_frozen' => $hasFreeze,
            'blocked_from_login' => $hasBan || $hasFreeze,
            'frozen_at' => $hasFreeze ? now() : null,
            'frozen_until' => $hasFreeze ? $freezeUntil : null,
            'frozen_reason' => $hasFreeze ? $latestFreezeCase?->reason : null,
            'frozen_by_user_id' => $hasFreeze ? $latestFreezeCase?->created_by_user_id : null,
        ])->save();

        return $user->refresh();
    }
}
