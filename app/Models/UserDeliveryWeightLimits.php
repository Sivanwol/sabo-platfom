<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDeliveryWeightLimits extends Model
{
    use HasUuids;

    protected $table = 'UserDeliveryWeightLimits';

    public $timestamps = false;

    protected $fillable = [
        'userDeliveryId',
        'limit',
    ];
}
