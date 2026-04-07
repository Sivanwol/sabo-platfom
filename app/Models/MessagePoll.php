<?php

namespace App\Models;

use App\Enums\MessagePollType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessagePoll extends Model
{
    use HasUuids;

    protected $fillable = [
        'room_id',
        'message_id',
        'type',
        'question',
        'settings',
        'closes_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => MessagePollType::class,
            'settings' => 'array',
            'closes_at' => 'datetime',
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

    public function options(): HasMany
    {
        return $this->hasMany(MessagePollOption::class, 'poll_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(MessagePollVote::class, 'poll_id');
    }
}
