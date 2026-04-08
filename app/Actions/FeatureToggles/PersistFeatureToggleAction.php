<?php

namespace App\Actions\FeatureToggles;

use App\Enums\FeatureTargetScope;
use App\Models\FeatureToggle;
use Illuminate\Support\Arr;

class PersistFeatureToggleAction
{
    public function __construct(
        private readonly ResolveFeatureToggleAudienceAction $resolveFeatureToggleAudienceAction,
    ) {}

    /**
     * @param  array{
     *     key: string,
     *     enabled: bool,
     *     description: ?string,
     *     conditions: array<string, mixed>,
     *     selected_user_ids: array<int, string>
     * }  $payload
     */
    public function execute(?FeatureToggle $featureToggle, array $payload): FeatureToggle
    {
        $featureToggle ??= new FeatureToggle;

        $featureToggle->fill([
            'key' => $payload['key'],
            'enabled' => $payload['enabled'],
            'description' => $payload['description'],
            'conditions' => Arr::except($payload['conditions'], ['snapshot']),
            'pending_sync' => true,
        ]);
        $featureToggle->save();

        $featureToggle->targets()->delete();

        $targets = collect($payload['selected_user_ids'])
            ->map(fn (string $userId): array => [
                'scope' => FeatureTargetScope::User->value,
                'value' => $userId,
                'enabled' => true,
                'priority' => 100,
            ])
            ->all();

        if ($targets !== []) {
            $featureToggle->targets()->createMany($targets);
        }

        $featureToggle->load('targets');

        $audience = ($this->resolveFeatureToggleAudienceAction)($this->buildDefinition($featureToggle));

        $featureToggle->forceFill([
            'conditions' => [
                ...Arr::except($payload['conditions'], ['snapshot']),
                'snapshot' => Arr::except($audience, ['users']),
            ],
        ])->saveQuietly();

        return $featureToggle->fresh(['targets']);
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
            'csv_emails' => $conditions['csv_emails'] ?? [],
        ];
    }
}
