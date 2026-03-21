<?php

namespace App\Contracts\Analytics;

interface AnalyticsProvider
{
    /**
     * @param  array<string, mixed>  $properties
     */
    public function capture(string $event, ?string $distinctId, array $properties = []): void;
}
