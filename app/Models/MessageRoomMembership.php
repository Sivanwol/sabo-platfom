<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageRoomMembership extends Model
{
    use HasUuids;

    protected $fillable = [
        'room_id',
        'user_id',
        'is_staff',
        'can_reply',
        'is_initiator',
        'joined_at',
    ];

    protected function casts(): array
    {
        return [
            'is_staff' => 'boolean',
            'can_reply' => 'boolean',
            'is_initiator' => 'boolean',
            'joined_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MessageRoom::class, 'room_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
