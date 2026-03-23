<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessRegion extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessRegions';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'regionId',
    ];
}
