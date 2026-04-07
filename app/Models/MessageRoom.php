<?php

namespace App\Models;

use App\Enums\MessageRoomType;
use App\Enums\MessageRoomVisibilityScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageRoom extends Model
{
    use HasUuids;

    protected $fillable = [
        'type',
        'visibility_scope',
        'allow_replies',
        'initiated_by_user_id',
        'created_by_user_id',
        'subject',
        'opening_message_excerpt',
        'source',
        'metadata',
        'segment_definition',
        'segment_snapshot',
        'latest_message_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => MessageRoomType::class,
            'visibility_scope' => MessageRoomVisibilityScope::class,
            'allow_replies' => 'boolean',
            'metadata' => 'array',
            'segment_definition' => 'array',
            'segment_snapshot' => 'array',
            'latest_message_at' => 'datetime',
        ];
    }

    public function initiatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by_user_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(MessageRoomMembership::class, 'room_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(MessageMessage::class, 'room_id');
    }

    public function readStates(): HasMany
    {
        return $this->hasMany(MessageReadState::class, 'room_id');
    }

    public function polls(): HasMany
    {
        return $this->hasMany(MessagePoll::class, 'room_id');
    }

    public function moderationEvents(): HasMany
    {
        return $this->hasMany(MessageModerationEvent::class, 'room_id');
    }

    public function allowsReplies(): bool
    {
        return $this->allow_replies && $this->type?->allowsReplies() === true;
    }
}
