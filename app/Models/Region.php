<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Region extends Model
{
    use HasUuids;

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
}
