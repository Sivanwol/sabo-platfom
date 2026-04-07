<?php

namespace App\Enums;

enum MessageModerationEscalationAction: string
{
    case Warning = 'warning';
    case Freeze = 'freeze';
    case Ban = 'ban';
}
