<?php

namespace App\Services\Auth;

use App\Enums\ApiKeyStatus;
use App\Models\ApiKey;
use App\Models\User;
use Illuminate\Support\Str;

class ApiKeyService
{
    /**
     * @param  list<string>  $abilities
     * @return array{apiKey: ApiKey, plainTextToken: string}
     */
    public function create(User $user, string $label, array $abilities = ['*']): array
    {
        $plainTextToken = Str::random(48);

        $apiKey = ApiKey::query()->create([
            'user_id' => $user->getKey(),
            'label' => $label,
            'token_hash' => hash('sha256', $plainTextToken),
            'abilities' => $abilities,
            'status' => ApiKeyStatus::Active,
        ]);

        return [
            'apiKey' => $apiKey,
            'plainTextToken' => $plainTextToken,
        ];
    }
}
