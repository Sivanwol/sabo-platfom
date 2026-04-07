<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\LaunchMessageCampaignAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\LaunchCampaignRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class LaunchCampaignController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly LaunchMessageCampaignAction $launchMessageCampaignAction) {}

    public function __invoke(LaunchCampaignRequest $request): JsonResponse
    {
        $result = $this->launchMessageCampaignAction->execute($request->user(), $request->validated());

        return $this->apiSuccess(
            message: 'Campaign launched successfully.',
            data: [
                'campaign' => [
                    'id' => $result['campaign']->getKey(),
                    'matched_users' => $result['campaign']->matched_users,
                    'room_id' => $result['room']->getKey(),
                ],
            ],
        );
    }
}
