<?php

namespace App\Models;

use App\Enums\RestrictionIdentifierType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessRestrictionIdentifier extends Model
{
    use HasUuids;

    protected $fillable = [
        'case_id',
        'identifier_type',
        'normalized_value',
        'display_value',
    ];

    protected function casts(): array
    {
        return [
            'identifier_type' => RestrictionIdentifierType::class,
        ];
    }

    public function restrictionCase(): BelongsTo
    {
        return $this->belongsTo(AccessRestrictionCase::class, 'case_id');
    }
}
