<?php

namespace App\Http\Controllers\Api\V1\Messaging;

use App\Actions\Messaging\BuildSegmentAudienceAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Messaging\SegmentPreviewRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class SegmentPreviewController extends Controller
{
    use InteractsWithApiResponses;

    public function __construct(private readonly BuildSegmentAudienceAction $buildSegmentAudienceAction) {}

    public function __invoke(SegmentPreviewRequest $request): JsonResponse
    {
        $result = $this->buildSegmentAudienceAction->execute($request->validated());

        return $this->apiSuccess(
            message: 'Segment preview generated successfully.',
            data: [
                'eligible_count' => $result['eligible_count'],
                'matched_count' => $result['matched_count'],
                'matched_percentage' => $result['matched_percentage'],
                'breakdown' => $result['breakdown'],
                'eligible_breakdown' => $result['eligible_breakdown'],
                'user_ids' => $result['users']->pluck('id')->all(),
            ],
        );
    }
}
