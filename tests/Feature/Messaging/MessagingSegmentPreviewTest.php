<?php

namespace Tests\Feature\Messaging;

use App\Enums\PersonaType;
use App\Enums\SubscriptionStatus;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserDelivery;
use App\Models\UserSubscription;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingSegmentPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_segment_preview_reports_counts_percentages_and_breakdown(): void
    {
        $admin = User::factory()->admin()->create();
        $businessMatch = User::factory()->business()->create();
        $businessOtherPlan = User::factory()->business()->create();
        $delivery = User::factory()->delivery()->create();

        UserBusiness::query()->create([
            'userId' => $businessMatch->getKey(),
            'businessName' => 'North Logistics',
            'phoneNumber' => $businessMatch->phone_number,
            'countryCode' => 'IL',
            'cityId' => 'north-city',
            'city' => 'Haifa',
        ]);

        UserBusiness::query()->create([
            'userId' => $businessOtherPlan->getKey(),
            'businessName' => 'South Logistics',
            'phoneNumber' => $businessOtherPlan->phone_number,
            'countryCode' => 'IL',
            'cityId' => 'south-city',
            'city' => 'Beer Sheva',
        ]);

        UserDelivery::query()->create([
            'userId' => $delivery->getKey(),
            'phoneNumber' => $delivery->phone_number,
            'countryCode' => 'IL',
            'cityId' => 'north-city',
            'city' => 'Haifa',
        ]);

        UserSubscription::query()->create([
            'user_id' => $businessMatch->getKey(),
            'status' => SubscriptionStatus::Active,
            'plan_type' => 'business_pro',
        ]);

        UserSubscription::query()->create([
            'user_id' => $businessOtherPlan->getKey(),
            'status' => SubscriptionStatus::Active,
            'plan_type' => 'starter',
        ]);

        UserSubscription::query()->create([
            'user_id' => $delivery->getKey(),
            'status' => SubscriptionStatus::Active,
            'plan_type' => 'delivery_plus',
        ]);

        $this->actingAs($admin)
            ->post(route('platform.messaging.segments.preview'), [
                'persona_type' => PersonaType::Business->value,
                'latest_subscription_status' => SubscriptionStatus::Active->value,
                'latest_subscription_plan' => 'business_pro',
            ])
            ->assertOk()
            ->assertJsonPath('data.eligible_count', 3)
            ->assertJsonPath('data.matched_count', 1)
            ->assertJsonPath('data.breakdown.business', 1)
            ->assertJsonPath('data.eligible_breakdown.business', 2)
            ->assertJsonPath('data.breakdown.delivery', 0);
    }
}
