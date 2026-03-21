<?php

namespace Tests\Feature\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class SystemSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    public function test_admin_can_open_system_settings_and_see_telescope_action(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/system-settings');

        $response
            ->assertOk()
            ->assertSee(__('backoffice.system_settings.title'))
            ->assertSee(__('backoffice.system_settings.actions.telescope'))
            ->assertSee(__('backoffice.system_settings.actions.save'));

        $this->assertSame(
            1,
            substr_count($response->getContent(), 'dusk="system-settings-save"'),
        );
    }

    public function test_support_can_open_system_settings_but_cannot_see_telescope_action(): void
    {
        $support = User::factory()->support()->create();

        $response = $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/system-settings');

        $response
            ->assertOk()
            ->assertSee(__('backoffice.system_settings.title'))
            ->assertDontSee(__('backoffice.system_settings.actions.telescope'));
    }

    public function test_telescope_gate_allows_only_administrators(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $this->assertTrue(Gate::forUser($admin)->allows('viewTelescope'));
        $this->assertFalse(Gate::forUser($support)->allows('viewTelescope'));
    }
}
