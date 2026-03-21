<?php

namespace App\Enums;

enum FeatureToggleKey: string
{
    case BackofficeDashboard = 'backoffice_dashboard';
    case BackofficeUserManagement = 'backoffice_user_management';
    case BackofficeUserInvitations = 'backoffice_user_invitations';
    case UserImpersonation = 'user_impersonation';
    case PlatformPhoneOtpLogin = 'platform_phone_otp_login';
    case BackofficeGoogleLogin = 'backoffice_google_login';
    case BackofficeFacebookLogin = 'backoffice_facebook_login';
    case ApiDebugPayload = 'api_debug_payload';

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::cases())
            ->mapWithKeys(static fn (self $case): array => [$case->value => str($case->name)->headline()->value()])
            ->all();
    }
}
