<?php

namespace App\Support;

use Spatie\Activitylog\ActivityLogger;

class Audit
{
    public static function systemActivity(string $source = 'system'): ActivityLogger
    {
        if (! in_array($source, self::systemSources(), true)) {
            $source = 'system';
        }

        return activity()
            ->withProperties([
                'system_source' => $source,
            ]);
    }

    public static function systemSources(): array
    {
        return ['queue', 'cron', 'event', 'job', 'system'];
    }
}
