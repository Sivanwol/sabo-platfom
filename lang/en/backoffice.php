<?php

return [
    'dashboard' => [
        'title' => 'Back Office Dashboard',
        'navigation' => 'Dashboard',
    ],
    'users' => [
        'navigation' => 'Users',
        'singular' => 'User',
        'plural' => 'Users',
        'fields' => [
            'name' => 'Name',
            'email' => 'Email',
            'phone_number' => 'Phone number',
            'role' => 'Role',
            'status' => 'Status',
            'created_at' => 'Created at',
        ],
    ],
    'feature_toggles' => [
        'navigation' => 'Feature Toggles',
        'singular' => 'Feature Toggle',
        'plural' => 'Feature Toggles',
        'fields' => [
            'key' => 'Key',
            'enabled' => 'Enabled',
            'description' => 'Description',
            'targets' => 'Targets',
            'scope' => 'Scope',
            'value' => 'Value',
            'updated_at' => 'Updated at',
        ],
    ],
    'roles' => [
        'admin' => 'Admin',
        'support' => 'Support',
        'user' => 'User',
    ],
    'statuses' => [
        'active' => 'Active',
        'banned' => 'Banned',
        'frozen' => 'Frozen',
        'pending_gdpr_delete' => 'Pending GDPR delete',
        'anonymized' => 'Anonymized',
    ],
    'feature_scopes' => [
        'user' => 'User',
        'email' => 'Email',
        'phone' => 'Phone',
        'city' => 'City',
    ],
    'feature_keys' => [
        'backoffice_dashboard' => 'Backoffice dashboard',
        'backoffice_user_management' => 'Backoffice user management',
        'backoffice_user_invitations' => 'Backoffice user invitations',
        'user_impersonation' => 'User impersonation',
        'platform_phone_otp_login' => 'Platform phone OTP login',
        'backoffice_google_login' => 'Backoffice Google login',
        'backoffice_facebook_login' => 'Backoffice Facebook login',
        'api_debug_payload' => 'API debug payload',
    ],
];
