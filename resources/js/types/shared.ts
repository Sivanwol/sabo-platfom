export interface AppFooterTranslations {
    credit_by_label: string;
    created_by_label: string;
    created_by_prefix: string;
}

export interface AppHomeTranslations {
    admin_auth: string;
    description: string;
    eyebrow: string;
    feature_off: string;
    feature_on: string;
    insight_description: string;
    insight_title: string;
    phone_auth: string;
    primary_cta: string;
    secondary_cta: string;
    title: string;
}

export interface SharedAppTranslations {
    auth: Record<string, unknown>;
    footer: AppFooterTranslations;
    home: AppHomeTranslations;
    impersonation: SharedImpersonationTranslations;
    [key: string]: unknown;
}

export interface SharedTranslations {
    api: Record<string, unknown>;
    app: SharedAppTranslations;
    backoffice: Record<string, unknown>;
}

export interface SharedAppConfig {
    fallbackLocale: string;
    locale: string;
    name: string;
    rtl: boolean;
    signature: {
        name: string;
        url: string;
    };
    urls: {
        backoffice: string;
        forgotPassword: string;
        login: string;
        messages: string;
        platform: string;
        register: string;
    };
}

export interface SharedAuthUser {
    email: string | null;
    emailVerified: boolean;
    id: number | string;
    name: string | null;
    phoneNumber: string | null;
    role: string | null;
    status: string | null;
}

export interface SharedFeatureToggleProps {
    platformPhoneOtpLogin: boolean;
}

export interface SharedImpersonationUser {
    email: string | null;
    id: number | string;
    name: string | null;
}

export interface SharedImpersonationTranslations {
    active_as: string;
    leave: string;
    managed_by: string;
    toggle_close: string;
    toggle_open: string;
}

export interface SharedPageProps {
    app: SharedAppConfig;
    auth: {
        notifications: {
            unreadCount: number;
        };
        user: SharedAuthUser | null;
    };
    featureToggles: SharedFeatureToggleProps;
    impersonation: {
        active: boolean;
        impersonator: SharedImpersonationUser | null;
        leaveUrl: string | null;
        target: SharedImpersonationUser | null;
    };
    translations: SharedTranslations;
    [key: string]: unknown;
}
