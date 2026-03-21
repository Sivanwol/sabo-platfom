<?php

namespace App\Enums;

enum BanType: string
{
    case Ip = 'ip';
    case Temporary = 'temporary';
    case Permanent = 'permanent';

    public function isPermanent(): bool
    {
        return $this === self::Permanent;
    }
}
