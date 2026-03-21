<?php

namespace App\Http\Middleware;

use App\Enums\FeatureToggleKey;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function __construct(
        protected FeatureToggleService $featureToggleService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $locale = app()->getLocale();
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'locale' => $locale,
                'fallbackLocale' => config('app.fallback_locale'),
                'name' => config('platform.name'),
                'rtl' => $locale === 'he',
                'urls' => [
                    'platform' => config('platform.url'),
                    'backoffice' => $this->resolveBackofficeUrl(),
                ],
                'signature' => [
                    'name' => config('platform.signature.name'),
                    'url' => config('platform.signature.url'),
                ],
            ],
            'auth' => [
                'user' => $user === null ? null : [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
                    'phoneNumber' => $user->phone_number,
                    'role' => $user->role?->value,
                    'status' => $user->status?->value,
                ],
            ],
            'featureToggles' => [
                'platformPhoneOtpLogin' => $this->featureToggleService->enabled(
                    FeatureToggleKey::PlatformPhoneOtpLogin,
                    [
                        'user' => $user,
                        'email' => $user?->email,
                        'phone' => $user?->phone_number,
                        'city' => $user?->profile?->city,
                    ],
                ),
            ],
            'translations' => [
                'app' => require lang_path($locale.'/app.php'),
                'api' => require lang_path($locale.'/api.php'),
                'backoffice' => require lang_path($locale.'/backoffice.php'),
            ],
        ];
    }

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    protected function resolveBackofficeUrl(): string
    {
        $platformUrl = (string) config('platform.url');
        $scheme = parse_url($platformUrl, PHP_URL_SCHEME) ?: 'http';
        $port = parse_url($platformUrl, PHP_URL_PORT);
        $host = (string) config('platform.backoffice.domain');
        $path = trim((string) config('platform.backoffice.path'), '/');

        return sprintf(
            '%s://%s%s%s',
            $scheme,
            $host,
            $port === null ? '' : ':'.$port,
            $path === '' ? '' : '/'.$path,
        );
    }
}
