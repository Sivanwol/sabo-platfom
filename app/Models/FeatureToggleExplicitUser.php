<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class FeatureToggleExplicitUser extends Model
{
    use HasUuids;

    protected $table = 'FeatureToggleExplicitUser';

    public $timestamps = false;

    protected $fillable = [
        'toggleId',
        'userId',
        'enabled',
    ];
}
