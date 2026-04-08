@php
    use Illuminate\Support\Facades\Vite;

    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    $payload = $this->getFeatureTogglePreviewPayload();
    $previewAssetSignature = null;

    try {
        $previewAssetSignature = basename((string) Vite::asset('resources/js/filament/feature-toggle-preview.tsx'));
    } catch (\Throwable) {
        $previewAssetSignature = null;
    }
@endphp

<div
    class="relative"
    data-feature-toggle-preview-shell
    x-data="{
        state: 'booting',
        hasMountedOnce: false,
        error: null,
        buildSignature: @js($previewAssetSignature),
        payload: @js($payload),
        bootTimeoutId: null,
        applyResult(result) {
            this.buildSignature = result?.buildSignature ?? this.buildSignature

            if (result?.ok) {
                this.state = 'mounted'
                this.hasMountedOnce = true
                this.error = null

                return true
            }

            this.state = 'failed'
            this.error = result?.error ?? 'לא הצלחנו לטעון את תצוגת ה־workflow.'

            return false
        },
        mountPreview() {
            const renderer = window.SaboFeatureToggleRenderer

            if (! renderer?.mountPreview) {
                return false
            }

            return this.applyResult(renderer.mountPreview($refs.previewApp, this.payload, 'wizard'))
        },
        updatePreview(payload) {
            this.payload = payload

            const renderer = window.SaboFeatureToggleRenderer

            if (! renderer?.updatePreview) {
                return this.mountPreview()
            }

            return this.applyResult(renderer.updatePreview($refs.previewApp, this.payload, 'wizard'))
        },
        markFailed(message) {
            this.state = 'failed'
            this.error = message
            this.buildSignature = window.SaboFeatureToggleRenderer?.buildSignature ?? this.buildSignature
        },
        boot() {
            if (this.mountPreview()) {
                return
            }

            this.bootTimeoutId = window.setTimeout(() => {
                if (this.state === 'booting') {
                    this.markFailed('תצוגת הסקירה לא נטענה בזמן. התצוגה האחרונה עדיין זמינה ברגע שה־renderer יעלה.')
                }
            }, 4000)
        },
        retry() {
            this.state = 'booting'
            this.error = null
            this.mountPreview()
        },
    }"
    x-init="boot()"
    x-on:feature-toggle-renderer-ready.window.stop="mountPreview()"
    x-on:feature-toggle-preview-payload.window.stop="
        if ($event.detail?.livewireId !== $wire.__instance.id) {
            return
        }

        updatePreview($event.detail.payload)
    "
>
    <div
        wire:loading.delay.short.flex
        wire:target="data,addFeatureToggleSelectedUser,removeFeatureToggleSelectedUser,toggleFeatureToggleSelectedUser,addFeatureToggleWorkflowCard,addFeatureToggleConditionGroup,removeFeatureToggleWorkflowCard"
        class="pointer-events-none absolute inset-x-0 top-0 z-10 justify-start px-3 pt-3"
    >
        <div class="rounded-full border border-amber-400/20 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-200">
            מרענן סקירה...
        </div>
    </div>

    <div
        x-show="state === 'booting' && ! hasMountedOnce"
        class="space-y-4 rounded-[1.5rem] border border-white/10 bg-stone-950/40 p-4 text-sm text-stone-300"
    >
        <div class="h-5 animate-pulse rounded-full bg-white/10"></div>
        <div class="grid gap-4 lg:grid-cols-[minmax(0,1.35fr)_18rem]">
            <div class="space-y-4">
                <div class="h-36 animate-pulse rounded-[1.35rem] bg-white/10"></div>
                <div class="h-[30rem] animate-pulse rounded-[1.35rem] bg-white/10"></div>
            </div>
            <div class="space-y-3">
                <div class="h-20 animate-pulse rounded-[1.2rem] bg-white/10"></div>
                <div class="h-20 animate-pulse rounded-[1.2rem] bg-white/10"></div>
            </div>
        </div>
    </div>

    <div
        x-cloak
        x-show="state === 'failed'"
        class="space-y-4 rounded-[1.5rem] border border-rose-400/25 bg-rose-500/10 p-4 text-sm text-rose-100"
    >
        <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
            <div>
                <div class="font-semibold">תצוגת הסקירה לא נטענה</div>
                <div class="mt-2 leading-7" x-text="error"></div>
            </div>

            <button
                type="button"
                x-on:click="retry()"
                class="rounded-full border border-rose-300/30 px-4 py-2 text-xs font-semibold text-rose-100 transition hover:bg-rose-500/10"
            >
                נסה שוב
            </button>
        </div>

        <div class="rounded-[1.1rem] border border-white/10 bg-black/20 px-4 py-3 text-xs leading-6 text-stone-300">
            <div>גרסת asset: <span class="font-mono" x-text="buildSignature ?? 'לא זוהתה'"></span></div>
            <div class="mt-1">במצב תקלה נשמור כאן את השגיאה במקום להשאיר loader אינסופי.</div>
        </div>
    </div>

    <div wire:ignore data-feature-toggle-preview-root data-feature-toggle-preview-variant="wizard">
        <div
            x-cloak
            x-show="state === 'mounted' || hasMountedOnce"
            x-ref="previewApp"
            data-feature-toggle-preview-app
            class="min-h-[32rem] rounded-[1.5rem] border border-white/10 bg-stone-950/60"
        ></div>
    </div>
</div>
