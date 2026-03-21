<?php

namespace App\Providers;

use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use PostHog\PostHog;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        if (is_string(config('services.posthog.key')) && config('services.posthog.key') !== '') {
            PostHog::init((string) config('services.posthog.key'), [
                'host' => config('services.posthog.host'),
            ]);
        }
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        Model::preventLazyLoading(! app()->isProduction());

        Relation::enforceMorphMap([
            'feature_toggle' => FeatureToggle::class,
            'feature_toggle_target' => FeatureToggleTarget::class,
            'user' => User::class,
        ]);
    }
}
