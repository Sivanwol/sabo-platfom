<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    use HasUuids;

    protected $table = 'Vehicle';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'nameHe',
        'nameEn',
        'deliveryAbleType',
    ];
}
