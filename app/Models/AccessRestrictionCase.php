<?php

namespace App\Models;

use App\Enums\BanType;
use App\Enums\RestrictionIdentifierType;
use App\Enums\RestrictionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccessRestrictionCase extends Model
{
    use HasUuids;

    protected $fillable = [
        'user_id',
        'restriction_type',
        'ban_type',
        'reason',
        'starts_at',
        'ends_at',
        'created_by_user_id',
        'revoked_at',
        'revoked_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'restriction_type' => RestrictionType::class,
            'ban_type' => BanType::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function createdByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function revokedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'revoked_by_user_id');
    }

    public function identifiers(): HasMany
    {
        return $this->hasMany(AccessRestrictionIdentifier::class, 'case_id');
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        return $this->ends_at === null || $this->ends_at->isFuture();
    }

    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->whereNull('revoked_at')
            ->where(function (Builder $builder): void {
                $builder
                    ->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $builder): void {
                $builder
                    ->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            });
    }

    public function getEmailsSummaryAttribute(): string
    {
        return $this->getIdentifiersByType(RestrictionIdentifierType::Email)
            ->pluck('display_value')
            ->implode(', ');
    }

    public function getPhonesSummaryAttribute(): string
    {
        return $this->getIdentifiersByType(RestrictionIdentifierType::Phone)
            ->pluck('display_value')
            ->implode(', ');
    }

    public function getIpsSummaryAttribute(): string
    {
        return $this->getIdentifiersByType(RestrictionIdentifierType::Ip)
            ->pluck('display_value')
            ->implode(', ');
    }

    /**
     * @return Collection<int, AccessRestrictionIdentifier>
     */
    public function getIdentifiersByType(RestrictionIdentifierType $identifierType): Collection
    {
        /** @var Collection<int, AccessRestrictionIdentifier> $identifiers */
        $identifiers = $this->identifiers
            ->filter(fn (AccessRestrictionIdentifier $identifier): bool => $identifier->identifier_type === $identifierType)
            ->values();

        return $identifiers;
    }
}
