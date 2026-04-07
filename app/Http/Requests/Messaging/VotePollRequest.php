<?php

namespace App\Http\Requests\Messaging;

use Illuminate\Foundation\Http\FormRequest;

class VotePollRequest extends FormRequest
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
            'option_ids' => ['required', 'array', 'min:1'],
            'option_ids.*' => ['required', 'uuid', 'exists:message_poll_options,id'],
        ];
    }
}
