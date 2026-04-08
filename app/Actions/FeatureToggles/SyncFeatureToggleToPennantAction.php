<?php

namespace App\Actions\FeatureToggles;

use App\Enums\FeatureTargetScope;
use App\Models\FeatureToggle;
use Illuminate\Support\Arr;
use Laravel\Pennant\Feature;

class SyncFeatureToggleToPennantAction
{
    public function __construct(
        private readonly ResolveFeatureToggleAudienceAction $resolveFeatureToggleAudienceAction,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(FeatureToggle $featureToggle): array
    {
        Feature::purge($featureToggle->key);

        $definition = $this->buildDefinition($featureToggle);
        $audience = ($this->resolveFeatureToggleAudienceAction)($definition);

        if ($featureToggle->enabled && $audience['is_global']) {
            Feature::activateForEveryone($featureToggle->key);
        }

        if ($featureToggle->enabled && $audience['users']->isNotEmpty()) {
            Feature::for($audience['users']->all())->activate($featureToggle->key);
        }

        $featureToggle->forceFill([
            'conditions' => [
                ...Arr::except($featureToggle->conditions ?? [], ['snapshot']),
                'snapshot' => Arr::except($audience, ['users']),
            ],
            'pending_sync' => false,
            'last_synced_at' => now(),
        ])->saveQuietly();

        return $audience;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDefinition(FeatureToggle $featureToggle): array
    {
        $conditions = $featureToggle->conditions ?? [];

        return [
            ...$conditions,
            'selected_user_ids' => $featureToggle->targets()
                ->where('scope', FeatureTargetScope::User->value)
                ->pluck('value')
                ->all(),
            'csv_emails' => $conditions['csv_emails'] ?? $featureToggle->targets()
                ->where('scope', FeatureTargetScope::Email->value)
                ->pluck('value')
                ->all(),
        ];
    }
}
