<?php

return [
    'auth' => [
        'login' => 'Login',
        'register' => 'Register',
        'logout' => 'Logout',
        'messages' => 'Messages',
        'public_auth' => 'Public users can register with verified email, password, and direct inbox access.',
        'public_identity' => 'Email is the active primary identity for now while phone stays reserved for a later phase.',
        'api' => [
            'registration_pending' => 'Your account was created and a verification email was sent.',
            'login_success' => 'You have logged in successfully.',
            'logout_success' => 'You have logged out successfully.',
            'reset_link_sent' => 'If we found that email, a reset link has been sent.',
            'password_reset_success' => 'Password updated successfully. Please log in again.',
        ],
        'mail' => [
            'shared' => [
                'default_name' => 'there',
            ],
            'verify' => [
                'subject' => ':app_name | Verify your email',
                'greeting' => 'Hello :name,',
                'intro' => 'To finish creating your account on :app_name, please verify your email address.',
                'cta' => 'Verify email',
                'outro' => 'After you click, we will sign you in and open your inbox.',
            ],
            'reset' => [
                'subject' => ':app_name | Reset password',
                'greeting' => 'Hello :name,',
                'intro' => 'We received a request to reset your password on :app_name. Use the button below to choose a new one.',
                'cta' => 'Choose a new password',
                'outro' => 'If you did not request this, you can safely ignore this email.',
            ],
        ],
    ],
    'footer' => [
        'created_by_prefix' => 'Built by',
        'created_by_label' => 'DevCo Solution',
        'credit_by_label' => 'All rights reserved',
        'rights_reserved_prefix' => 'Kol Azhuyot Shmurot Le',
        'trademark_symbol' => '®',
    ],
    'home' => [
        'eyebrow' => 'Sabo Platform',
        'title' => 'A Hebrew-first platform shell with a sharper operations layer',
        'description' => 'Sabo is ready for RTL, feature controls, API infrastructure, and a back-office surface with one consistent visual language.',
        'primary_cta' => 'Open back office',
        'secondary_cta' => 'Test API ping',
        'phone_auth' => 'Phone OTP authentication is available behind feature controls and ready for the mobile flow.',
        'admin_auth' => 'Back-office authentication is limited to email-based admin and support accounts.',
        'feature_on' => 'Feature enabled',
        'feature_off' => 'Feature disabled',
        'insight_title' => 'Built to scale cleanly',
        'insight_description' => 'Translations, logs, toggles, debug payloads, and API infrastructure stay aligned around a single source of truth.',
    ],
    'impersonation' => [
        'active_as' => 'Active as',
        'managed_by' => 'Managed by',
        'leave' => 'Leave user',
        'toggle_open' => 'Open impersonation panel',
        'toggle_close' => 'Close impersonation panel',
    ],
    'messaging' => [
        'notifications' => [
            'new_message' => 'New message',
            'new_system_message' => 'New system message',
            'open' => 'Open message',
        ],
    ],
];
