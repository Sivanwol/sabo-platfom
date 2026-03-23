<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserBusiness extends Model
{
    protected $table = 'UserBusiness';

    protected $primaryKey = 'userId';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'userId',
        'businessName',
        'phoneNumber',
        'countryCode',
        'cityId',
        'city',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'userId');
    }

    public function types(): HasMany
    {
        return $this->hasMany(UserBusinessType::class, 'userBusinessId', 'userId');
    }

    public function regions(): HasMany
    {
        return $this->hasMany(UserBusinessRegion::class, 'userBusinessId', 'userId');
    }
}
