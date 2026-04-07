<?php

namespace App\Enums;

enum MessageAudienceType: string
{
    case Direct = 'direct';
    case Bulk = 'bulk';
    case Segment = 'segment';
    case System = 'system';
}
