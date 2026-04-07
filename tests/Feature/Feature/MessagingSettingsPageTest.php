<?php

namespace Tests\Feature\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_open_the_dedicated_messaging_settings_page(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/messaging-settings');

        $response
            ->assertOk()
            ->assertSee('הגדרות הודעות')
            ->assertSee('חלון שמירה')
            ->assertSee('תגובת דיווח');
    }

    public function test_system_settings_no_longer_show_messaging_controls(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/system-settings');

        $response
            ->assertOk()
            ->assertDontSee('בקרות מסרים')
            ->assertDontSee('חלון שמירת הודעות');
    }
}
