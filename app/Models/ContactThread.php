<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ContactThread extends Model
{
    use HasUuids;

    protected $table = 'ContactThread';

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = 'updatedAt';

    protected $fillable = [
        'email',
        'normalizedEmail',
        'status',
        'channel',
        'isSpam',
        'lastMessageAt',
    ];
}
