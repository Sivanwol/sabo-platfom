<?php

namespace App\Integrations\Posthog;

use App\Contracts\Analytics\AnalyticsProvider;
use PostHog\PostHog;

class PosthogAnalyticsProvider implements AnalyticsProvider
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function capture(string $event, ?string $distinctId, array $properties = []): void
    {
        if ($distinctId === null || config('services.posthog.key') === null) {
            return;
        }

        PostHog::capture([
            'distinctId' => $distinctId,
            'event' => $event,
            'properties' => $properties,
        ]);
    }
}
