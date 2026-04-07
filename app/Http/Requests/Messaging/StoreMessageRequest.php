<?php

namespace App\Http\Requests\Messaging;

use App\Enums\MessageKind;
use App\Enums\MessagePollType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreMessageRequest extends FormRequest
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
            'kind' => ['required', Rule::enum(MessageKind::class)],
            'source' => ['nullable', 'string', 'max:64'],
            'body' => ['nullable', 'string', 'max:10000'],
            'metadata' => ['nullable', 'array'],
            'poll' => ['nullable', 'array'],
            'poll.question' => ['required_if:kind,'.MessageKind::Poll->value, 'string', 'max:255'],
            'poll.type' => ['required_if:kind,'.MessageKind::Poll->value, Rule::enum(MessagePollType::class)],
            'poll.options' => ['required_if:kind,'.MessageKind::Poll->value, 'array', 'min:2', 'max:10'],
            'poll.options.*.label' => ['required', 'string', 'max:120'],
            'poll.closes_at' => ['nullable', 'date'],
        ];
    }
}
