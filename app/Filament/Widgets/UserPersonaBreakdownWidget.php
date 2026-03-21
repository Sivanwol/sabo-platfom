<?php

namespace App\Filament\Widgets;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Models\User;
use Filament\Widgets\Widget;

class UserPersonaBreakdownWidget extends Widget
{
    protected string $view = 'filament.widgets.user-persona-breakdown-widget';

    protected int|string|array $columnSpan = 1;

    protected function getViewData(): array
    {
        $deliveryUsers = User::query()
            ->where('role', UserRole::User->value)
            ->where('persona_type', PersonaType::Delivery->value)
            ->count();
        $businessUsers = User::query()
            ->where('role', UserRole::User->value)
            ->where('persona_type', PersonaType::Business->value)
            ->count();
        $totalSegmentedUsers = $deliveryUsers + $businessUsers;

        return [
            'businessShare' => $totalSegmentedUsers === 0 ? 0 : (int) round(($businessUsers / $totalSegmentedUsers) * 100),
            'businessUsers' => $businessUsers,
            'deliveryShare' => $totalSegmentedUsers === 0 ? 0 : (int) round(($deliveryUsers / $totalSegmentedUsers) * 100),
            'deliveryUsers' => $deliveryUsers,
            'totalSegmentedUsers' => $totalSegmentedUsers,
        ];
    }
}
