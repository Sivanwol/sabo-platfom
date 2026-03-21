<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class Dashboard extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = -2;

    protected string $view = 'filament.pages.dashboard';

    public function getTitle(): string
    {
        return __('backoffice.dashboard.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('backoffice.dashboard.navigation');
    }
}
