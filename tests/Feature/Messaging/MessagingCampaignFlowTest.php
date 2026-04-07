<?php

namespace Tests\Feature\Messaging;

use App\Enums\MessageAudienceType;
use App\Enums\MessageKind;
use App\Enums\MessageRoomType;
use App\Models\MessageCampaign;
use App\Models\MessageRoom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Passport\Passport;
use Tests\TestCase;

class MessagingCampaignFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_launch_a_direct_campaign_and_user_can_mark_room_as_read(): void
    {
        $admin = User::factory()->admin()->create();
        $recipient = User::factory()->business()->create();

        $this->actingAs($admin)
            ->post(route('platform.messaging.campaigns.store'), [
                'audience_type' => MessageAudienceType::Direct->value,
                'room_type' => MessageRoomType::Direct->value,
                'message_kind' => MessageKind::Plain->value,
                'user_ids' => [$recipient->getKey()],
                'subject' => 'Operations update',
                'body' => 'Hello from the backoffice.',
                'metadata' => ['icon' => 'info'],
            ])
            ->assertOk()
            ->assertJsonPath('data.campaign.matched_users', 1);

        $room = MessageRoom::query()->firstOrFail();
        $campaign = MessageCampaign::query()->firstOrFail();

        $this->assertDatabaseHas('message_room_memberships', [
            'room_id' => $room->getKey(),
            'user_id' => $admin->getKey(),
            'is_staff' => true,
        ]);

        $this->assertDatabaseHas('message_room_memberships', [
            'room_id' => $room->getKey(),
            'user_id' => $recipient->getKey(),
            'is_staff' => false,
        ]);

        $this->assertDatabaseHas('message_campaign_deliveries', [
            'campaign_id' => $campaign->getKey(),
            'user_id' => $recipient->getKey(),
            'room_id' => $room->getKey(),
        ]);

        $this->actingAs($recipient)
            ->get(route('platform.messaging.rooms.index'))
            ->assertOk()
            ->assertJsonPath('data.rooms.0.unread_count', 1);

        $this->actingAs($recipient)
            ->post(route('platform.messaging.rooms.read', $room), [])
            ->assertOk();

        $this->actingAs($recipient)
            ->get(route('platform.messaging.rooms.index'))
            ->assertOk()
            ->assertJsonPath('data.rooms.0.unread_count', 0);
    }

    public function test_admin_can_see_support_created_threads_even_without_membership(): void
    {
        $support = User::factory()->support()->create();
        $admin = User::factory()->admin()->create();
        $recipient = User::factory()->delivery()->create();

        $this->actingAs($support)
            ->post(route('platform.messaging.campaigns.store'), [
                'audience_type' => MessageAudienceType::Direct->value,
                'room_type' => MessageRoomType::Support->value,
                'message_kind' => MessageKind::Plain->value,
                'user_ids' => [$recipient->getKey()],
                'body' => 'Support check-in.',
            ])
            ->assertOk();

        $roomId = MessageRoom::query()->value('id');

        $this->actingAs($admin)
            ->get(route('platform.messaging.rooms.index'))
            ->assertOk()
            ->assertJsonFragment(['id' => $roomId]);
    }

    public function test_passport_authenticated_clients_can_access_the_api_contract(): void
    {
        $admin = User::factory()->admin()->create();

        Passport::actingAs($admin);

        $this->postJson(route('api.v1.messaging.segments.preview'), [
            'persona_type' => 'business',
        ])->assertOk();
    }
}
