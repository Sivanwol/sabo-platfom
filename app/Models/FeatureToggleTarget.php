<?php

namespace App\Models;

use App\Enums\FeatureTargetScope;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeatureToggleTarget extends Model
{
    use HasUuids;

    protected $fillable = [
        'feature_toggle_id',
        'scope',
        'value',
        'enabled',
        'priority',
    ];

    protected function casts(): array
    {
        return [
            'scope' => FeatureTargetScope::class,
            'enabled' => 'boolean',
        ];
    }

    public function toggle(): BelongsTo
    {
        return $this->belongsTo(FeatureToggle::class, 'feature_toggle_id');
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
