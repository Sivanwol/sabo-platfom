<?php

namespace Tests\Feature\Feature\Feature;

use Tests\TestCase;

class FeatureToggleManagementTest extends TestCase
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
