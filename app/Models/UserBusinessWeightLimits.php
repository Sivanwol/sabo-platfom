<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessWeightLimits extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessWeightLimits';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'limit',
        'notes',
    ];
}
