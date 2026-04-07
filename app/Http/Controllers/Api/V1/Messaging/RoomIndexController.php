<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\MessageRoom;
use App\Models\User;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class RoomIndexController extends Controller
{
    use InteractsWithApiResponses;

    public function __invoke(): JsonResponse
    {
        /** @var User $user */
        $user = auth()->user();

        $query = MessageRoom::query()
            ->with(['memberships.user', 'messages' => fn ($builder) => $builder->latest()->limit(1), 'readStates'])
            ->orderByDesc('latest_message_at')
            ->orderByDesc('created_at');

        if ($user->isStaff()) {
            $query->where(function ($builder) use ($user): void {
                $builder->whereHas('memberships', fn ($membership) => $membership->where('user_id', $user->getKey()));

                if ($user->role === UserRole::Admin) {
                    $builder->orWhereHas('createdBy', fn ($creator) => $creator->whereIn('role', [UserRole::Admin->value, UserRole::Support->value]));
                } elseif ($user->role === UserRole::Support) {
                    $builder->orWhereHas('createdBy', fn ($creator) => $creator->where('role', UserRole::Support->value));
                }
            });
        } else {
            $query->whereHas('memberships', fn ($membership) => $membership->where('user_id', $user->getKey()));
        }

        $rooms = $query->get()
            ->unique('id')
            ->values()
            ->map(fn (MessageRoom $room): array => $this->transformRoom($room, $user))
            ->all();

        return $this->apiSuccess(
            message: 'Rooms retrieved successfully.',
            data: ['rooms' => $rooms],
        );
    }

    private function transformRoom(MessageRoom $room, User $user): array
    {
        $lastReadState = $room->readStates->firstWhere('user_id', $user->getKey());
        $unreadCount = $room->messages
            ->filter(fn ($message): bool => $message->sender_user_id !== $user->getKey())
            ->filter(fn ($message): bool => $lastReadState === null || $lastReadState->read_at === null || $message->created_at?->gt($lastReadState->read_at))
            ->count();

        return [
            'id' => $room->getKey(),
            'type' => $room->type?->value,
            'subject' => $room->subject,
            'opening_message_excerpt' => $room->opening_message_excerpt,
            'latest_message_at' => $room->latest_message_at?->toIso8601String(),
            'unread_count' => $unreadCount,
            'initiator' => $room->initiatedBy?->only(['id', 'name', 'email']),
            'participants' => $room->memberships
                ->pluck('user')
                ->filter()
                ->map(fn ($participant) => $participant->only(['id', 'name', 'email']))
                ->values()
                ->all(),
        ];
    }
}
