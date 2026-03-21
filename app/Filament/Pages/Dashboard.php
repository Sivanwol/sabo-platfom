<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    public function getTitle(): string
    {
        return __('backoffice.dashboard.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('backoffice.dashboard.navigation');
    }
}
