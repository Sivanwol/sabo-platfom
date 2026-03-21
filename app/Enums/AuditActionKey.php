<?php

namespace App\Enums;

enum AuditActionKey: string
{
    case ApiRequestEntry = 'api.request.entry';
    case ApiRequestExit = 'api.request.exit';
    case FeatureToggleCreated = 'feature.toggle.created';
    case FeatureToggleUpdated = 'feature.toggle.updated';
    case ApiKeyCreated = 'api.key.created';
    case UserCardViewed = 'user.card.viewed';
    case UserEditOpened = 'user.edit.opened';
    case UserEditCancelled = 'user.edit.cancelled';
    case UserUpdated = 'user.updated';
    case UserMessageSent = 'user.message.sent';
    case UserImpersonationStarted = 'user.impersonation.started';
    case UserImpersonationEnded = 'user.impersonation.ended';
    case UserBanned = 'user.banned';
    case UserUnbanned = 'user.unbanned';
    case UserFrozen = 'user.frozen';
    case UserUnfrozen = 'user.unfrozen';
    case UserInvitationCreated = 'user.invitation.created';
    case UserInvitationBulkCreated = 'user.invitation.bulk.created';
}
