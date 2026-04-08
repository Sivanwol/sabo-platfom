<?php

namespace App\Models;

use App\Services\Feature\FeatureToggleService;
use BackedEnum;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class FeatureToggle extends Model
{
    use HasUuids;
    use LogsActivity;

    protected $fillable = [
        'key',
        'enabled',
        'description',
        'conditions',
        'pending_sync',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'conditions' => 'array',
            'pending_sync' => 'boolean',
            'last_synced_at' => 'datetime',
        ];
    }

    public function targets(): HasMany
    {
        return $this->hasMany(FeatureToggleTarget::class);
    }

    protected function key(): Attribute
    {
        return Attribute::make(
            set: function (mixed $value): ?string {
                $resolvedValue = $value instanceof BackedEnum ? $value->value : $value;

                return filled($resolvedValue) ? strtoupper(trim((string) $resolvedValue)) : null;
            },
        );
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly($this->getFillable())
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn (string $event): string => $event)
            ->useLogName('feature_toggles');
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            app(FeatureToggleService::class)->flushCache();
        });
        static::deleted(function (): void {
            app(FeatureToggleService::class)->flushCache();
        });
    }
}
