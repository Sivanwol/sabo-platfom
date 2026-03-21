<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Support = 'support';
    case User = 'user';

    public function isBackoffice(): bool
    {
        return in_array($this, [self::Admin, self::Support], true);
    }
}
