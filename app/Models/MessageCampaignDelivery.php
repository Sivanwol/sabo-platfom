<?php

namespace App\Models;

use App\Enums\MessageCampaignDeliveryStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageCampaignDelivery extends Model
{
    use HasUuids;

    protected $fillable = [
        'campaign_id',
        'user_id',
        'room_id',
        'status',
        'delivered_at',
        'read_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'status' => MessageCampaignDeliveryStatus::class,
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MessageCampaign::class, 'campaign_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(MessageRoom::class, 'room_id');
    }
}
