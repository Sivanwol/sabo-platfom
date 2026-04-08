<?php

namespace App\Filament\Resources\FeatureToggleResource\Pages;

use App\Actions\FeatureToggles\SyncAllFeatureTogglesToPennantAction;
use App\Filament\Resources\FeatureToggleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListFeatureToggles extends ListRecords
{
    protected static string $resource = FeatureToggleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('backoffice.feature_toggles.actions.create')),
            Action::make('syncAll')
                ->label(__('backoffice.feature_toggles.actions.sync_all'))
                ->icon('heroicon-o-arrow-path')
                ->action(function (): void {
                    $count = app(SyncAllFeatureTogglesToPennantAction::class)->execute();

                    Notification::make()
                        ->success()
                        ->title(__('backoffice.feature_toggles.notifications.synced_all', [
                            'count' => $count,
                        ]))
                        ->send();
                }),
            Action::make('downloadCsvTemplate')
                ->label(__('backoffice.feature_toggles.actions.download_csv_template'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    $csv = "email\nuser1@example.com\nuser2@example.com\n";

                    return response()->streamDownload(function () use ($csv): void {
                        echo $csv;
                    }, 'feature-toggle-users-sample.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
        ];
    }
}
