<?php

namespace App\Models;

use App\Enums\MessageKind;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MessageMessage extends Model
{
    use HasUuids;

    protected $fillable = [
        'room_id',
        'sender_user_id',
        'kind',
        'source',
        'body',
        'is_redacted',
        'metadata',
        'moderation_summary',
    ];

    protected function casts(): array
    {
        return [
            'kind' => MessageKind::class,
            'is_redacted' => 'boolean',
            'metadata' => 'array',
            'moderation_summary' => 'array',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MessageRoom::class, 'room_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function poll(): HasOne
    {
        return $this->hasOne(MessagePoll::class, 'message_id');
    }
}
