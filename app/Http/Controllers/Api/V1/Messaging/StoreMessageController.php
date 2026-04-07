<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\SendMessageAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\StoreMessageRequest;
use App\Models\MessageRoom;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class StoreMessageController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly SendMessageAction $sendMessageAction) {}

    public function __invoke(StoreMessageRequest $request, MessageRoom $room): JsonResponse
    {
        $message = $this->sendMessageAction->execute($room, $request->user(), $request->validated());

        return $this->apiSuccess(
            message: 'Message sent successfully.',
            data: [
                'message' => [
                    'id' => $message->getKey(),
                    'room_id' => $message->room_id,
                    'kind' => $message->kind?->value,
                    'body' => $message->body,
                    'is_redacted' => $message->is_redacted,
                    'metadata' => $message->metadata,
                    'created_at' => $message->created_at?->toIso8601String(),
                ],
            ],
        );
    }
}
