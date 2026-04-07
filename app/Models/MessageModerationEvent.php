<?php

namespace App\Models;

use App\Enums\MessageModerationEscalationAction;
use App\Enums\MessageModerationMatchType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageModerationEvent extends Model
{
    use HasUuids;

    protected $fillable = [
        'room_id',
        'message_id',
        'actor_user_id',
        'affected_user_id',
        'match_type',
        'matched_value_preview',
        'matched_value_hash',
        'occurrences',
        'escalation_action',
        'happened_at',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'match_type' => MessageModerationMatchType::class,
            'escalation_action' => MessageModerationEscalationAction::class,
            'happened_at' => 'datetime',
            'context' => 'array',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MessageRoom::class, 'room_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(MessageMessage::class, 'message_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    public function affectedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'affected_user_id');
    }
}
