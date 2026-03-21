<?php

namespace App\Support\Api;

use App\Enums\ApiResponseStatus;
use Illuminate\Http\JsonResponse;

trait InteractsWithApiResponses
{
    /**
     * @param  array<string, mixed>|list<mixed>|null  $data
     * @param  array<string, mixed>|null  $meta
     */
    protected function apiSuccess(string $message, ?array $data = null, ?array $meta = null): JsonResponse
    {
        return ApiResponse::make(
            status: ApiResponseStatus::Pass,
            message: $message,
            data: $data,
            meta: $meta,
            debug: request()->attributes->get('api_debug_payload'),
        );
    }

    /**
     * @param  array<string, mixed>|list<mixed>|null  $errors
     * @param  array<string, mixed>|null  $meta
     */
    protected function apiFailure(string $message, ?array $errors = null, ?array $meta = null, int $httpStatus = 422): JsonResponse
    {
        return ApiResponse::make(
            status: ApiResponseStatus::Fail,
            message: $message,
            errors: $errors,
            meta: $meta,
            debug: request()->attributes->get('api_debug_payload'),
            httpStatus: $httpStatus,
        );
    }
}
