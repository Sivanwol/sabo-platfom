<?php

namespace App\Enums;

enum MessageKind: string
{
    case Plain = 'plain';
    case System = 'system';
    case Poll = 'poll';
}
