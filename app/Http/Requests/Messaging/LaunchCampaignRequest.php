<?php

namespace App\Http\Requests\Messaging;

use App\Enums\MessageAudienceType;
use App\Enums\MessageKind;
use App\Enums\MessageRoomType;
use App\Enums\PersonaType;
use App\Enums\SubscriptionStatus;
use App\Enums\UserStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaunchCampaignRequest extends FormRequest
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
            'audience_type' => ['required', Rule::enum(MessageAudienceType::class)],
            'room_type' => ['required', Rule::enum(MessageRoomType::class)],
            'message_kind' => ['required', Rule::enum(MessageKind::class)],
            'name' => ['nullable', 'string', 'max:120'],
            'subject' => [
                Rule::requiredIf(in_array($this->input('audience_type'), [MessageAudienceType::System->value, MessageAudienceType::Segment->value], true)),
                'nullable',
                'string',
                'max:255',
            ],
            'body' => ['required', 'string', 'max:10000'],
            'metadata' => ['nullable', 'array'],
            'requires_secret_confirmation' => ['sometimes', 'boolean'],
            'system_password' => ['nullable', 'string'],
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
            'poll' => ['nullable', 'array'],
            'poll.question' => ['required_if:message_kind,'.MessageKind::Poll->value, 'string', 'max:255'],
            'poll.type' => ['required_if:message_kind,'.MessageKind::Poll->value, 'string', 'max:64'],
            'poll.options' => ['required_if:message_kind,'.MessageKind::Poll->value, 'array', 'min:2', 'max:10'],
            'poll.options.*.label' => ['required', 'string', 'max:120'],
            'poll.closes_at' => ['nullable', 'date'],
        ];
    }
}
