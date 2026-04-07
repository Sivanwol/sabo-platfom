<?php

namespace App\Enums;

enum MessageRoomVisibilityScope: string
{
    case SameRoleShared = 'same_role_shared';
    case AdminOverridesSupport = 'admin_overrides_support';
}
