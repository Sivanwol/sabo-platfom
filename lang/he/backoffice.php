<?php

return [
    'dashboard' => [
        'title' => 'דשבורד בק אופיס',
        'navigation' => 'דשבורד',
    ],
    'users' => [
        'navigation' => 'משתמשים',
        'singular' => 'משתמש',
        'plural' => 'משתמשים',
        'fields' => [
            'name' => 'שם',
            'email' => 'אימייל',
            'phone_number' => 'טלפון',
            'role' => 'תפקיד',
            'status' => 'סטטוס',
            'created_at' => 'נוצר בתאריך',
        ],
    ],
    'feature_toggles' => [
        'navigation' => 'פיצ׳רים',
        'singular' => 'פיצ׳ר',
        'plural' => 'פיצ׳רים',
        'fields' => [
            'key' => 'מפתח',
            'enabled' => 'פעיל',
            'description' => 'תיאור',
            'targets' => 'קהל יעד',
            'scope' => 'היקף',
            'value' => 'ערך',
            'updated_at' => 'עודכן בתאריך',
        ],
    ],
    'roles' => [
        'admin' => 'אדמין',
        'support' => 'תמיכה',
        'user' => 'משתמש',
    ],
    'statuses' => [
        'active' => 'פעיל',
        'banned' => 'חסום',
        'frozen' => 'מוקפא',
        'pending_gdpr_delete' => 'ממתין למחיקת GDPR',
        'anonymized' => 'אנונימי',
    ],
    'feature_scopes' => [
        'user' => 'משתמש',
        'email' => 'אימייל',
        'phone' => 'טלפון',
        'city' => 'עיר',
    ],
    'feature_keys' => [
        'backoffice_dashboard' => 'דשבורד בק אופיס',
        'backoffice_user_management' => 'ניהול משתמשים',
        'backoffice_user_invitations' => 'הזמנות משתמשים',
        'user_impersonation' => 'התחזות למשתמש',
        'platform_phone_otp_login' => 'התחברות OTP לטלפון',
        'backoffice_google_login' => 'התחברות Google לבק אופיס',
        'backoffice_facebook_login' => 'התחברות Facebook לבק אופיס',
        'api_debug_payload' => 'מידע דיבאג ל־API',
    ],
];
