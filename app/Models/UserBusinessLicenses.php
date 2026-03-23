<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessLicenses extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessLicenses';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'licenseType',
        'licenseNumber',
    ];
}
