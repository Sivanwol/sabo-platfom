<?php

namespace App\Http\Controllers\Api\V1;

use App\Data\Api\V1\PingData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\PingRequest;
use App\Support\Api\InteractsWithApiResponses;
use Illuminate\Http\JsonResponse;

class PingController extends Controller
{
    use InteractsWithApiResponses;

    public function __invoke(PingRequest $request): JsonResponse
    {
        $data = PingData::from($request->validated());

        return $this->apiSuccess(
            message: __('api.ping_success'),
            data: [
                'echo' => $data->echo,
                'timestamp' => now()->toIso8601String(),
            ],
        );
    }
}
