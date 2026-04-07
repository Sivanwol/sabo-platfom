<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessagePollVote extends Model
{
    use HasUuids;

    protected $fillable = [
        'poll_id',
        'option_id',
        'user_id',
    ];

    public function poll(): BelongsTo
    {
        return $this->belongsTo(MessagePoll::class, 'poll_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(MessagePollOption::class, 'option_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
