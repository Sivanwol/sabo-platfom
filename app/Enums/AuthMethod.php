<?php

namespace App\Enums;

enum AuthMethod: string
{
    case Password = 'password';
    case EmailOtp = 'email_otp';
    case Google = 'google';
    case Facebook = 'facebook';
    case DeviceCode = 'device_code';
    case PhoneOtp = 'phone_otp';
}
