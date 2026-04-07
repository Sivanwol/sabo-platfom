<?php

namespace App\Models;

use Database\Factories\VehicleTypeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class VehicleType extends Model
{
    /** @use HasFactory<VehicleTypeFactory> */
    use HasFactory;

    use HasUuids;
    use LogsActivity;

    protected $fillable = [
        'license_type_id',
        'sort_order',
        'name_he',
        'name_en',
    ];

    public function licenseType(): BelongsTo
    {
        return $this->belongsTo(LicenseType::class);
    }

    protected static function booted(): void
    {
        static::creating(function (self $vehicleType): void {
            if ($vehicleType->sort_order === null) {
                $vehicleType->sort_order = self::nextSortOrderForLicenseType($vehicleType->license_type_id);
            }
        });

        static::updating(function (self $vehicleType): void {
            if ($vehicleType->isDirty('license_type_id')) {
                $vehicleType->sort_order = self::nextSortOrderForLicenseType(
                    $vehicleType->license_type_id,
                    ignoreId: $vehicleType->getKey(),
                );
            }
        });
    }

    private static function nextSortOrderForLicenseType(?string $licenseTypeId, ?string $ignoreId = null): int
    {
        $query = self::query();

        if ($licenseTypeId === null) {
            $query->whereNull('license_type_id');
        } else {
            $query->where('license_type_id', $licenseTypeId);
        }

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        return ((int) $query->max('sort_order')) + 1;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getFillable())
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event) => $event)
            ->useLogName('vehicle_types');
    }
}
