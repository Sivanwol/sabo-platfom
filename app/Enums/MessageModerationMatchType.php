<?php

namespace App\Enums;

enum MessageModerationMatchType: string
{
    case Phone = 'phone';
    case Email = 'email';
    case Card = 'card';
    case Custom = 'custom';
}
