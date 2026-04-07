<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetPublicPasswordAction
{
    public function __invoke(array $payload): void
    {
        $status = Password::broker()->reset(
            [
                'email' => mb_strtolower(trim((string) $payload['email'])),
                'password' => (string) $payload['password'],
                'password_confirmation' => (string) ($payload['password_confirmation'] ?? ''),
                'token' => (string) $payload['token'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [trans($status)],
            ]);
        }
    }
}
