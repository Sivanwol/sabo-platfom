<?php

namespace App\Services\Feature;

use App\Enums\FeatureTargetScope;
use App\Enums\FeatureToggleKey;
use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class FeatureToggleService
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function enabled(FeatureToggleKey $key, array $context = []): bool
    {
        if (! Schema::hasTable('feature_toggles') || ! Schema::hasTable('feature_toggle_targets')) {
            return false;
        }

        $registry = Cache::remember('feature_toggles.registry', now()->addMinutes(5), function (): array {
            return FeatureToggle::query()
                ->with('targets')
                ->get()
                ->keyBy('key')
                ->all();
        });

        /** @var FeatureToggle|null $toggle */
        $toggle = $registry[$key->value] ?? null;

        if (! $toggle instanceof FeatureToggle) {
            return false;
        }

        if (! $toggle->enabled) {
            return false;
        }

        return $this->matchesContext($toggle, $context);
    }

    /**
     * @param  array<string, mixed>  $context
     */
    protected function matchesContext(FeatureToggle $toggle, array $context): bool
    {
        if ($toggle->targets->isEmpty()) {
            return true;
        }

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
}
