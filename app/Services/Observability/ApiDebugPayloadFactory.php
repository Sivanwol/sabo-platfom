<?php

namespace App\Services\Observability;

use Illuminate\Http\Request;

class ApiDebugPayloadFactory
{
    /**
     * @param  list<array<string, mixed>>  $queries
     * @return array<string, mixed>
     */
    public function build(Request $request, float $durationMs, array $queries): array
    {
        return [
            'request_id' => $request->attributes->get('request_id'),
            'route' => optional($request->route())->getName(),
            'path' => $request->path(),
            'duration_ms' => round($durationMs, 2),
            'query_count' => count($queries),
            'queries' => $queries,
        ];
    }
}
