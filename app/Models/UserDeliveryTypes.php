<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDeliveryTypes extends Model
{
    use HasUuids;

    protected $table = 'UserDeliveryTypes';

    public $timestamps = false;

    protected $fillable = [
        'userDeliveryId',
        'deliveryType',
    ];
}
