<?php

namespace Tests\Feature\Feature;

use App\Models\FeatureToggle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureToggleResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_toggle_index_exposes_visible_create_and_edit_actions(): void
    {
        $admin = User::factory()->admin()->create();
        FeatureToggle::query()->create([
            'key' => 'api_debug_payload',
            'enabled' => false,
        ]);

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/feature-toggles');

        $response
            ->assertOk()
            ->assertSee('הוסף פיצ׳ר')
            ->assertSee('ערוך');
    }
}
