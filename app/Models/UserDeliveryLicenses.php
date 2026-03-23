<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserDeliveryLicenses extends Model
{
    use HasUuids;

    protected $table = 'UserDeliveryLicenses';

    public $timestamps = false;

    protected $fillable = [
        'userDeliveryId',
        'licenseType',
        'licenseNumber',
    ];
}
