<?php

namespace Tests\Unit\Services;

use App\Enums\FeatureTargetScope;
use App\Enums\FeatureToggleKey;
use App\Enums\UserRole;
use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Models\User;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Tests\TestCase;

class FeatureToggleServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_toggle_is_enabled_when_global_toggle_is_enabled_without_targets(): void
    {
        FeatureToggle::query()->create([
            'key' => FeatureToggleKey::PlatformPhoneOtpLogin,
            'enabled' => true,
        ]);

        $this->assertTrue(app(FeatureToggleService::class)->enabled(FeatureToggleKey::PlatformPhoneOtpLogin));
        $this->assertTrue(app(FeatureToggleService::class)->enabled('platform_phone_otp_login'));
    }

    public function test_toggle_is_resolved_from_database_segmentation_without_sync(): void
    {
        $matchingUser = User::factory()->business()->create();
        $nonMatchingUser = User::factory()->delivery()->create();

        FeatureToggle::query()->create([
            'key' => 'CHECKOUT/BETA',
            'enabled' => true,
            'conditions' => [
                'audience_presets' => ['business_users'],
            ],
            'pending_sync' => true,
        ]);

        $service = app(FeatureToggleService::class);

        $this->assertTrue($service->enabled('CHECKOUT/BETA', ['user' => $matchingUser]));
        $this->assertFalse($service->enabled('CHECKOUT/BETA', ['user' => $nonMatchingUser]));
    }

    public function test_toggle_respects_email_targeting(): void
    {
        $toggle = FeatureToggle::query()->create([
            'key' => FeatureToggleKey::ApiDebugPayload,
            'enabled' => true,
        ]);

        FeatureToggleTarget::query()->create([
            'feature_toggle_id' => $toggle->getKey(),
            'scope' => FeatureTargetScope::Email,
            'value' => 'admin@example.com',
            'enabled' => true,
        ]);

        $service = app(FeatureToggleService::class);

        $this->assertTrue($service->enabled(FeatureToggleKey::ApiDebugPayload, ['email' => 'admin@example.com']));
        $this->assertFalse($service->enabled(FeatureToggleKey::ApiDebugPayload, ['email' => 'user@example.com']));
    }

    public function test_disabled_toggle_remains_disabled_even_when_pennant_projection_exists(): void
    {
        $user = User::factory()->create([
            'role' => UserRole::User,
        ]);

        FeatureToggle::query()->create([
            'key' => 'CHECKOUT/BETA',
            'enabled' => false,
            'conditions' => [
                'audience_presets' => ['all_users'],
            ],
        ]);

        Feature::activateForEveryone('CHECKOUT/BETA');

        $service = app(FeatureToggleService::class);

        $this->assertFalse($service->enabled('checkout/beta', ['user' => $user]));
    }
}
