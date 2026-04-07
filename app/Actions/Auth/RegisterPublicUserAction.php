<?php

namespace App\Actions\Auth;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class RegisterPublicUserAction
{
    public function __invoke(array $payload): User
    {
        return DB::transaction(function () use ($payload): User {
            $email = mb_strtolower(trim((string) $payload['email']));
            $personaType = $payload['persona_type'] instanceof PersonaType
                ? $payload['persona_type']
                : PersonaType::from((string) $payload['persona_type']);

            $user = User::query()->create([
                'name' => trim((string) $payload['name']),
                'email' => $email,
                'normalized_email' => $email,
                'locale' => app()->getLocale(),
                'role' => UserRole::User,
                'status' => UserStatus::Active,
                'persona_type' => $personaType,
                'password' => Hash::make((string) $payload['password']),
                'email_verified_at' => null,
                'phone_verified_at' => null,
            ]);

            if ($personaType === PersonaType::Business) {
                UserBusiness::query()->create([
                    'userId' => $user->getKey(),
                    'businessName' => $user->name,
                    'phoneNumber' => null,
                    'countryCode' => 'IL',
                    'city' => null,
                ]);
            }

            if ($personaType === PersonaType::Delivery) {
                UserDelivery::query()->create([
                    'userId' => $user->getKey(),
                    'phoneNumber' => null,
                    'countryCode' => 'IL',
                    'city' => null,
                ]);
            }

            return $user;
        });
    }
}
