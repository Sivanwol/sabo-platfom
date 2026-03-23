<?php

namespace Tests\Feature\Feature;

use Illuminate\Contracts\Debug\ExceptionHandler as ExceptionHandlerContract;
use Illuminate\Foundation\Exceptions\ReportableHandler;
use ReflectionClass;
use ReflectionFunction;
use Tests\TestCase;

class SentryIntegrationTest extends TestCase
{
    public function test_unhandled_exceptions_are_reported_to_sentry_via_laravel_exception_pipeline(): void
    {
        $reportCallbacks = $this->reportCallbacks();

        $this->assertNotEmpty($reportCallbacks);
        $this->assertTrue(
            collect($reportCallbacks)
                ->map(fn (ReportableHandler $reportableHandler): string => $this->reportableCallbackFile($reportableHandler))
                ->contains(fn (string $path): bool => str_ends_with(
                    str_replace('\\', '/', $path),
                    'vendor/sentry/sentry-laravel/src/Sentry/Laravel/Integration.php'
                )),
            'Expected Sentry to register a Laravel reportable callback.'
        );
    }

    /**
     * @return list<ReportableHandler>
     */
    private function reportCallbacks(): array
    {
        $handler = app(ExceptionHandlerContract::class);
        $reflection = new ReflectionClass($handler);

        if ($reflection->hasProperty('appExceptionHandler')) {
            $handler = $reflection->getProperty('appExceptionHandler')->getValue($handler);
            $reflection = new ReflectionClass($handler);
        }

        return $reflection->getProperty('reportCallbacks')->getValue($handler);
    }

    private function reportableCallbackFile(ReportableHandler $reportableHandler): string
    {
        $callback = (new ReflectionClass($reportableHandler))
            ->getProperty('callback')
            ->getValue($reportableHandler);

        return (new ReflectionFunction($callback))->getFileName();
    }
}
