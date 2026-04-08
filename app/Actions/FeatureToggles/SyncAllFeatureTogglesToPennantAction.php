<?php

namespace App\Actions\FeatureToggles;

use App\Models\FeatureToggle;
use Laravel\Pennant\Feature;

class SyncAllFeatureTogglesToPennantAction
{
    public function __construct(
        private readonly SyncFeatureToggleToPennantAction $syncFeatureToggleToPennantAction,
    ) {}

    public function execute(): int
    {
        Feature::purge();

        $count = 0;

        FeatureToggle::query()
            ->with('targets')
            ->orderBy('key')
            ->get()
            ->each(function (FeatureToggle $featureToggle) use (&$count): void {
                ($this->syncFeatureToggleToPennantAction)($featureToggle);
                $count++;
            });

        return $count;
    }
}
