<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserBusinessWorkingHours extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessWorkingHours';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'dayOfWeek',
        'startMinuteUtc',
        'endMinuteUtc',
    ];
}
