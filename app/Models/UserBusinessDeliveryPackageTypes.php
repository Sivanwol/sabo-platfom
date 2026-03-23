<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessDeliveryPackageTypes extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessDeliveryPackageTypes';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'packageTypeId',
    ];
}
