<?php

namespace App\Filament\Resources\FeatureToggleResource\Pages;

use App\Actions\FeatureToggles\PersistFeatureToggleAction;
use App\Actions\FeatureToggles\SyncFeatureToggleToPennantAction;
use App\Filament\Resources\FeatureToggleResource;
use App\Filament\Resources\FeatureToggleResource\Pages\Concerns\InteractsWithFeatureToggleAudience;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditFeatureToggle extends EditRecord
{
    use InteractsWithFeatureToggleAudience;

    protected static string $resource = FeatureToggleResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return $this->fillFeatureToggleFormData($data, $this->getRecord());
    }

    protected function afterFill(): void
    {
        $this->initializeFeatureToggleAudienceExperience();
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        return app(PersistFeatureToggleAction::class)->execute(
            $this->getRecord(),
            $this->buildFeatureTogglePayload($data, $this->getRecord()),
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('שמירה')
                ->icon('heroicon-o-check')
                ->color('warning')
                ->disabled(fn (): bool => ! $this->isFeatureToggleReviewStepActive())
                ->submit('save'),
            Action::make('sync')
                ->label(__('backoffice.feature_toggles.actions.sync'))
                ->icon('heroicon-o-arrow-path')
                ->disabled(fn (): bool => ! $this->isFeatureToggleReviewStepActive())
                ->action(function (): void {
                    $audience = app(SyncFeatureToggleToPennantAction::class)($this->getRecord()->fresh('targets'));

                    Notification::make()
                        ->success()
                        ->title(__('backoffice.feature_toggles.notifications.synced_one', [
                            'count' => (int) ($audience['matched_count'] ?? 0),
                        ]))
                        ->send();
                }),
            Action::make('cancel')
                ->label('ביטול')
                ->icon('heroicon-o-arrow-right')
                ->url(FeatureToggleResource::getUrl('index')),
            DeleteAction::make()
                ->label(__('backoffice.feature_toggles.actions.delete')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }
}
