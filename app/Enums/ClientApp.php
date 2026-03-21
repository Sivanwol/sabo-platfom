<?php

namespace App\Enums;

enum ClientApp: string
{
    case PlatformApi = 'platform_api';
    case PlatformApp = 'platform_app';
    case Backoffice = 'backoffice';
}
