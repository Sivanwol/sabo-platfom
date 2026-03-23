<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserDelivery extends Model
{
    protected $table = 'UserDelivery';

    protected $primaryKey = 'userId';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'userId',
        'phoneNumber',
        'countryCode',
        'cityId',
        'city',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId');
    }

    public function regions(): HasMany
    {
        return $this->hasMany(UserDeliveryRegion::class, 'userDeliveryId', 'userId');
    }
}
