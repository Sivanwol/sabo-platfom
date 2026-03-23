<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDeliveryVehicles extends Model
{
    use HasUuids;

    protected $table = 'UserDeliveryVehicles';

    public $timestamps = false;

    protected $fillable = [
        'userDeliveryId',
        'vehicleId',
        'canDeliverType',
    ];
}
