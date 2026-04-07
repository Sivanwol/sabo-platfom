<?php

namespace App\Actions\AuditTrail;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\AuditTrailWatch;
use App\Models\User;
use App\Notifications\AuditTrailWatchTriggeredNotification;

class DispatchAuditTrailWatchNotificationsAction
{
    public function execute(ActivityLog $activity): void
    {
        if (blank($activity->subject_type) || blank($activity->subject_id)) {
            return;
        }

        $matchingWatches = AuditTrailWatch::query()
            ->with('user')
            ->where('subject_type', (string) $activity->normalizedSubjectType())
            ->where('subject_id', (string) $activity->subject_id)
            ->where('is_active', true)
            ->when(
                filled($activity->event),
                fn ($query) => $query->whereJsonContains('events', (string) $activity->event),
            )
            ->get();

        foreach ($matchingWatches as $watch) {
            $user = $watch->user;

            if (! $user instanceof User || $user->role !== UserRole::Admin) {
                continue;
            }

            try {
                $user->notify(new AuditTrailWatchTriggeredNotification($activity));
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
    }
}
