<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class UserPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_backoffice_panel(): void
    {
        $panel = Mockery::mock(Panel::class);
        $panel->shouldReceive('getId')->andReturn('backoffice');
        $user = User::factory()->admin()->create();

        $this->assertTrue($user->canAccessPanel($panel));
    }

    public function test_regular_user_cannot_access_backoffice_panel(): void
    {
        $panel = Mockery::mock(Panel::class);
        $panel->shouldReceive('getId')->andReturn('backoffice');
        $user = User::factory()->create([
            'role' => UserRole::User,
        ]);

        $this->assertFalse($user->canAccessPanel($panel));
    }

    public function test_frozen_backoffice_user_cannot_access_backoffice_panel(): void
    {
        $panel = Mockery::mock(Panel::class);
        $panel->shouldReceive('getId')->andReturn('backoffice');
        $user = User::factory()->admin()->create([
            'blocked_from_login' => true,
        ]);

        $this->assertFalse($user->canAccessPanel($panel));
    }
}
