<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessSupplements extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessSupplements';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'name',
        'isActive',
    ];
}
