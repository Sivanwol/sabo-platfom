<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\UserAccessGaugeWidget;
use App\Filament\Widgets\UserPersonaBreakdownWidget;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static string $routePath = '/dashboard';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-chart-bar-square';

    protected static ?int $navigationSort = -2;

    public function getTitle(): string
    {
        return __('backoffice.dashboard.title');
    }

    public static function getNavigationLabel(): string
    {
        return __('backoffice.dashboard.navigation');
    }

    public function getWidgets(): array
    {
        return [
            UserAccessGaugeWidget::class,
            UserPersonaBreakdownWidget::class,
        ];
    }

    public function getColumns(): int|array
    {
        return [
            'default' => 1,
            'xl' => 2,
        ];
    }
}
