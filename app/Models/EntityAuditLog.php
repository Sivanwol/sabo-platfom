<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EntityAuditLog extends Model
{
    use HasUuids;

    protected $table = 'entity_audit_logs';

    protected $fillable = [
        'actor_user_id',
        'action_key',
        'title',
        'entity_type',
        'entity_id',
        'change_summary',
    ];

    protected function casts(): array
    {
        return [
            'change_summary' => 'array',
        ];
    }

    public function actorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }
}
