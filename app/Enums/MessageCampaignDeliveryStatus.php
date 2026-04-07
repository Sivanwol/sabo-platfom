<?php

namespace App\Enums;

enum MessageCampaignDeliveryStatus: string
{
    case Pending = 'pending';
    case Delivered = 'delivered';
    case Read = 'read';
    case Failed = 'failed';
}
