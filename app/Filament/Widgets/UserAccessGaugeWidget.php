<?php

namespace App\Filament\Widgets;

use App\Enums\UserStatus;
use App\Models\User;
use Filament\Widgets\Widget;

class UserAccessGaugeWidget extends Widget
{
    protected string $view = 'filament.widgets.user-access-gauge-widget';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $totalUsers = User::query()->count();
        $restrictedUsers = User::query()
            ->where(function ($query): void {
                $query
                    ->where('blocked_from_login', true)
                    ->orWhereIn('status', [
                        UserStatus::Banned->value,
                        UserStatus::Frozen->value,
                    ]);
            })
            ->count();
        $activeUsers = max($totalUsers - $restrictedUsers, 0);
        $activePercentage = $totalUsers === 0 ? 0 : (int) round(($activeUsers / $totalUsers) * 100);

        return [
            'activePercentage' => $activePercentage,
            'activeUsers' => $activeUsers,
            'restrictedUsers' => $restrictedUsers,
            'totalUsers' => $totalUsers,
        ];
    }
}
