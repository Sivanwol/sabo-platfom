<?php

namespace App\Models;

use App\Enums\FeatureToggleKey;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeatureToggle extends Model
{
    use HasUuids;

    protected $fillable = [
        'key',
        'enabled',
        'description',
        'conditions',
    ];

    protected function casts(): array
    {
        return [
            'key' => FeatureToggleKey::class,
            'enabled' => 'boolean',
            'conditions' => 'array',
        ];
    }

    public function targets(): HasMany
    {
        return $this->hasMany(FeatureToggleTarget::class);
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
