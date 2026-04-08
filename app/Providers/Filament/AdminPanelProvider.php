<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Pages\Login;
use App\Filament\Pages\Dashboard;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Assets\Js;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('backoffice')
            ->domain((string) config('platform.backoffice.domain'))
            ->path((string) config('platform.backoffice.path'))
            ->login(Login::class)
            ->passwordReset()
            ->brandName(config('platform.name'))
            ->homeUrl(fn (): string => Dashboard::getUrl(panel: 'backoffice'))
            ->colors([
                'danger' => Color::Rose,
                'gray' => Color::Stone,
                'info' => Color::Sky,
                'primary' => Color::Amber,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
            ])
            ->assets($this->featureTogglePreviewAssets())
            ->viteTheme('resources/css/app.css')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make()
                    ->label('משתמשים'),
                NavigationGroup::make()
                    ->label('מערכת'),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([])
            ->spa(false)
            ->databaseNotifications()
            ->sidebarCollapsibleOnDesktop()
            ->renderHook(
                PanelsRenderHook::FOOTER,
                fn (): View => view('components.app-signature-footer'),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * @return array<int, Js>
     */
    protected function featureTogglePreviewAssets(): array
    {
        $entrypoint = 'resources/js/filament/feature-toggle-preview.tsx';

        if (! $this->shouldRegisterFeatureTogglePreviewAsset($entrypoint)) {
            return [];
        }

        return [
            Js::make('feature-toggle-preview', Vite::asset($entrypoint))->module(),
        ];
    }

    protected function shouldRegisterFeatureTogglePreviewAsset(string $entrypoint): bool
    {
        if ($this->isRunningInConsole()) {
            return false;
        }

        if (is_file($this->viteHotFilePath())) {
            return true;
        }

        $manifestPath = $this->viteManifestPath();

        if (! is_file($manifestPath)) {
            return false;
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true);

        return is_array($manifest) && array_key_exists($entrypoint, $manifest);
    }

    protected function isRunningInConsole(): bool
    {
        return app()->runningInConsole();
    }

    protected function viteHotFilePath(): string
    {
        return public_path('hot');
    }

    protected function viteManifestPath(): string
    {
        return public_path('build/manifest.json');
    }
}
