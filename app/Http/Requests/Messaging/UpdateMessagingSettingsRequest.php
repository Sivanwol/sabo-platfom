<?php

namespace App\Http\Requests\Messaging;

use App\Enums\MessageModerationEscalationAction;
use App\Enums\MessagingRetentionWindow;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMessagingSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()?->role?->value === 'admin';
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'messaging_retention_days' => ['required', Rule::enum(MessagingRetentionWindow::class)],
            'messaging_report_reaction_window_minutes' => ['required', 'integer', 'min:1', 'max:10080'],
            'messaging_report_reaction_rules' => ['required', 'array'],
            'messaging_report_reaction_rules.*.enabled' => ['required', 'boolean'],
            'messaging_report_reaction_rules.*.threshold' => ['required', 'integer', 'min:1', 'max:20'],
            'messaging_report_reaction_rules.*.action' => ['required', Rule::enum(MessageModerationEscalationAction::class)],
            'system_password' => ['required', 'string'],
        ];
    }
}
