<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\BackofficeUsersSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_orchestrates_backoffice_users_with_static_initial_password(): void
    {
        config()->set('platform.seeding.backoffice_user_domain', 'sabo.com');

        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@sabo.com')->first();
        $support = User::query()->where('email', 'support@sabo.com')->first();

        $this->assertNotNull($admin);
        $this->assertNotNull($support);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertSame(UserRole::Support, $support->role);
        $this->assertIsString($admin->password);
        $this->assertNotSame('', $admin->password);
        $this->assertIsString($support->password);
        $this->assertNotSame('', $support->password);
        $this->assertTrue(Hash::check(BackofficeUsersSeeder::INITIAL_PASSWORD, $admin->password));
        $this->assertTrue(Hash::check(BackofficeUsersSeeder::INITIAL_PASSWORD, $support->password));
        $this->assertTrue($admin->hasRole(UserRole::Admin->value));
        $this->assertTrue($support->hasRole(UserRole::Support->value));
        $this->assertNotNull(Role::query()->where('name', UserRole::Admin->value)->first());
        $this->assertNotNull(Role::query()->where('name', UserRole::Support->value)->first());
    }
}
