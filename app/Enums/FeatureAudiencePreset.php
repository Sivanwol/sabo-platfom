<?php

namespace App\Enums;

enum FeatureAudiencePreset: string
{
    case AllUsers = 'all_users';
    case AllStaffUsers = 'all_staff_users';
    case BusinessUsers = 'business_users';
    case DeliveryUsers = 'delivery_users';
    case NonStaffUsers = 'non_staff_users';

    public function label(): string
    {
        return match ($this) {
            self::AllUsers => 'כל המשתמשים',
            self::AllStaffUsers => 'כל אנשי הצוות',
            self::BusinessUsers => 'כל המשתמשים העסקיים',
            self::DeliveryUsers => 'כל השליחים',
            self::NonStaffUsers => 'כל המשתמשים חוץ מאנשי הצוות',
        };
    }
}
