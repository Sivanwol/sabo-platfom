<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SupportLanguage extends Model
{
    use HasUuids;

    protected $table = 'SupportLanguage';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'labelHe',
        'labelEn',
    ];
}
