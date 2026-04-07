<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageReadState extends Model
{
    use HasUuids;

    protected $fillable = [
        'room_id',
        'user_id',
        'last_read_message_id',
        'read_at',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'last_synced_at' => 'datetime',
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

    public function lastReadMessage(): BelongsTo
    {
        return $this->belongsTo(MessageMessage::class, 'last_read_message_id');
    }
}
