<?php

namespace App\Actions\Messaging;

use App\Enums\MessageAudienceType;
use App\Enums\MessageRoomType;
use App\Enums\MessageRoomVisibilityScope;
use App\Enums\UserRole;
use App\Models\MessageCampaign;
use App\Models\MessageCampaignDelivery;
use App\Models\MessageRoom;
use App\Models\MessageRoomMembership;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LaunchMessageCampaignAction
{
    public function __construct(
        private readonly BuildSegmentAudienceAction $buildSegmentAudienceAction,
        private readonly SendMessageAction $sendMessageAction,
    ) {}

    /**
     * @return array{campaign: MessageCampaign, room: MessageRoom, recipients: Collection<int, User>}
     */
    public function execute(User $actor, array $payload): array
    {
        $audienceType = $payload['audience_type'] instanceof MessageAudienceType
            ? $payload['audience_type']
            : MessageAudienceType::from((string) $payload['audience_type']);

        if (in_array($audienceType, [MessageAudienceType::System, MessageAudienceType::Segment], true) && $actor->role !== UserRole::Admin) {
            throw new AuthorizationException;
        }

        if (($payload['requires_secret_confirmation'] ?? false) && ! hash_equals((string) config('messaging.system_password'), (string) ($payload['system_password'] ?? ''))) {
            throw ValidationException::withMessages([
                'system_password' => ['Invalid system password.'],
            ]);
        }

        $audience = $this->resolveAudience($actor, $payload, $audienceType);
        $recipients = $audience['users'];

        if ($recipients->isEmpty()) {
            throw ValidationException::withMessages([
                'user_ids' => ['The selected audience is empty.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $payload, $audience, $recipients, $audienceType): array {
            $room = $this->resolveOrCreateRoom($actor, $payload, $recipients);

            $campaign = MessageCampaign::query()->create([
                'audience_type' => $audienceType,
                'room_type' => $payload['room_type'],
                'message_kind' => $payload['message_kind'],
                'created_by_user_id' => $actor->getKey(),
                'name' => $payload['name'] ?? null,
                'subject' => $payload['subject'] ?? null,
                'message_body' => $payload['body'] ?? null,
                'message_metadata' => $payload['metadata'] ?? null,
                'segment_definition' => $audience['filters'],
                'segment_snapshot' => [
                    'eligible_count' => $audience['eligible_count'],
                    'matched_count' => $audience['matched_count'],
                    'matched_percentage' => $audience['matched_percentage'],
                    'breakdown' => $audience['breakdown'],
                    'eligible_breakdown' => $audience['eligible_breakdown'],
                ],
                'total_eligible_users' => $audience['eligible_count'],
                'matched_users' => $audience['matched_count'],
                'requires_secret_confirmation' => (bool) ($payload['requires_secret_confirmation'] ?? false),
                'launched_at' => now(),
            ]);

            foreach ($recipients as $recipient) {
                MessageRoomMembership::query()->firstOrCreate(
                    [
                        'room_id' => $room->getKey(),
                        'user_id' => $recipient->getKey(),
                    ],
                    [
                        'is_staff' => $recipient->isStaff(),
                        'can_reply' => $room->allowsReplies(),
                        'is_initiator' => false,
                        'joined_at' => now(),
                    ],
                );

                MessageCampaignDelivery::query()->create([
                    'campaign_id' => $campaign->getKey(),
                    'user_id' => $recipient->getKey(),
                    'room_id' => $room->getKey(),
                    'status' => 'delivered',
                    'delivered_at' => now(),
                    'metadata' => [
                        'persona_type' => $recipient->persona_type?->value,
                    ],
                ]);
            }

            $this->sendMessageAction->execute($room, $actor, [
                'kind' => $payload['message_kind'],
                'source' => 'backoffice',
                'body' => $payload['body'] ?? '',
                'metadata' => array_merge($payload['metadata'] ?? [], [
                    'subject' => $payload['subject'] ?? null,
                    'campaign_id' => $campaign->getKey(),
                ]),
                'poll' => $payload['poll'] ?? null,
            ]);

            try {
                activity()
                    ->useLogName('messaging')
                    ->causer($actor)
                    ->performedOn($campaign)
                    ->withProperties([
                        'room_id' => $room->getKey(),
                        'audience_type' => $campaign->audience_type?->value,
                        'matched_users' => $campaign->matched_users,
                    ])
                    ->event('campaign_launched')
                    ->log('messaging.campaign_launched');
            } catch (\Throwable $exception) {
                report($exception);
            }

            return [
                'campaign' => $campaign->load('deliveries'),
                'room' => $room->load(['memberships.user', 'messages']),
                'recipients' => $recipients,
            ];
        });
    }

    /**
     * @return array{
     *     users: Collection<int, User>,
     *     eligible_count: int,
     *     matched_count: int,
     *     matched_percentage: float,
     *     breakdown: array<string, int>,
     *     eligible_breakdown: array<string, int>,
     *     filters: array<string, mixed>
     * }
     */
    private function resolveAudience(User $actor, array $payload, MessageAudienceType $audienceType): array
    {
        if (filled($payload['user_ids'] ?? null)) {
            $users = User::query()
                ->whereIn('id', $payload['user_ids'])
                ->get();

            return [
                'users' => $users,
                'eligible_count' => $users->count(),
                'matched_count' => $users->count(),
                'matched_percentage' => $users->isEmpty() ? 0.0 : 100.0,
                'breakdown' => [
                    'business' => $users->where('persona_type', 'business')->count(),
                    'delivery' => $users->where('persona_type', 'delivery')->count(),
                    'staff' => $users->filter(fn (User $user): bool => $user->isStaff())->count(),
                ],
                'eligible_breakdown' => [
                    'business' => $users->where('persona_type', 'business')->count(),
                    'delivery' => $users->where('persona_type', 'delivery')->count(),
                    'staff' => $users->filter(fn (User $user): bool => $user->isStaff())->count(),
                ],
                'filters' => ['user_ids' => $payload['user_ids']],
            ];
        }

        $filters = $payload;

        if ($audienceType === MessageAudienceType::System && ! isset($filters['include_staff'])) {
            $filters['include_staff'] = false;
        }

        return $this->buildSegmentAudienceAction->execute($filters);
    }

    /**
     * @param  Collection<int, User>  $recipients
     */
    private function resolveOrCreateRoom(User $actor, array $payload, Collection $recipients): MessageRoom
    {
        if (
            count($payload['user_ids'] ?? []) === 1
            && ($payload['room_type'] instanceof MessageRoomType
                ? $payload['room_type']->value
                : (string) $payload['room_type']) === 'direct'
        ) {
            $recipientId = $recipients->first()?->getKey();

            if ($recipientId !== null) {
                $existingRoom = MessageRoom::query()
                    ->where('type', 'direct')
                    ->whereHas('memberships', fn ($query) => $query->where('user_id', $actor->getKey()))
                    ->whereHas('memberships', fn ($query) => $query->where('user_id', $recipientId))
                    ->has('memberships', '=', 2)
                    ->first();

                if ($existingRoom !== null) {
                    return $existingRoom;
                }
            }
        }

        $room = MessageRoom::query()->create([
            'type' => $payload['room_type'],
            'visibility_scope' => $actor->role === UserRole::Admin
                ? MessageRoomVisibilityScope::AdminOverridesSupport
                : MessageRoomVisibilityScope::SameRoleShared,
            'allow_replies' => ($payload['room_type'] instanceof MessageRoomType
                ? $payload['room_type']
                : MessageRoomType::from((string) $payload['room_type']))->allowsReplies(),
            'initiated_by_user_id' => $actor->getKey(),
            'created_by_user_id' => $actor->getKey(),
            'subject' => $payload['subject'] ?? null,
            'source' => 'backoffice',
            'segment_definition' => collect($payload)->only([
                'persona_type',
                'status',
                'latest_subscription_status',
                'latest_subscription_plan',
                'city_id',
                'region_id',
                'created_from',
                'created_to',
                'advanced_filters',
            ])->filter()->all(),
        ]);

        MessageRoomMembership::query()->create([
            'room_id' => $room->getKey(),
            'user_id' => $actor->getKey(),
            'is_staff' => true,
            'can_reply' => true,
            'is_initiator' => true,
            'joined_at' => now(),
        ]);

        return $room;
    }
}
