<?php

namespace App\Filament\Resources\BusinessTypeResource\Pages;

use App\Filament\Resources\BusinessTypeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditBusinessType extends EditRecord
{
    protected static string $resource = BusinessTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            BusinessTypeResource::configureDeleteAction(
                DeleteAction::make()
                    ->label(__('backoffice.business_types.actions.delete'))
            ),
        ];
    }
}
