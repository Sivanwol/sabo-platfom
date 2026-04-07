<?php

namespace Tests\Feature\Messaging;

use App\Enums\MessageRoomType;
use App\Enums\MessageRoomVisibilityScope;
use App\Enums\UserRole;
use App\Models\MessagePoll;
use App\Models\MessageRoom;
use App\Models\MessageRoomMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessagingPollVotingTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_choice_poll_votes_replace_previous_selection(): void
    {
        $admin = User::factory()->admin()->create();
        $recipient = User::factory()->delivery()->create();
        $room = $this->makeRoom($admin, $recipient);

        $this->actingAs($admin)
            ->post(route('platform.messaging.rooms.messages.store', $room), [
                'kind' => 'poll',
                'body' => 'Please choose one option.',
                'poll' => [
                    'question' => 'Which delivery window works best?',
                    'type' => 'single_choice',
                    'options' => [
                        ['label' => 'Morning'],
                        ['label' => 'Evening'],
                    ],
                ],
            ])
            ->assertOk();

        $poll = MessagePoll::query()->with('options')->firstOrFail();
        $firstOption = $poll->options->first();
        $secondOption = $poll->options->last();

        $this->actingAs($recipient)
            ->post(route('platform.messaging.polls.vote', $poll), [
                'option_ids' => [$firstOption->getKey()],
            ])
            ->assertOk();

        $this->assertDatabaseCount('message_poll_votes', 1);

        $this->actingAs($recipient)
            ->post(route('platform.messaging.polls.vote', $poll), [
                'option_ids' => [$secondOption->getKey()],
            ])
            ->assertOk();

        $this->assertDatabaseCount('message_poll_votes', 1);
        $this->assertDatabaseHas('message_poll_votes', [
            'poll_id' => $poll->getKey(),
            'option_id' => $secondOption->getKey(),
            'user_id' => $recipient->getKey(),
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
