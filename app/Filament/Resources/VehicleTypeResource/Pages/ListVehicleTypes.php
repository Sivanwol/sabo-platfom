<?php

namespace App\Filament\Resources\VehicleTypeResource\Pages;

use App\Actions\VehicleTypes\BuildVehicleTypeCsvSampleAction;
use App\Actions\VehicleTypes\ImportVehicleTypesAction;
use App\Actions\VehicleTypes\ImportVehicleTypesResult;
use App\Filament\Resources\VehicleTypeResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListVehicleTypes extends ListRecords
{
    protected static string $resource = VehicleTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('backoffice.vehicle_types.actions.create')),
            Action::make('downloadSample')
                ->label(__('backoffice.vehicle_types.actions.download_sample'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    $csv = app(BuildVehicleTypeCsvSampleAction::class)->build();

                    return response()->streamDownload(function () use ($csv): void {
                        echo $csv;
                    }, 'vehicle-types-sample.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
            Action::make('importCsv')
                ->label(__('backoffice.vehicle_types.actions.import'))
                ->icon('heroicon-o-arrow-up-tray')
                ->schema([
                    FileUpload::make('csv_file')
                        ->label(__('backoffice.vehicle_types.fields.csv_file'))
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                        ])
                        ->storeFiles(false)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $csvFile = $data['csv_file'] ?? null;

                    if (! $csvFile instanceof TemporaryUploadedFile && ! $csvFile instanceof UploadedFile) {
                        return;
                    }

                    $result = app(ImportVehicleTypesAction::class)->execute($csvFile);

                    $notification = Notification::make()
                        ->title($result->hasSkippedRecords()
                            ? __('backoffice.vehicle_types.notifications.imported_with_skips')
                            : __('backoffice.vehicle_types.notifications.imported'))
                        ->body($this->buildImportNotificationBody($result));

                    if ($result->hasSkippedRecords()) {
                        $notification->warning();
                    } else {
                        $notification->success();
                    }

                    $notification->send();
                }),
        ];
    }

    private function buildImportNotificationBody(ImportVehicleTypesResult $result): string
    {
        $lines = [
            __('backoffice.vehicle_types.notifications.import_summary', [
                'inserted' => $result->insertedCount,
                'skipped' => $result->skippedCount,
            ]),
        ];

        if ($result->hasSkippedRecords()) {
            $lines[] = __('backoffice.vehicle_types.notifications.skipped_keys', [
                'keys' => implode(', ', $result->previewSkippedKeys()),
            ]);

            $remainingCount = $result->remainingSkippedKeysCount();

            if ($remainingCount > 0) {
                $lines[] = __('backoffice.vehicle_types.notifications.skipped_more', [
                    'count' => $remainingCount,
                ]);
            }
        }

        return implode(PHP_EOL, $lines);
    }
}
