@php
    use App\Support\FeatureToggles\BuildFeatureTogglePreviewPayload;

    /** @var \App\Models\FeatureToggle $record */
    $payload = app(BuildFeatureTogglePreviewPayload::class)->fromRecord($record);
    $payloadJson = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
@endphp

@include('filament.resources.feature-toggles.partials.preview-assets')

<div class="relative" data-feature-toggle-preview-shell>
    <div data-feature-toggle-preview-root data-feature-toggle-preview-variant="modal">
        <div data-feature-toggle-preview-app class="rounded-[1.5rem] border border-white/10 bg-stone-950/60 p-4 text-sm text-stone-300">
            מכין תצוגת workflow...
        </div>
        <script type="application/json" data-feature-toggle-preview-payload>{!! $payloadJson !!}</script>
    </div>
</div>
