<?php

namespace App\Actions\Users;

use App\Models\User;

class ResolveUserAccessRestrictionsAction
{
    public function __construct(private readonly RefreshAccessRestrictionsCacheAction $refreshAccessRestrictionsCacheAction) {}

    public function execute(?User $user = null, ?string $email = null, ?string $phoneNumber = null, ?string $ipAddress = null): bool
    {
        if ($user !== null && ($user->blocked_from_login || ! $user->status?->allowsLogin())) {
            return true;
        }

        $normalizedEmail = $this->normalizeEmail($email ?? $user?->email);
        $normalizedPhoneNumber = $this->normalizePhoneNumber($phoneNumber ?? $user?->phone_number);
        $snapshot = $this->refreshAccessRestrictionsCacheAction->getSnapshot();

        if ($user !== null && array_key_exists($user->getKey(), $snapshot['user_ids'])) {
            return true;
        }

        if ($normalizedEmail !== null && array_key_exists($normalizedEmail, $snapshot['emails'])) {
            return true;
        }

        if ($normalizedPhoneNumber !== null && array_key_exists($normalizedPhoneNumber, $snapshot['phone_numbers'])) {
            return true;
        }

        if (filled($ipAddress) && array_key_exists($ipAddress, $snapshot['ip_addresses'])) {
            return true;
        }

        return false;
    }

    private function normalizeEmail(?string $email): ?string
    {
        return blank($email) ? null : str($email)->lower()->trim()->value();
    }

    private function normalizePhoneNumber(?string $phoneNumber): ?string
    {
        if (blank($phoneNumber)) {
            return null;
        }

        $normalizedPhoneNumber = preg_replace('/\D+/', '', $phoneNumber);

        return blank($normalizedPhoneNumber) ? null : $normalizedPhoneNumber;
    }
}
