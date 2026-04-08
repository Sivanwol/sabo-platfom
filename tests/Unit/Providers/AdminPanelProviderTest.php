<?php

namespace Tests\Unit\Providers;

use App\Providers\Filament\AdminPanelProvider;
use Filament\Support\Assets\Js;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class AdminPanelProviderTest extends TestCase
{
    public function test_feature_toggle_preview_asset_is_skipped_when_manifest_entry_is_missing(): void
    {
        Vite::shouldReceive('asset')->never();

        $provider = new class($this->app) extends AdminPanelProvider
        {
            public function __construct($app)
            {
                parent::__construct($app);
            }

            /**
             * @return array<int, Js>
             */
            public function resolveFeatureTogglePreviewAssets(): array
            {
                return $this->featureTogglePreviewAssets();
            }

            protected function isRunningInConsole(): bool
            {
                return false;
            }

            protected function viteHotFilePath(): string
            {
                return storage_path('framework/testing/feature-toggle-preview.hot');
            }

            protected function viteManifestPath(): string
            {
                return storage_path('framework/testing/missing-feature-toggle-preview-manifest.json');
            }
        };

        $this->assertSame([], $provider->resolveFeatureTogglePreviewAssets());
    }

    public function test_feature_toggle_preview_asset_is_registered_when_manifest_entry_exists(): void
    {
        $manifestPath = storage_path('framework/testing/feature-toggle-preview-manifest.json');
        @mkdir(dirname($manifestPath), 0777, true);

        file_put_contents($manifestPath, json_encode([
            'resources/js/filament/feature-toggle-preview.tsx' => [
                'file' => 'assets/feature-toggle-preview.js',
                'src' => 'resources/js/filament/feature-toggle-preview.tsx',
            ],
        ], JSON_THROW_ON_ERROR));

        Vite::shouldReceive('asset')
            ->once()
            ->with('resources/js/filament/feature-toggle-preview.tsx')
            ->andReturn('/build/assets/feature-toggle-preview.js');

        $provider = new class($this->app, $manifestPath) extends AdminPanelProvider
        {
            public function __construct($app, private readonly string $manifestPath)
            {
                parent::__construct($app);
            }

            /**
             * @return array<int, Js>
             */
            public function resolveFeatureTogglePreviewAssets(): array
            {
                return $this->featureTogglePreviewAssets();
            }

            protected function isRunningInConsole(): bool
            {
                return false;
            }

            protected function viteHotFilePath(): string
            {
                return storage_path('framework/testing/feature-toggle-preview.hot');
            }

            protected function viteManifestPath(): string
            {
                return $this->manifestPath;
            }
        };

        $assets = $provider->resolveFeatureTogglePreviewAssets();

        $this->assertCount(1, $assets);
        $this->assertContainsOnlyInstancesOf(Js::class, $assets);

        @unlink($manifestPath);
    }
}
