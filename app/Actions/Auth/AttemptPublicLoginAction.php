<?php

namespace App\Actions\Auth;

use App\Actions\Users\ResolveUserAccessRestrictionsAction;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\AuthManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AttemptPublicLoginAction
{
    public function __construct(
        private readonly AuthManager $authManager,
        private readonly ResolveUserAccessRestrictionsAction $resolveUserAccessRestrictionsAction,
    ) {}

    public function __invoke(Request $request, array $payload): User
    {
        $email = mb_strtolower(trim((string) $payload['email']));

        $user = User::query()
            ->where('normalized_email', $email)
            ->orWhere('email', $email)
            ->first();

        if (! $user instanceof User || $user->role !== UserRole::User) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (app(ResolveUserAccessRestrictionsAction::class)->execute(
            user: $user,
            email: $email,
            ipAddress: $request->ip(),
        )) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! is_string($user->password) || ! Hash::check((string) $payload['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => [__('auth.verify_email')],
            ]);
        }

        $this->authManager->guard('web')->login($user, (bool) ($payload['remember'] ?? false));
        $request->session()->regenerate();

        $user->forceFill([
            'last_login_at' => now(),
        ])->save();

        return $user;
    }
}
