<?php

namespace App\Enums;

enum RestrictionType: string
{
    case Ban = 'ban';
    case Freeze = 'freeze';
}
