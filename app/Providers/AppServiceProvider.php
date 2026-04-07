<?php

namespace App\Providers;

use App\Models\BusinessType;
use App\Models\DeliveryPackageType;
use App\Models\FeatureToggle;
use App\Models\FeatureToggleTarget;
use App\Models\Region;
use App\Models\User;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use PostHog\PostHog;
use Spatie\Activitylog\ActivityLogger;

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
            'vehicle_type' => VehicleType::class,
            'business_type' => BusinessType::class,
            'region' => Region::class,
            'delivery_package_type' => DeliveryPackageType::class,
        ]);

        if (! ActivityLogger::hasMacro('useLogName')) {
            ActivityLogger::macro('useLogName', function (?string $logName): ActivityLogger {
                /** @var ActivityLogger $this */
                return $this->useLog($logName);
            });
        }

        if (! ActivityLogger::hasMacro('causer')) {
            ActivityLogger::macro('causer', function (Model|int|string|null $modelOrId): ActivityLogger {
                /** @var ActivityLogger $this */
                return $this->causedBy($modelOrId);
            });
        }

        Passport::tokensCan([
            'messaging:read' => 'Read public messaging resources.',
            'messaging:write' => 'Send public messaging content.',
            'profile:read' => 'Read the public user profile.',
        ]);
    }
}
