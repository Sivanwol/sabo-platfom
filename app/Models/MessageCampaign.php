<?php

namespace App\Models;

use App\Enums\MessageAudienceType;
use App\Enums\MessageKind;
use App\Enums\MessageRoomType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MessageCampaign extends Model
{
    use HasUuids;

    protected $fillable = [
        'audience_type',
        'room_type',
        'message_kind',
        'created_by_user_id',
        'name',
        'subject',
        'message_body',
        'message_metadata',
        'segment_definition',
        'segment_snapshot',
        'total_eligible_users',
        'matched_users',
        'requires_secret_confirmation',
        'launched_at',
    ];

    protected function casts(): array
    {
        return [
            'audience_type' => MessageAudienceType::class,
            'room_type' => MessageRoomType::class,
            'message_kind' => MessageKind::class,
            'message_metadata' => 'array',
            'segment_definition' => 'array',
            'segment_snapshot' => 'array',
            'requires_secret_confirmation' => 'boolean',
            'launched_at' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(MessageCampaignDelivery::class, 'campaign_id');
    }
}
