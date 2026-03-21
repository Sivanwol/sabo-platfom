<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\PersonaType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RegistrationInvitation extends Model
{
    use HasUuids;

    protected $fillable = [
        'email',
        'normalized_email',
        'invited_name',
        'invited_phone_number',
        'persona_type',
        'status',
        'persona_draft',
        'token',
        'expires_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'persona_type' => PersonaType::class,
            'status' => InvitationStatus::class,
            'persona_draft' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }
}
