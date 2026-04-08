@php
    use App\Enums\FeatureAudiencePreset;

    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    $selectedPresets = collect($get('audience_presets') ?? [])
        ->map(fn (mixed $value): string => (string) $value)
        ->filter()
        ->values()
        ->all();
    $presetOptions = collect(FeatureAudiencePreset::cases())
        ->map(fn (FeatureAudiencePreset $preset): array => [
            'value' => $preset->value,
            'label' => $preset->label(),
        ])
        ->values()
        ->all();
@endphp

<div class="space-y-4 rounded-[1.5rem] border border-white/10 bg-white/[0.03] p-4">
    <div>
        <div class="text-sm font-semibold text-white">קבוצות בסיס</div>
        <p class="mt-1 text-xs leading-6 text-stone-400">
            מכאן מתחיל קהל הבסיס. אחר כך אפשר לצרף משתמשים ידניים ולהפעיל Workflow מצמצם.
        </p>
    </div>

    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($presetOptions as $option)
            @php
                $isSelected = in_array($option['value'], $selectedPresets, true);
            @endphp

            <button
                type="button"
                wire:click="toggleFeatureToggleAudiencePreset('{{ $option['value'] }}')"
                wire:key="feature-toggle-base-audience-{{ $option['value'] }}"
                aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                @class([
                    'flex w-full items-start gap-3 rounded-[1.1rem] border px-4 py-4 text-right transition',
                    'border-amber-400/30 bg-amber-500/10 text-amber-100' => $isSelected,
                    'border-white/10 bg-black/20 text-stone-200 hover:border-white/20 hover:bg-white/[0.03]' => ! $isSelected,
                ])
            >
                <span
                    @class([
                        'mt-1 inline-flex h-5 w-5 items-center justify-center rounded-md border text-xs font-bold transition',
                        'border-amber-300/40 bg-amber-400/20 text-amber-100' => $isSelected,
                        'border-white/15 bg-black/20 text-transparent' => ! $isSelected,
                    ])
                    aria-hidden="true"
                >
                    {{ $isSelected ? '✓' : '' }}
                </span>

                <span class="block">
                    <span class="block text-sm font-semibold">{{ $option['label'] }}</span>
                    <span class="mt-1 block text-xs leading-6 text-stone-400">
                        {{ $isSelected ? 'הקבוצה הזו כבר כלולה בקהל הבסיס.' : 'לחיצה תצרף את הקבוצה הזו לקהל הבסיס.' }}
                    </span>
                </span>
            </button>
        @endforeach
    </div>

    <div class="rounded-[1rem] border border-white/10 bg-black/20 px-4 py-3 text-xs leading-6 text-stone-300">
        <span class="font-semibold text-white">כרגע פעיל:</span>
        {{ $selectedPresets === [] ? 'לא נבחרו קבוצות מפורשות, ולכן ברירת המחדל היא כלל המשתמשים.' : collect($presetOptions)->whereIn('value', $selectedPresets)->pluck('label')->implode(', ') }}
    </div>
</div>
