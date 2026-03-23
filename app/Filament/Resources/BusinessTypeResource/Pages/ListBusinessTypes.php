<?php

namespace App\Filament\Resources\BusinessTypeResource\Pages;

use App\Actions\BusinessTypes\BuildBusinessTypeCsvAction;
use App\Actions\BusinessTypes\ImportBusinessTypesAction;
use App\Actions\BusinessTypes\ImportBusinessTypesResult;
use App\Filament\Resources\BusinessTypeResource;
use App\Models\BusinessType;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListBusinessTypes extends ListRecords
{
    protected static string $resource = BusinessTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('backoffice.business_types.actions.create')),
            Action::make('downloadSample')
                ->label(__('backoffice.business_types.actions.download_sample'))
                ->icon('heroicon-o-arrow-down-tray')
                ->action(function () {
                    $csv = app(BuildBusinessTypeCsvAction::class)->sample();

                    return response()->streamDownload(function () use ($csv): void {
                        echo $csv;
                    }, 'business-types-sample.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
            Action::make('exportCsv')
                ->label(__('backoffice.business_types.actions.export'))
                ->icon('heroicon-o-document-arrow-down')
                ->action(function () {
                    $csv = app(BuildBusinessTypeCsvAction::class)->export(
                        BusinessType::query()->orderBy('name')->get(),
                    );

                    return response()->streamDownload(function () use ($csv): void {
                        echo $csv;
                    }, 'business-types.csv', [
                        'Content-Type' => 'text/csv',
                    ]);
                }),
            Action::make('importCsv')
                ->label(__('backoffice.business_types.actions.import'))
                ->icon('heroicon-o-arrow-up-tray')
                ->schema([
                    FileUpload::make('csv_file')
                        ->label(__('backoffice.business_types.fields.csv_file'))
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

                    $result = app(ImportBusinessTypesAction::class)->execute($csvFile);

                    Notification::make()
                        ->title(__('backoffice.business_types.notifications.imported'))
                        ->body($this->buildImportNotificationBody($result))
                        ->success()
                        ->send();
                }),
        ];
    }

    private function buildImportNotificationBody(ImportBusinessTypesResult $result): string
    {
        $lines = [
            __('backoffice.business_types.notifications.import_summary', [
                'inserted' => $result->insertedCount,
                'skipped' => $result->skippedCount,
            ]),
        ];

        if ($result->skippedCount > 0) {
            $lines[] = __('backoffice.business_types.notifications.skipped_names', [
                'names' => implode(', ', array_slice($result->skippedNames, 0, 5)),
            ]);
        }

        return implode(PHP_EOL, $lines);
    }
}
