<?php

namespace App\Http\Middleware;

use App\Enums\FeatureToggleKey;
use App\Models\User;
use App\Services\Feature\FeatureToggleService;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Lab404\Impersonate\Services\ImpersonateManager;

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
        $impersonateManager = app(ImpersonateManager::class);
        /** @var User|null $impersonator */
        $impersonator = $impersonateManager->getImpersonator();

        return [
            ...parent::share($request),
            'app' => [
                'locale' => $locale,
                'fallbackLocale' => config('app.fallback_locale'),
                'name' => config('platform.name'),
                'rtl' => $locale === 'he',
                'urls' => [
                    'platform' => $this->resolvePlatformUrl($request),
                    'backoffice' => $this->resolveBackofficeUrl(),
                    'login' => route('platform.auth.login'),
                    'register' => route('platform.auth.register'),
                    'forgotPassword' => route('platform.auth.password.request'),
                    'messages' => route('platform.messaging.inbox.index'),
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
                    'emailVerified' => $user->hasVerifiedEmail(),
                ],
                'notifications' => $user === null ? ['unreadCount' => 0] : [
                    'unreadCount' => $user->unreadNotifications()->count(),
                ],
            ],
            'impersonation' => [
                'active' => $impersonateManager->isImpersonating(),
                'leaveUrl' => route('platform.impersonation.leave'),
                'impersonator' => $impersonator === null ? null : [
                    'id' => $impersonator->getKey(),
                    'name' => $impersonator->name,
                    'email' => $impersonator->email,
                ],
                'target' => $user === null ? null : [
                    'id' => $user->getKey(),
                    'name' => $user->name,
                    'email' => $user->email,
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
        $platformUrl = $this->resolvePlatformUrl(request());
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

    protected function resolvePlatformUrl(Request $request): string
    {
        $scheme = $request->getScheme();
        $port = $request->getPort();
        $host = $request->getHost() === (string) config('platform.backoffice.domain')
            ? (string) config('platform.domain')
            : $request->getHost();

        return sprintf(
            '%s://%s%s',
            $scheme,
            $host,
            in_array($port, [80, 443], true) ? '' : ':'.$port,
        );
    }
}
