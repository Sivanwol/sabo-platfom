<?php

namespace App\Support\Api;

use App\Enums\ApiResponseStatus;
use Illuminate\Http\JsonResponse;

class ApiResponse
{
    /**
     * @param  array<string, mixed>|list<mixed>|null  $data
     * @param  array<string, mixed>|null  $meta
     * @param  array<string, mixed>|list<mixed>|null  $errors
     * @param  array<string, mixed>|null  $debug
     */
    public static function make(
        ApiResponseStatus $status,
        string $message,
        ?array $data = null,
        ?array $meta = null,
        ?array $errors = null,
        ?array $debug = null,
        int $httpStatus = 200,
    ): JsonResponse {
        $payload = [
            'status' => $status->value,
            'message' => $message,
            'data' => $data,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        if ($debug !== null) {
            $payload['debug'] = $debug;
        }

        return response()->json($payload, $httpStatus);
    }
}
