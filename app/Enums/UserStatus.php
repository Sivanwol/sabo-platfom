<?php

namespace App\Enums;

enum UserStatus: string
{
    case Active = 'active';
    case Banned = 'banned';
    case Frozen = 'frozen';
    case PendingGdprDelete = 'pending_gdpr_delete';
    case Anonymized = 'anonymized';

    public function allowsLogin(): bool
    {
        return $this === self::Active;
    }
}
