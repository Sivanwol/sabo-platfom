<?php

namespace App\Console\Commands;

use App\Actions\FeatureToggles\SyncAllFeatureTogglesToPennantAction;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('feature-toggles:sync')]
#[Description('Purge and rebuild all feature toggles in Laravel Pennant')]
class SyncFeatureTogglesCommand extends Command
{
    public function __construct(
        private readonly SyncAllFeatureTogglesToPennantAction $syncAllFeatureTogglesToPennantAction,
    ) {
        parent::__construct();
    }

    public function handle(): int
    {
        $count = $this->syncAllFeatureTogglesToPennantAction->execute();

        $this->info("Rebuilt {$count} feature toggles.");

        return self::SUCCESS;
    }
}
