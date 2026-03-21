<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        foreach (UserRole::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        $admin = User::query()->updateOrCreate([
            'email' => env('SEED_ADMIN_EMAIL', 'admin@example.com'),
        ], [
            'normalized_email' => str((string) env('SEED_ADMIN_EMAIL', 'admin@example.com'))->lower()->value(),
            'name' => 'Platform Admin',
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
            'password' => Hash::make((string) env('SEED_ADMIN_PASSWORD', 'ChangeMeNow123!')),
            'email_verified_at' => now(),
        ]);

        $admin->syncRoles([UserRole::Admin->value]);

        $support = User::query()->updateOrCreate([
            'email' => env('SEED_SUPPORT_EMAIL', 'support@example.com'),
        ], [
            'normalized_email' => str((string) env('SEED_SUPPORT_EMAIL', 'support@example.com'))->lower()->value(),
            'name' => 'Support User',
            'role' => UserRole::Support,
            'status' => UserStatus::Active,
            'password' => Hash::make((string) env('SEED_SUPPORT_PASSWORD', 'ChangeMeNow123!')),
            'email_verified_at' => now(),
        ]);

        $support->syncRoles([UserRole::Support->value]);
    }
}
