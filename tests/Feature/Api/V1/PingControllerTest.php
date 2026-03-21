<?php

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PingControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_ping_returns_unified_response_envelope(): void
    {
        $response = $this->getJson('/api/v1/ping?echo=shalom');

        $response
            ->assertOk()
            ->assertJsonPath('status', 'pass')
            ->assertJsonPath('message', __('api.ping_success'))
            ->assertJsonPath('data.echo', 'shalom')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'echo',
                    'timestamp',
                ],
            ]);
    }

    public function test_ping_validates_echo_length(): void
    {
        $response = $this->getJson('/api/v1/ping?echo='.str_repeat('a', 256));

        $response
            ->assertStatus(422)
            ->assertJsonValidationErrors(['echo']);
    }
}
