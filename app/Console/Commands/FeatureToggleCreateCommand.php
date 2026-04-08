<?php

namespace App\Console\Commands;

use App\Models\FeatureToggle;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

#[Signature('feature-toggle:create {key : Feature key in uppercase code format} {--description= : Optional description} {--enabled : Enable immediately}')]
#[Description('Create a dynamic feature toggle and mark it pending sync')]
class FeatureToggleCreateCommand extends Command
{
    public function __construct()
    {
        parent::__construct();
    }

    public function handle(): int
    {
        $key = Str::upper(trim((string) $this->argument('key')));

        if (! preg_match('/^[A-Z][A-Z0-9_\/]*$/', $key)) {
            throw ValidationException::withMessages([
                'key' => ['The feature key may contain uppercase letters, numbers, underscores, and slashes only.'],
            ]);
        }

        $featureToggle = FeatureToggle::query()->firstOrCreate(
            ['key' => $key],
            [
                'enabled' => (bool) $this->option('enabled'),
                'description' => $this->option('description'),
                'conditions' => [],
                'pending_sync' => true,
            ],
        );

        if (! $featureToggle->wasRecentlyCreated) {
            $this->warn("Feature toggle [{$key}] already exists.");

            return self::INVALID;
        }

        $this->info("Feature toggle [{$key}] created successfully and marked pending sync.");

        return self::SUCCESS;
    }
}
