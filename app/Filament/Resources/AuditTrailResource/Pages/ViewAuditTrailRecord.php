<?php

namespace App\Filament\Resources\AuditTrailResource\Pages;

use App\Filament\Resources\AuditTrailResource;
use Filament\Resources\Pages\ViewRecord;

class ViewAuditTrailRecord extends ViewRecord
{
    protected static string $resource = AuditTrailResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AuditTrailResource::makeWatchEntityAction(),
        ];
    }
}
