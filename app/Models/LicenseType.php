<?php

namespace App\Models;

use Database\Factories\LicenseTypeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LicenseType extends Model
{
    /** @use HasFactory<LicenseTypeFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'key',
        'name_he',
        'name_en',
    ];

    public function vehicleTypes(): HasMany
    {
        return $this->hasMany(VehicleType::class);
    }
}
