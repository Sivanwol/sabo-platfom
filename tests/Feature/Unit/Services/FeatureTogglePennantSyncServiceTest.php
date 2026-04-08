<?php

namespace Tests\Feature\Unit\Services;

use Tests\TestCase;

class FeatureTogglePennantSyncServiceTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
