<?php

namespace App\Actions\Messaging;

use App\Enums\UserRole;
use App\Models\MessageRoom;
use App\Models\User;

class AuthorizeMessageRoomAccessAction
{
    public function execute(MessageRoom $room, User $user): bool
    {
        if ($room->memberships()->where('user_id', $user->getKey())->exists()) {
            return true;
        }

        if (! $user->isStaff()) {
            return false;
        }

        $ownerRole = $room->createdBy?->role ?? $room->initiatedBy?->role;

        if ($ownerRole === UserRole::Admin) {
            return $user->role === UserRole::Admin;
        }

        if ($ownerRole === UserRole::Support) {
            return in_array($user->role, [UserRole::Support, UserRole::Admin], true);
        }

        return $user->role === UserRole::Admin;
    }
}
