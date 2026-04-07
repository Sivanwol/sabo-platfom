<?php

namespace App\Notifications;

use App\Filament\Resources\AuditTrailResource;
use App\Models\ActivityLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class AuditTrailWatchTriggeredNotification extends Notification
{
    public function __construct(
        private readonly ActivityLog $activity,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->warning()
            ->title($this->activity->subjectDisplayLabel())
            ->body($this->buildBody())
            ->actions([
                Action::make('viewActivity')
                    ->label(__('backoffice.audit_trail.actions.view_activity'))
                    ->url($this->activityUrl())
                    ->markAsRead(),
            ])
            ->getDatabaseMessage();
    }

    public function toArray(object $notifiable): array
    {
        return $this->toDatabase($notifiable);
    }

    private function buildBody(): string
    {
        $actorLabel = $this->activity->sourceMode() === 'human'
            ? $this->activity->causerDisplayLabel()
            : __('backoffice.audit_trail.notifications.system_actor', [
                'source' => $this->activity->sourceDisplayLabel(),
            ]);

        return __('backoffice.audit_trail.notifications.watch_triggered', [
            'event' => strtolower((string) $this->activity->event),
            'category' => __("backoffice.audit_trail.categories.{$this->activity->log_name}", [
                'value' => (string) $this->activity->log_name,
            ]),
            'actor' => $actorLabel,
        ]);
    }

    private function activityUrl(): string
    {
        return 'http://'.config('platform.backoffice.domain').AuditTrailResource::getUrl(
            'view',
            ['record' => $this->activity],
            isAbsolute: false,
            panel: 'backoffice',
        );
    }
}
