<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Region extends Model
{
    use HasUuids;
    use LogsActivity;

    protected $table = 'IsraeliCity';

    public $timestamps = false;

    protected $fillable = [
        'nameHe',
        'nameEn',
        'translationKey',
    ];

    public function boundEntitiesCount(): int
    {
        return UserProfile::query()->where('city_id', $this->getKey())->count()
            + UserBusiness::query()->where('cityId', $this->getKey())->count()
            + UserDelivery::query()->where('cityId', $this->getKey())->count()
            + UserBusinessRegion::query()->where('regionId', $this->getKey())->count()
            + UserDeliveryRegion::query()->where('regionId', $this->getKey())->count();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getFillable())
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event) => $event)
            ->useLogName('regions');
    }
}
