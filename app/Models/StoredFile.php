<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class StoredFile extends Model
{
    use HasUuids;

    protected $table = 'StoredFile';

    public const CREATED_AT = 'createdAt';

    public const UPDATED_AT = null;

    protected $fillable = [
        'ownerId',
        'key',
        'mimeType',
        'size',
        'status',
    ];
}
