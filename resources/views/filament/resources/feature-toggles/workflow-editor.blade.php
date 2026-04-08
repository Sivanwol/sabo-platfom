@php
    use Illuminate\Support\Facades\Vite;

    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    $payload = $this->getFeatureToggleWorkflowEditorPayload();
    $graph = $payload['graph'] ?? [];
    $graphNodes = collect($graph['nodes'] ?? [])->take(5)->all();
    $workflowAssetSignature = null;

    try {
        $workflowAssetSignature = basename((string) Vite::asset('resources/js/filament/feature-toggle-preview.tsx'));
    } catch (\Throwable) {
        $workflowAssetSignature = null;
    }
@endphp

<div
    class="space-y-4"
    x-data="{
        state: 'booting',
        hasMountedOnce: false,
        error: null,
        buildSignature: @js($workflowAssetSignature),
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
            this.error = result?.error ?? 'לא הצלחנו לטעון את עורך ה־workflow.'

            return false
        },
        mountEditor() {
            const renderer = window.SaboFeatureToggleRenderer

            if (! renderer?.mountWorkflowEditor) {
                return false
            }

            return this.applyResult(renderer.mountWorkflowEditor($refs.editorApp, this.payload, $wire.__instance.id))
        },
        updateEditor(payload) {
            this.payload = payload

            const renderer = window.SaboFeatureToggleRenderer

            if (! renderer?.updateWorkflowEditor) {
                return this.mountEditor()
            }

            return this.applyResult(renderer.updateWorkflowEditor($refs.editorApp, this.payload, $wire.__instance.id))
        },
        markFailed(message) {
            this.state = 'failed'
            this.error = message
            this.buildSignature = window.SaboFeatureToggleRenderer?.buildSignature ?? this.buildSignature
        },
        boot() {
            if (this.mountEditor()) {
                return
            }

            this.bootTimeoutId = window.setTimeout(() => {
                if (this.state === 'booting') {
                    this.markFailed('עורך ה־workflow לא נטען בזמן. אפשר לנסות שוב או לבדוק שה־assets עודכנו.')
                }
            }, 4000)
        },
        retry() {
            this.state = 'booting'
            this.error = null
            this.mountEditor()
        },
    }"
    x-init="boot()"
    x-on:feature-toggle-renderer-ready.window.stop="mountEditor()"
    x-on:feature-toggle-editor-payload.window.stop="
        if ($event.detail?.livewireId !== $wire.__instance.id) {
            return
        }

        updateEditor($event.detail.payload)
    "
    x-on:feature-toggle-editor-set.window.stop="
        if ($event.detail?.livewireId !== $wire.__instance.id) {
            return
        }

        $wire.set($event.detail.path, $event.detail.value)
    "
    x-on:feature-toggle-editor-call.window.stop="
        if ($event.detail?.livewireId !== $wire.__instance.id) {
            return
        }

        $wire.call($event.detail.method, ...($event.detail.params ?? []))
    "
>
    <div class="relative">
        <div
            wire:loading.delay.short
            wire:target="data,addFeatureToggleSelectedUser,removeFeatureToggleSelectedUser,toggleFeatureToggleSelectedUser,addFeatureToggleWorkflowCard,addFeatureToggleConditionGroup,removeFeatureToggleWorkflowCard"
            class="pointer-events-none absolute inset-x-0 top-0 z-10 flex justify-start px-3 pt-3"
        >
            <div class="rounded-full border border-amber-400/20 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-200">
                מעדכן workflow...
            </div>
        </div>

        <div
            x-show="state === 'booting' && ! hasMountedOnce"
            class="rounded-[1.6rem] border border-white/10 bg-white/[0.03] p-4"
        >
            <div class="flex flex-col gap-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-white">Workflow</div>
                        <p class="mt-1 text-xs leading-6 text-stone-400">
                            טוען את עורך ה־workflow בצורה מבודדת כדי לשמור על הקנבס יציב.
                        </p>
                    </div>

                    <div class="rounded-full border border-amber-400/20 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-200">
                        {{ $graph['conditionCount'] ?? 0 }} / {{ $graph['maxConditionCount'] ?? 5 }} תנאים
                    </div>
                </div>

                <div class="h-[28rem] animate-pulse rounded-[1.4rem] border border-white/10 bg-black/20"></div>
            </div>
        </div>

        <div
            x-cloak
            x-show="state === 'failed'"
            class="space-y-4 rounded-[1.6rem] border border-rose-400/25 bg-rose-500/10 p-4 text-rose-100"
        >
            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                <div>
                    <div class="text-sm font-semibold">עורך ה־workflow לא עלה</div>
                    <p class="mt-2 text-sm leading-7" x-text="error"></p>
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
                <div class="mt-1">אם זה נשאר על כשל, עדיין תראה כאן את הסיכום האחרון במקום pseudo-editor ריק.</div>
            </div>

            <div class="overflow-x-auto pb-2">
                <div class="flex min-w-max items-stretch gap-3">
                    @forelse ($graphNodes as $index => $node)
                        <div class="flex items-center gap-3" wire:key="feature-toggle-workflow-fallback-node-{{ $node['id'] ?? $index }}">
                            <article class="w-[15rem] rounded-[1.2rem] border border-white/10 bg-black/20 px-4 py-4">
                                <div class="text-[0.68rem] uppercase tracking-[0.24em] text-stone-500">
                                    {{ str_replace('_', ' ', (string) ($node['type'] ?? 'node')) }}
                                </div>
                                <div class="mt-2 text-base font-semibold text-white">{{ $node['title'] ?? 'שלב' }}</div>
                                <div class="mt-2 text-sm text-stone-300">{{ $node['subtitle'] ?? '' }}</div>
                                @if (! empty($node['summary'][0] ?? null))
                                    <div class="mt-4 rounded-[0.95rem] border border-white/10 bg-white/[0.03] px-3 py-2 text-xs leading-6 text-stone-300">
                                        {{ $node['summary'][0] }}
                                    </div>
                                @endif
                            </article>

                            @if (! $loop->last)
                                <div class="flex h-full items-center justify-center text-stone-500">‹</div>
                            @endif
                        </div>
                    @empty
                        <div class="rounded-[1.2rem] border border-dashed border-white/10 bg-black/20 px-4 py-6 text-sm text-stone-400">
                            עדיין אין workflow להצגה.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <div
            wire:ignore
            data-feature-toggle-editor-root
            data-feature-toggle-editor-livewire-id="{{ $this->getId() }}"
            data-feature-toggle-editor-build-signature="{{ $workflowAssetSignature }}"
        >
            <div
                x-cloak
                x-show="state === 'mounted' || hasMountedOnce"
                x-ref="editorApp"
                data-feature-toggle-editor-app
                class="min-h-[32rem] rounded-[1.6rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel)] shadow-[var(--sabo-shadow-soft)]"
            ></div>
        </div>
    </div>
</div>
