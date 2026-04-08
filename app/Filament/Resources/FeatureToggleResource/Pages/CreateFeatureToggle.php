<?php

namespace App\Filament\Resources\FeatureToggleResource\Pages;

use App\Actions\FeatureToggles\PersistFeatureToggleAction;
use App\Filament\Resources\FeatureToggleResource;
use App\Filament\Resources\FeatureToggleResource\Pages\Concerns\InteractsWithFeatureToggleAudience;
use App\Models\FeatureToggle;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;

class CreateFeatureToggle extends CreateRecord
{
    use InteractsWithFeatureToggleAudience;

    protected static string $resource = FeatureToggleResource::class;

    protected function afterFill(): void
    {
        $this->initializeFeatureToggleAudienceExperience();
    }

    protected function handleRecordCreation(array $data): FeatureToggle
    {
        return app(PersistFeatureToggleAction::class)->execute(
            null,
            $this->buildFeatureTogglePayload($data),
        );
    }

    protected function getRedirectUrl(): string
    {
        return FeatureToggleResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('שמירה')
                ->icon('heroicon-o-check')
                ->color('warning')
                ->disabled(fn (): bool => ! $this->isFeatureToggleReviewStepActive())
                ->submit('create'),
            Action::make('cancel')
                ->label('ביטול')
                ->icon('heroicon-o-arrow-right')
                ->url(FeatureToggleResource::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    public function canCreateAnother(): bool
    {
        return false;
    }
}
