<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class DeliveryPackageType extends Model
{
    use HasUuids;
    use LogsActivity;

    protected $table = 'DeliveryPackageType';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'nameHe',
        'nameEn',
        'maxWeightKg',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getFillable())
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event) => $event)
            ->useLogName('delivery_package_types');
    }
}
