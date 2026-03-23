<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDeliveryRegion extends Model
{
    use HasUuids;

    protected $table = 'UserDeliveryRegions';

    public $timestamps = false;

    protected $fillable = [
        'userDeliveryId',
        'regionId',
    ];
}
