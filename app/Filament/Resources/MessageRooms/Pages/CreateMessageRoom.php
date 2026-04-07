<?php

namespace App\Filament\Resources\MessageRooms\Pages;

use App\Actions\Messaging\BuildSegmentAudienceAction;
use App\Actions\Messaging\LaunchMessageCampaignAction;
use App\Enums\MessageAudienceType;
use App\Enums\MessageKind;
use App\Enums\MessagePollType;
use App\Enums\MessageRoomType;
use App\Filament\Resources\MessageRooms\MessageRoomResource;
use App\Models\MessageRoom;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Validation\ValidationException;

class CreateMessageRoom extends CreateRecord
{
    protected static string $resource = MessageRoomResource::class;

    private ?MessageRoom $createdRoom = null;

    public function mount(): void
    {
        parent::mount();

        $userId = request()->query('user');
        $userIds = collect(explode(',', (string) request()->query('users')))
            ->filter(fn (string $value): bool => filled($value))
            ->values()
            ->all();

        if (filled($userId)) {
            $this->form->fill([
                'audience_type' => MessageAudienceType::Direct->value,
                'user_ids' => [$userId],
            ]);

            return;
        }

        if ($userIds !== []) {
            $this->form->fill([
                'audience_type' => count($userIds) === 1
                    ? MessageAudienceType::Direct->value
                    : MessageAudienceType::Bulk->value,
                'user_ids' => $userIds,
            ]);
        }
    }

    protected function handleRecordCreation(array $data): MessageRoom
    {
        $payload = $this->buildCampaignPayload($data);
        $this->guardPayload($payload);

        $result = app(LaunchMessageCampaignAction::class)->execute(auth()->user(), $payload);
        $this->createdRoom = $result['room'];

        Notification::make()
            ->success()
            ->title('ההודעה נשלחה בהצלחה')
            ->send();

        return $result['room'];
    }

    protected function getRedirectUrl(): string
    {
        return MessageRoomResource::getUrl('view', ['record' => $this->createdRoom ?? $this->getRecord()]);
    }

    /**
     * @return array<string, mixed>
     */
    public function getAudiencePreview(): array
    {
        $state = $this->form->getRawState();
        $payload = $this->buildCampaignPayload($state);

        if (filled($payload['user_ids'] ?? null)) {
            $users = User::query()->whereIn('id', $payload['user_ids'])->get();

            return [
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
            ];
        }

        return app(BuildSegmentAudienceAction::class)->execute($payload);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function buildCampaignPayload(array $data): array
    {
        $audienceType = MessageAudienceType::from((string) ($data['audience_type'] ?? MessageAudienceType::Direct->value));
        $roomType = match ($audienceType) {
            MessageAudienceType::Direct => MessageRoomType::Direct,
            MessageAudienceType::Bulk => MessageRoomType::Support,
            MessageAudienceType::Segment => MessageRoomType::SegmentBroadcast,
            MessageAudienceType::System => MessageRoomType::SystemBroadcast,
        };

        $messageKind = $data['message_kind'] ?? ($audienceType === MessageAudienceType::System ? MessageKind::System->value : MessageKind::Plain->value);
        $metadata = array_filter([
            'icon' => $data['icon'] ?? null,
            'action_label' => $data['action_label'] ?? null,
            'action_url' => $data['action_url'] ?? null,
        ], fn (mixed $value): bool => filled($value));

        return [
            'audience_type' => $audienceType->value,
            'room_type' => $roomType->value,
            'message_kind' => $messageKind,
            'subject' => $data['subject'] ?? null,
            'body' => $data['body'] ?? null,
            'metadata' => $metadata,
            'requires_secret_confirmation' => in_array($audienceType, [MessageAudienceType::Segment, MessageAudienceType::System], true),
            'system_password' => $data['system_password'] ?? null,
            'user_ids' => array_values(array_filter($data['user_ids'] ?? [])),
            'persona_type' => $data['persona_type'] ?? null,
            'status' => $data['status'] ?? null,
            'latest_subscription_status' => $data['latest_subscription_status'] ?? null,
            'latest_subscription_plan' => $data['latest_subscription_plan'] ?? null,
            'region_id' => $data['region_id'] ?? null,
            'created_from' => $data['created_from'] ?? null,
            'created_to' => $data['created_to'] ?? null,
            'advanced_filters' => array_values(array_filter($data['advanced_filters'] ?? [], fn (array $filter): bool => filled($filter['scope'] ?? null) && filled($filter['field'] ?? null))),
            'poll' => $messageKind !== MessageKind::Poll->value ? null : [
                'question' => $data['poll']['question'] ?? null,
                'type' => $data['poll']['type'] ?? MessagePollType::SingleChoice->value,
                'options' => array_values(array_filter($data['poll']['options'] ?? [], fn (array $option): bool => filled($option['label'] ?? null))),
                'closes_at' => $data['poll']['closes_at'] ?? null,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function guardPayload(array $payload): void
    {
        if ($payload['audience_type'] === MessageAudienceType::Direct->value && count($payload['user_ids'] ?? []) !== 1) {
            throw ValidationException::withMessages([
                'user_ids' => ['יש לבחור משתמש אחד בלבד להודעה ישירה.'],
            ]);
        }

        if ($payload['audience_type'] === MessageAudienceType::Bulk->value && count($payload['user_ids'] ?? []) < 2) {
            throw ValidationException::withMessages([
                'user_ids' => ['יש לבחור לפחות שני משתמשים לשליחה קבוצתית.'],
            ]);
        }
    }
}
