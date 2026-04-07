<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BusinessType extends Model
{
    use HasUuids;
    use LogsActivity;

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

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getFillable())
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event) => $event)
            ->useLogName('business_types');
    }
}
