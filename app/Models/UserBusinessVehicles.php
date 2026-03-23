<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessVehicles extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessVehicles';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'vehicleId',
    ];
}
