<?php

namespace App\Enums;

enum RestrictionIdentifierType: string
{
    case Email = 'email';
    case Phone = 'phone';
    case Ip = 'ip';
}
