<?php

namespace App\Services\Observability;

use App\Models\EntityAuditLog;
use App\Models\User;

class AuditLogger
{
    /**
     * @param  array<string, mixed>|null  $changeSummary
     */
    public function log(
        ?User $actor,
        string $actionKey,
        string $title,
        ?string $entityType = null,
        ?string $entityId = null,
        ?array $changeSummary = null,
    ): EntityAuditLog {
        return EntityAuditLog::query()->create([
            'actor_user_id' => $actor?->getKey(),
            'action_key' => $actionKey,
            'title' => $title,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'change_summary' => $changeSummary,
        ]);
    }
}
