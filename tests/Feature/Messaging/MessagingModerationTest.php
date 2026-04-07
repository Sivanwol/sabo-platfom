<?php

namespace Tests\Feature\Messaging;

use App\Enums\MessageRoomType;
use App\Enums\MessageRoomVisibilityScope;
use App\Enums\UserRole;
use App\Models\MessageMessage;
use App\Models\MessageRoom;
use App\Models\MessageRoomMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_phone_and_email_are_redacted_and_recorded(): void
    {
        $user = User::factory()->business()->create();
        $support = User::factory()->support()->create();
        $room = $this->makeRoom($support, $user);

        $this->actingAs($user)
            ->post(route('platform.messaging.rooms.messages.store', $room), [
                'kind' => 'plain',
                'body' => 'Call me at +972 50 123 4567 or email me at test@example.com',
            ])
            ->assertOk();

        $message = MessageMessage::query()->firstOrFail();

        $this->assertSame('Call me at [redacted:phone] or email me at [redacted:email]', $message->body);
        $this->assertTrue($message->is_redacted);
        $this->assertDatabaseCount('message_moderation_events', 2);
    }

    public function test_card_detection_can_freeze_a_user_after_a_violation(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->delivery()->create();
        $room = $this->makeRoom($admin, $user);

        $this->actingAs($user)
            ->post(route('platform.messaging.rooms.messages.store', $room), [
                'kind' => 'plain',
                'body' => 'My card is 4242 4242 4242 4242',
            ])
            ->assertOk();

        $this->assertTrue((bool) $user->fresh()->is_frozen);

        $this->assertDatabaseHas('message_moderation_events', [
            'affected_user_id' => $user->getKey(),
            'match_type' => 'card',
            'escalation_action' => 'freeze',
        ]);
    }

    private function makeRoom(User $staffUser, User $recipient): MessageRoom
    {
        $room = MessageRoom::query()->create([
            'type' => MessageRoomType::Direct,
            'visibility_scope' => $staffUser->role === UserRole::Admin
                ? MessageRoomVisibilityScope::AdminOverridesSupport
                : MessageRoomVisibilityScope::SameRoleShared,
            'allow_replies' => true,
            'initiated_by_user_id' => $staffUser->getKey(),
            'created_by_user_id' => $staffUser->getKey(),
            'source' => 'backoffice',
        ]);

        MessageRoomMembership::query()->create([
            'room_id' => $room->getKey(),
            'user_id' => $staffUser->getKey(),
            'is_staff' => true,
            'can_reply' => true,
            'is_initiator' => true,
            'joined_at' => now(),
        ]);

        MessageRoomMembership::query()->create([
            'room_id' => $room->getKey(),
            'user_id' => $recipient->getKey(),
            'is_staff' => false,
            'can_reply' => true,
            'is_initiator' => false,
            'joined_at' => now(),
        ]);

        return $room;
    }
}
