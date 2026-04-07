<?php

namespace App\Enums;

enum MessageRoomType: string
{
    case Direct = 'direct';
    case Support = 'support';
    case SegmentBroadcast = 'segment_broadcast';
    case SystemBroadcast = 'system_broadcast';

    public function allowsReplies(): bool
    {
        return in_array($this, [self::Direct, self::Support], true);
    }
}
