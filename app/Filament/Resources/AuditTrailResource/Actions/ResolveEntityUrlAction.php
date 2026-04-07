<?php

namespace App\Filament\Resources\AuditTrailResource\Actions;

use App\Filament\Resources\BusinessTypeResource;
use App\Filament\Resources\MessageRooms\MessageRoomResource;
use App\Filament\Resources\RegionResource;
use App\Filament\Resources\UserResource;
use App\Filament\Resources\VehicleTypeResource;
use App\Models\BusinessType;
use App\Models\DeliveryPackageType;
use App\Models\MessageRoom;
use App\Models\Region;
use App\Models\User;
use App\Models\VehicleType;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;

class ResolveEntityUrlAction
{
    /**
     * Maps model classes to their Filament resource classes.
     *
     * When adding a new tracked entity, add one line here
     * and the Audit Trail UI will automatically link to it.
     *
     * @var array<class-string<Model>, class-string<\Filament\Resources\Resource>|null>
     */
    private const RESOURCE_MAP = [
        User::class => UserResource::class,
        VehicleType::class => VehicleTypeResource::class,
        BusinessType::class => BusinessTypeResource::class,
        Region::class => RegionResource::class,
        DeliveryPackageType::class => null,
        MessageRoom::class => MessageRoomResource::class,
    ];

    /**
     * Resolve the Filament resource view URL for the given entity.
     *
     * Returns null if the entity is null, has been deleted,
     * or has no registered Filament resource.
     */
    public function execute(?Model $entity): ?string
    {
        if ($entity === null) {
            return null;
        }

        $resourceClass = static::RESOURCE_MAP[$entity::class] ?? null;

        if ($resourceClass === null) {
            return null;
        }

        try {
            return $resourceClass::getUrl('view', ['record' => $entity]);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Check whether a model class has a registered Filament resource.
     */
    public function hasResource(string $modelClass): bool
    {
        return isset(static::RESOURCE_MAP[$modelClass])
            && static::RESOURCE_MAP[$modelClass] !== null;
    }
}
