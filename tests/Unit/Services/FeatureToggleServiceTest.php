<?php

namespace Tests\Unit\Services;

use App\Enums\FeatureTargetScope;
use App\Enums\FeatureToggleKey;
use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
