<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessagePollOption extends Model
{
    use HasUuids;

    protected $fillable = [
        'poll_id',
        'label',
        'sort_order',
    ];

    public function poll(): BelongsTo
    {
        return $this->belongsTo(MessagePoll::class, 'poll_id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(MessagePollVote::class, 'option_id');
    }
}
