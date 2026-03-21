<?php

namespace App\Support\Logging;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class LogSanitizer
{
    /**
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    public function sanitize(array $context): array
    {
        $sanitized = $context;

        foreach ([
            'password',
            'password_confirmation',
            'token',
            'secret',
            'authorization',
            'x-api-key',
            'code',
            'otp',
            'client_secret',
        ] as $key) {
            if (Arr::has($sanitized, $key)) {
                Arr::set($sanitized, $key, '[REDACTED]');
            }
        }

        $sanitized['sanitized'] = true;

        return $sanitized;
    }

    /**
     * @return array<string, mixed>
     */
    public function sanitizeRequest(Request $request): array
    {
        return $this->sanitize($request->all());
    }

    /**
     * @param  array<int, mixed>  $bindings
     * @return array<int, mixed>
     */
    public function sanitizeBindings(array $bindings): array
    {
        return array_map(function (mixed $binding): mixed {
            if (is_string($binding) && strlen($binding) > 128) {
                return '[TRUNCATED]';
            }

            return $binding;
        }, $bindings);
    }
}
