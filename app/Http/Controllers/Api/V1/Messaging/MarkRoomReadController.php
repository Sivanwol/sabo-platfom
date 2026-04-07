<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\MarkRoomReadAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\MarkRoomReadRequest;
use App\Models\MessageRoom;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class MarkRoomReadController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly MarkRoomReadAction $markRoomReadAction) {}

    public function __invoke(MarkRoomReadRequest $request, MessageRoom $room): JsonResponse
    {
        $readState = $this->markRoomReadAction->execute(
            room: $room,
            actor: $request->user(),
            messageId: $request->validated('message_id'),
        );

        return $this->apiSuccess(
            message: 'Room read state updated successfully.',
            data: [
                'read_state' => [
                    'last_read_message_id' => $readState->last_read_message_id,
                    'read_at' => $readState->read_at?->toIso8601String(),
                    'last_synced_at' => $readState->last_synced_at?->toIso8601String(),
                ],
            ],
        );
    }
}
