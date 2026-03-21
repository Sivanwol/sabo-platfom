<?php

namespace App\Enums;

enum FeatureTargetScope: string
{
    case User = 'user';
    case Email = 'email';
    case Phone = 'phone';
    case City = 'city';
}
