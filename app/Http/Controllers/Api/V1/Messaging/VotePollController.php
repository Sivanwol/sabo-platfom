<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\AuthorizeMessageRoomAccessAction;
use App\Events\PollUpdated;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\VotePollRequest;
use App\Models\MessagePoll;
use App\Models\MessagePollVote;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VotePollController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly AuthorizeMessageRoomAccessAction $authorizeMessageRoomAccessAction) {}

    public function __invoke(VotePollRequest $request, MessagePoll $poll): JsonResponse
    {
        if (! $this->authorizeMessageRoomAccessAction->execute($poll->room, $request->user())) {
            throw new AuthorizationException;
        }

        $validated = $request->validated();
        $optionIds = collect($validated['option_ids'])
            ->filter(fn (string $optionId): bool => $poll->options()->whereKey($optionId)->exists())
            ->values();

        if ($optionIds->isEmpty()) {
            throw ValidationException::withMessages([
                'option_ids' => ['No valid poll options were provided.'],
            ]);
        }

        DB::transaction(function () use ($poll, $request, $optionIds): void {
            if (! $poll->type?->allowsMultipleChoices()) {
                MessagePollVote::query()
                    ->where('poll_id', $poll->getKey())
                    ->where('user_id', $request->user()->getKey())
                    ->delete();
            }

            foreach ($optionIds as $optionId) {
                MessagePollVote::query()->firstOrCreate([
                    'poll_id' => $poll->getKey(),
                    'option_id' => $optionId,
                    'user_id' => $request->user()->getKey(),
                ]);
            }
        });

        try {
            activity()
                ->useLogName('messaging')
                ->causer($request->user())
                ->performedOn($poll)
                ->withProperties([
                    'room_id' => $poll->room_id,
                    'option_ids' => $optionIds->all(),
                ])
                ->event('poll_voted')
                ->log('messaging.poll_voted');
        } catch (\Throwable $exception) {
            report($exception);
        }

        PollUpdated::dispatch($poll->fresh(['options.votes', 'votes']));

        return $this->apiSuccess(
            message: 'Poll vote recorded successfully.',
            data: [
                'poll_id' => $poll->getKey(),
                'option_ids' => $optionIds->all(),
            ],
        );
    }
}
