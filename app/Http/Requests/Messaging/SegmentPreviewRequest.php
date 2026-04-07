<?php

namespace App\Http\Requests\Messaging;

use App\Enums\PersonaType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SegmentPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'include_staff' => ['sometimes', 'boolean'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['required', 'uuid', 'exists:users,id'],
            'persona_type' => ['nullable', Rule::enum(PersonaType::class)],
            'status' => ['nullable', Rule::enum(UserStatus::class)],
            'latest_subscription_status' => ['nullable', Rule::enum(SubscriptionStatus::class)],
            'latest_subscription_plan' => ['nullable', 'string', 'max:120'],
            'city_id' => ['nullable', 'string', 'max:64'],
            'region_id' => ['nullable', 'string', 'max:64'],
            'created_from' => ['nullable', 'date'],
            'created_to' => ['nullable', 'date', 'after_or_equal:created_from'],
            'advanced_filters' => ['nullable', 'array'],
            'advanced_filters.*.scope' => ['required_with:advanced_filters', 'string', 'max:64'],
            'advanced_filters.*.field' => ['required_with:advanced_filters', 'string', 'max:64'],
            'advanced_filters.*.operator' => ['required_with:advanced_filters', Rule::in(['eq', 'neq', 'in', 'not_in', 'gte', 'lte', 'between'])],
            'advanced_filters.*.value' => ['nullable'],
        ];
    }
}
