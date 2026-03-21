<?php

namespace App\Http\Middleware;

use App\Enums\AuditActionKey;
use App\Enums\ClientApp;
use App\Enums\FeatureToggleKey;
use App\Enums\UserRole;
use App\Services\Feature\FeatureToggleService;
use App\Services\Observability\ApiDebugPayloadFactory;
use App\Support\Logging\LogSanitizer;
use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class LogRequestLifecycle
{
    public function __construct(
        protected LogSanitizer $logSanitizer,
        protected ApiDebugPayloadFactory $apiDebugPayloadFactory,
        protected FeatureToggleService $featureToggleService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $startedAt = microtime(true);
        $queries = [];
        $debugEnabled = $request->expectsJson()
            && $this->featureToggleService->enabled(FeatureToggleKey::ApiDebugPayload, [
                'user' => $request->user(),
                'email' => $request->user()?->email,
                'phone' => $request->user()?->phone_number,
                'city' => $request->user()?->profile?->city,
            ]);

        DB::listen(function (QueryExecuted $query) use (&$queries, $debugEnabled): void {
            $payload = [
                'sql' => $query->sql,
                'bindings' => $this->logSanitizer->sanitizeBindings($query->bindings),
                'time_ms' => $query->time,
                'sanitized' => true,
            ];

            Log::channel('sql')->debug('sql.query', $payload);

            if ($debugEnabled) {
                $queries[] = $payload;
            }
        });

        Log::channel('request')->info(AuditActionKey::ApiRequestEntry->value, [
            'request_id' => $request->attributes->get('request_id'),
            'route' => optional($request->route())->getName(),
            'path' => $request->path(),
            'method' => $request->method(),
            'actor_id' => $request->user()?->getKey(),
            'actor_role' => $request->user()?->role?->value,
            'client_app' => $request->is('backoffice/*') ? ClientApp::Backoffice->value : ClientApp::PlatformApi->value,
            'params' => $this->logSanitizer->sanitizeRequest($request),
        ]);

        $response = $next($request);
        $durationMs = (microtime(true) - $startedAt) * 1000;

        if ($debugEnabled) {
            $request->attributes->set(
                'api_debug_payload',
                $this->apiDebugPayloadFactory->build($request, $durationMs, $queries),
            );

            if ($response instanceof JsonResponse) {
                $data = $response->getData(true);
                $data['debug'] = $request->attributes->get('api_debug_payload');
                $response->setData($data);
            }
        }

        Log::channel('request')->info(AuditActionKey::ApiRequestExit->value, [
            'request_id' => $request->attributes->get('request_id'),
            'route' => optional($request->route())->getName(),
            'status' => $response->isSuccessful() ? 'pass' : 'fail',
            'http_status' => $response->getStatusCode(),
            'duration_ms' => round($durationMs, 2),
            'actor_id' => $request->user()?->getKey(),
            'actor_role' => $request->user()?->role?->value ?? UserRole::User->value,
            'sanitized' => true,
        ]);

        return $response;
    }
}
