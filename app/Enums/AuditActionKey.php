<?php

namespace App\Enums;

enum AuditActionKey: string
{
    case ApiRequestEntry = 'api.request.entry';
    case ApiRequestExit = 'api.request.exit';
    case FeatureToggleCreated = 'feature.toggle.created';
    case FeatureToggleUpdated = 'feature.toggle.updated';
    case ApiKeyCreated = 'api.key.created';
    case UserImpersonationStarted = 'user.impersonation.started';
}
