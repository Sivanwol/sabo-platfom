<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Enums\UserStatus;
use App\Filament\Resources\UserResource;
use App\Livewire\Backoffice\RestrictedUserCasesTable;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    public function getTabs(): array
    {
        return [
            'active' => Tab::make(__('backoffice.users.tabs.active'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where('status', UserStatus::Active->value)
                    ->where('blocked_from_login', false)),
            'restricted' => Tab::make(__('backoffice.users.tabs.restricted'))
                ->modifyQueryUsing(fn (Builder $query): Builder => $query
                    ->where(function (Builder $builder): void {
                        $builder
                            ->where('blocked_from_login', true)
                            ->orWhereIn('status', [
                                UserStatus::Banned->value,
                                UserStatus::Frozen->value,
                            ]);
                    })),
        ];
    }

    public function getDefaultActiveTab(): string|int|null
    {
        return 'active';
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getTabsContentComponent(),
                $this->activeTab === 'restricted'
                    ? Livewire::make(RestrictedUserCasesTable::class)
                    : EmbeddedTable::make(),
            ]);
    }
}
