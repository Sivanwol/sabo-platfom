<?php

namespace App\Enums;

enum SubscriptionStatus: string
{
    case Active = 'ACTIVE';
    case Paused = 'PAUSED';
    case Canceled = 'CANCELED';
}
