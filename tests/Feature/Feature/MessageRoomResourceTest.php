<?php

namespace Tests\Feature\Feature;

use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessageRoomResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    public function test_admin_can_open_message_composer_with_region_options(): void
    {
        $admin = User::factory()->admin()->create();
        $region = Region::query()->create([
            'nameHe' => 'תל אביב',
            'nameEn' => 'Tel Aviv',
        ]);

        $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/message-rooms/create')
            ->assertOk()
            ->assertSee('אזור');
    }
}
