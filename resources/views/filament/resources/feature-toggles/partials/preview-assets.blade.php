@php
    use Illuminate\Support\Facades\Vite;

    $entrypoint = 'resources/js/filament/feature-toggle-preview.tsx';
    $hotFilePath = public_path('hot');
    $manifestPath = public_path('build/manifest.json');
    $shouldLoadFeatureTogglePreviewAsset = is_file($hotFilePath);

    if (! $shouldLoadFeatureTogglePreviewAsset && is_file($manifestPath)) {
        $manifest = json_decode((string) file_get_contents($manifestPath), true);
        $shouldLoadFeatureTogglePreviewAsset = is_array($manifest) && array_key_exists($entrypoint, $manifest);
    }
@endphp

@if ($shouldLoadFeatureTogglePreviewAsset)
    @assets
        <script src="{{ Vite::asset($entrypoint) }}" type="module"></script>
    @endassets
@endif
