<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusinessType extends Model
{
    use HasUuids;

    protected $table = 'BusinessType';

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'name',
    ];

    public function businessLinks(): HasMany
    {
        return $this->hasMany(UserBusinessType::class, 'businessTypeId');
    }

    public function linkedBusinessesCount(): int
    {
        return $this->businessLinks()->count();
    }
}
