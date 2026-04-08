<?php

namespace Tests\Feature\Feature\Console;

use App\Models\FeatureToggle;
use App\Models\User;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Tests\TestCase;

class FeatureToggleCreateCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_an_uppercase_feature_toggle_and_marks_it_pending_sync(): void
    {
        $this->artisan('feature-toggle:create', [
            'key' => 'checkout/beta',
            '--description' => 'Beta rollout for checkout',
            '--enabled' => true,
        ])->assertExitCode(0);

        $toggle = FeatureToggle::query()->first();

        $this->assertNotNull($toggle);
        $this->assertSame('CHECKOUT/BETA', $toggle?->key);
        $this->assertSame('Beta rollout for checkout', $toggle?->description);
        $this->assertTrue($toggle?->pending_sync ?? false);
        $this->assertNull($toggle?->last_synced_at);

        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'feature_toggles',
            'event' => 'created',
        ]);

        $user = User::factory()->create();

        $this->assertTrue(
            app(FeatureToggleService::class)->enabled('CHECKOUT/BETA', ['user' => $user]),
        );

        $this->assertFalse(Feature::for($user)->active('CHECKOUT/BETA'));
    }

    public function test_sync_command_rebuilds_all_existing_feature_toggles(): void
    {
        FeatureToggle::query()->create([
            'key' => 'FEATURE/ALPHA',
            'enabled' => true,
            'conditions' => [],
            'pending_sync' => true,
        ]);

        $this->artisan('feature-toggles:sync')
            ->expectsOutput('Rebuilt 1 feature toggles.')
            ->assertExitCode(0);

        $this->assertDatabaseHas('feature_toggles', [
            'key' => 'FEATURE/ALPHA',
            'pending_sync' => false,
        ]);
    }
}
