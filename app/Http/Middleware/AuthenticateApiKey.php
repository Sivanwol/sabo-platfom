<?php

namespace App\Http\Middleware;

use App\Enums\ApiKeyStatus;
use App\Models\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Api-Key');

        if (! is_string($token) || $token === '') {
            return response()->json([
                'status' => 'fail',
                'message' => __('api.unauthorized'),
                'data' => null,
                'errors' => ['api_key' => [__('api.unauthorized')]],
            ], 401);
        }

        $apiKey = ApiKey::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $token))
            ->where('status', ApiKeyStatus::Active)
            ->first();

        if ($apiKey === null || $apiKey->user === null) {
            return response()->json([
                'status' => 'fail',
                'message' => __('api.unauthorized'),
                'data' => null,
                'errors' => ['api_key' => [__('api.unauthorized')]],
            ], 401);
        }

        $apiKey->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $request->ip(),
        ])->save();

        Auth::guard('api')->setUser($apiKey->user);
        $request->attributes->set('api_key', $apiKey);

        return $next($request);
    }
}
