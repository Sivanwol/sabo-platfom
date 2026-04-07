<?php

namespace App\Models;

use App\Enums\MessagingRetentionWindow;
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
        'messaging_retention_days',
        'messaging_report_reaction_window_minutes',
        'messaging_report_reaction_rules',
        'messaging_force_flush_last_run_at',
        'updated_by_id',
    ];

    protected function casts(): array
    {
        return [
            'maintenance_mode' => 'boolean',
            'messaging_retention_days' => MessagingRetentionWindow::class,
            'messaging_report_reaction_rules' => 'array',
            'messaging_force_flush_last_run_at' => 'datetime',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function messagingReportReactionRules(): array
    {
        $rules = $this->messaging_report_reaction_rules;

        if (is_array($rules) && $rules !== []) {
            return $rules;
        }

        return [
            'phone' => [
                'enabled' => true,
                'threshold' => 3,
                'action' => 'warning',
            ],
            'email' => [
                'enabled' => true,
                'threshold' => 3,
                'action' => 'warning',
            ],
            'card' => [
                'enabled' => true,
                'threshold' => 1,
                'action' => 'freeze',
            ],
        ];
    }
}
