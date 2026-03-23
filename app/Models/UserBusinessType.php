<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserBusinessType extends Model
{
    use HasUuids;

    protected $table = 'UserBusinessTypes';

    public $timestamps = false;

    protected $fillable = [
        'userBusinessId',
        'businessTypeId',
    ];

    public function userBusiness(): BelongsTo
    {
        return $this->belongsTo(UserBusiness::class, 'userBusinessId', 'userId');
    }

    public function businessType(): BelongsTo
    {
        return $this->belongsTo(BusinessType::class, 'businessTypeId');
    }
}
