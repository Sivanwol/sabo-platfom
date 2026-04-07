<?php

namespace App\Http\Requests\Auth;

use App\Enums\PersonaType;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterPublicUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique(User::class, 'email'),
                Rule::unique(User::class, 'normalized_email'),
            ],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'persona_type' => ['required', Rule::enum(PersonaType::class)],
        ];
    }
}
