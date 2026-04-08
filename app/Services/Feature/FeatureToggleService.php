<?php

namespace App\Services\Feature;

use App\Actions\FeatureToggles\ResolveFeatureToggleAudienceAction;
use App\Enums\FeatureTargetScope;
use App\Enums\FeatureToggleKey;
use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FeatureToggleService
{
    public function __construct(
        private readonly ResolveFeatureToggleAudienceAction $resolveFeatureToggleAudienceAction,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function enabled(FeatureToggleKey|string $key, array $context = []): bool
    {
        if (! Schema::hasTable('feature_toggles') || ! Schema::hasTable('feature_toggle_targets')) {
            return false;
        }

        [$normalizedKey, $originalKey] = $this->resolveKeys($key);

        $registry = Cache::remember('feature_toggles.registry', now()->addMinutes(5), function (): array {
            return FeatureToggle::query()
                ->with('targets')
                ->get()
                ->flatMap(fn (FeatureToggle $toggle): array => [
                    (string) $toggle->key => $toggle,
                    Str::upper((string) $toggle->key) => $toggle,
                ])
                ->all();
        });

        /** @var FeatureToggle|null $toggle */
        $toggle = $registry[$normalizedKey] ?? $registry[$originalKey] ?? null;

        if (! $toggle instanceof FeatureToggle) {
            return false;
        }

        if (! $toggle->enabled) {
            return false;
        }

        $user = $context['user'] ?? null;

        if ($user instanceof User) {
            return $this->matchesUserContext($toggle, $user);
        }

        if ($this->isGlobalToggle($toggle)) {
            return true;
        }

        return $this->matchesContext($toggle, $context);
    }

    protected function matchesUserContext(FeatureToggle $toggle, User $user): bool
    {
        $audience = ($this->resolveFeatureToggleAudienceAction)($this->buildDefinition($toggle));

        return $audience['is_global'] || $audience['users']->contains('id', $user->getKey());
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function matchesContext(FeatureToggle $toggle, array $context): bool
    {
        foreach ($toggle->targets as $target) {
            if ($this->targetMatches($target, $context)) {
                return $target->enabled;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function targetMatches(FeatureToggleTarget $target, array $context): bool
    {
        return match ($target->scope) {
            FeatureTargetScope::User => ($context['user'] ?? null) instanceof User
                && $context['user']->getKey() === $target->value,
            FeatureTargetScope::Email => ($context['email'] ?? null) === $target->value,
            FeatureTargetScope::Phone => ($context['phone'] ?? null) === $target->value,
            FeatureTargetScope::City => ($context['city'] ?? null) === $target->value,
        };
    }

    public function flushCache(): void
    {
        Cache::forget('feature_toggles.registry');
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDefinition(FeatureToggle $toggle): array
    {
        $conditions = $toggle->conditions ?? [];

        return [
            ...$conditions,
            'selected_user_ids' => $toggle->targets
                ->where('scope', FeatureTargetScope::User)
                ->pluck('value')
                ->values()
                ->all(),
            'csv_emails' => $conditions['csv_emails'] ?? [],
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveKeys(FeatureToggleKey|string $key): array
    {
        $originalKey = $key instanceof FeatureToggleKey ? $key->value : $key;

        return [Str::upper($originalKey), $originalKey];
    }

    private function isGlobalToggle(FeatureToggle $toggle): bool
    {
        $conditions = $toggle->conditions ?? [];

        return collect($conditions)
            ->except(['snapshot', 'csv_emails'])
            ->filter(fn (mixed $value): bool => filled($value))
            ->isEmpty()
            && $toggle->targets->isEmpty();
    }
}
