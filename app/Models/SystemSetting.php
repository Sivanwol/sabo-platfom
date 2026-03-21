<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    use HasUuids;

    protected $table = 'system_settings';

    protected $fillable = [
        'maintenance_mode',
        'maintenance_messages_he',
        'maintenance_messages_en',
        'system_message_he',
        'system_message_en',
        'platform_name',
        'platform_description_he',
        'platform_description_en',
        'contact_email',
        'contact_phone',
        'sales_email',
        'gdpr_delete_delay_days',
        'contacts_archive_delete_after_days',
        'updated_by_id',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_mode' => 'boolean',
        ];
    }
}
