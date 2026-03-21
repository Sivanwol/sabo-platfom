<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class BackofficeUsersSeeder extends Seeder
{
    use WithoutModelEvents;

    public const INITIAL_PASSWORD = 'SaboBackoffice!2026';

    private const ADMIN_EMAIL_LOCAL_PART = 'admin';

    private const ADMIN_NAME = 'Platform Admin';

    private const SUPPORT_EMAIL_LOCAL_PART = 'support';

    private const SUPPORT_NAME = 'Support User';

    public function run(): void
    {
        foreach (UserRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        $admin = $this->seedBackofficeUser(
            email: $this->seedEmailFor(self::ADMIN_EMAIL_LOCAL_PART),
            name: self::ADMIN_NAME,
            role: UserRole::Admin,
        );
        $admin->syncRoles([UserRole::Admin->value]);

        $support = $this->seedBackofficeUser(
            email: $this->seedEmailFor(self::SUPPORT_EMAIL_LOCAL_PART),
            name: self::SUPPORT_NAME,
            role: UserRole::Support,
        );
        $support->syncRoles([UserRole::Support->value]);
    }

    private function seedEmailFor(string $localPart): string
    {
        return sprintf('%s@%s', $localPart, $this->seedDomain());
    }

    private function seedDomain(): string
    {
        $domain = (string) config('platform.seeding.backoffice_user_domain', 'sabo.com');
        $host = parse_url(str_contains($domain, '://') ? $domain : 'https://'.$domain, PHP_URL_HOST);

        return is_string($host) && $host !== '' ? $host : 'sabo.com';
    }

    private function seedBackofficeUser(string $email, string $name, UserRole $role): User
    {
        $user = User::query()->firstOrNew([
            'email' => $email,
        ]);

        $user->fill([
            'normalized_email' => str($email)->lower()->value(),
            'name' => $name,
            'role' => $role,
            'status' => UserStatus::Active,
            'blocked_from_login' => false,
            'banned' => false,
            'is_frozen' => false,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        if (! $user->exists || ! is_string($user->password) || $user->password === '') {
            $user->password = Hash::make(self::INITIAL_PASSWORD);
        }

        $user->save();

        return $user;
    }
}
