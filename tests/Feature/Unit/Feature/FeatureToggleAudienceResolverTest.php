<?php

namespace Tests\Feature\Unit\Feature;

use App\Actions\FeatureToggles\ResolveFeatureToggleAudienceAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FeatureToggleAudienceResolverTest extends TestCase
{
    use RefreshDatabase;

    public function test_resolver_unions_presets_explicit_users_and_csv_then_applies_narrowing_filters(): void
    {
        $businessUser = User::factory()->business()->create([
            'status' => UserStatus::Active,
        ]);
        $deliveryUser = User::factory()->delivery()->create([
            'status' => UserStatus::Active,
        ]);
        $staffUser = User::factory()->support()->create([
            'status' => UserStatus::Active,
        ]);
        User::factory()->create([
            'status' => UserStatus::Banned,
        ]);

        $result = app(ResolveFeatureToggleAudienceAction::class)([
            'audience_presets' => ['delivery_users'],
            'selected_user_ids' => [$businessUser->getKey()],
            'csv_emails' => [$staffUser->normalized_email],
            'roles' => [UserRole::User->value],
            'statuses' => [UserStatus::Active->value],
        ]);

        $this->assertSame(4, $result['eligible_count']);
        $this->assertSame(2, $result['matched_count']);
        $this->assertEqualsCanonicalizing(
            [$businessUser->getKey(), $deliveryUser->getKey()],
            $result['users']->pluck('id')->all(),
        );
        $this->assertSame([$businessUser->getKey()], $result['explicit_user_ids']);
        $this->assertSame([$staffUser->normalized_email], $result['csv_emails']);
    }

    public function test_resolver_supports_not_logic_in_advanced_workflow(): void
    {
        $businessUser = User::factory()->business()->create();
        $deliveryUser = User::factory()->delivery()->create();

        $result = app(ResolveFeatureToggleAudienceAction::class)([
            'audience_presets' => ['all_users'],
            'advanced_filters' => [
                [
                    'logic' => 'NOT',
                    'scope' => 'users',
                    'field' => 'persona_type',
                    'operator' => 'eq',
                    'value' => 'delivery',
                ],
            ],
        ]);

        $this->assertSame(1, $result['matched_count']);
        $this->assertEquals([$businessUser->getKey()], $result['users']->pluck('id')->all());
    }
}
