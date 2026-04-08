@php
    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    $payload = $payload ?? $this->getFeatureTogglePreviewPayload();
    $workflow = $payload['workflow'] ?? [];
    $nodes = collect($workflow['nodes'] ?? []);
    $edges = collect($workflow['edges'] ?? [])->keyBy('to');
    $cards = collect($workflow['cards'] ?? []);
    $status = $workflow['status'] ?? ($payload['status'] ?? 'idle');
    $error = $payload['error'] ?? null;
@endphp

<div class="space-y-4">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
        <div>
            <div class="text-sm font-semibold text-white">תרשים זרימה</div>
            <p class="mt-1 text-xs leading-6 text-stone-400">
                {{ $workflow['summary'] ?? 'כך הקהל נבנה כרגע, משלב הבסיס ועד לתוצאה בפועל.' }}
            </p>
        </div>

        <div class="rounded-full border border-amber-400/20 bg-amber-500/10 px-3 py-1 text-xs font-medium text-amber-200">
            {{ $workflow['headline'] ?? 'הקהל נבנה בשלבים' }}
        </div>
    </div>

    @if ($error)
        <div class="rounded-[1.15rem] border border-rose-400/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
            {{ $error }}
        </div>
    @endif

    <div class="overflow-x-auto pb-2">
        <div class="flex min-w-max items-stretch gap-3">
            @foreach ($nodes as $node)
                <div class="flex items-center gap-3" wire:key="feature-toggle-workflow-node-{{ $node['id'] ?? $loop->index }}">
                    <article
                        @class([
                            'w-[16rem] rounded-[1.45rem] border px-4 py-4 shadow-[0_24px_80px_rgba(0,0,0,0.18)]',
                            'border-amber-400/25 bg-amber-500/10' => ($node['tone'] ?? null) === 'base',
                            'border-sky-400/20 bg-sky-500/10' => ($node['tone'] ?? null) === 'manual',
                            'border-violet-400/20 bg-violet-500/10' => ($node['tone'] ?? null) === 'filters',
                            'border-emerald-400/20 bg-emerald-500/10' => ($node['tone'] ?? null) === 'result',
                        ])
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-[0.68rem] uppercase tracking-[0.26em] text-stone-400">שלב {{ $loop->iteration }}</div>
                                <h3 class="mt-2 text-base font-semibold text-white">{{ $node['title'] ?? 'שלב' }}</h3>
                            </div>

                            @if (filled($node['stat'] ?? null))
                                <div class="rounded-full border border-white/10 bg-black/20 px-3 py-1 text-xs font-medium text-white">
                                    {{ $node['stat'] }}
                                </div>
                            @endif
                        </div>

                        <p class="mt-3 text-sm leading-6 text-stone-200">
                            {{ $node['description'] ?? '' }}
                        </p>

                        @if (! empty($node['items'] ?? []))
                            <div class="mt-4 space-y-2">
                                @foreach ($node['items'] as $item)
                                    <div class="rounded-xl border border-white/10 bg-black/20 px-3 py-2 text-xs leading-5 text-stone-200">
                                        {{ $item }}
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </article>

                    @if (! $loop->last)
                        <div class="flex flex-col items-center justify-center gap-2 px-1">
                            <div class="text-[0.65rem] font-medium uppercase tracking-[0.22em] text-amber-200">
                                {{ $edges->get($nodes[$loop->iteration]['id'] ?? '', ['label' => ''])['label'] ?? 'זרימה' }}
                            </div>
                            <div class="flex h-10 w-10 items-center justify-center rounded-full border border-white/10 bg-black/20 text-lg text-white">
                                ‹
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    <div class="rounded-[1.35rem] border border-white/10 bg-black/20 p-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <div class="text-sm font-semibold text-white">כרטיסי תנאים</div>
                <p class="mt-1 text-xs leading-6 text-stone-400">
                    כל כרטיס מסביר איך ה־workflow המתקדם משנה את הקהל בפועל.
                </p>
            </div>

            <div class="rounded-full border border-white/10 bg-white/[0.04] px-3 py-1 text-xs font-medium text-stone-200">
                {{ $cards->count() }} תנאים
            </div>
        </div>

        @if ($cards->isEmpty())
            <div class="mt-4 rounded-[1.15rem] border border-dashed border-white/10 bg-white/[0.03] px-4 py-5 text-sm leading-7 text-stone-300">
                עדיין לא הוגדרו תנאים מתקדמים. אפשר להתחיל מכרטיס חדש ולבנות את הזרימה של הסגמנטציה צעד אחר צעד.
            </div>
        @else
            <div class="mt-4 grid gap-3 xl:grid-cols-2">
                @foreach ($cards as $card)
                    <article
                        class="rounded-[1.2rem] border border-white/10 bg-white/[0.03] px-4 py-4"
                        wire:key="feature-toggle-workflow-card-summary-{{ $card['id'] ?? $loop->index }}"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <div class="text-sm font-semibold text-white">{{ $card['title'] ?? 'תנאי' }}</div>
                            <div class="rounded-full border border-amber-400/20 bg-amber-500/10 px-3 py-1 text-[0.68rem] font-semibold tracking-[0.18em] text-amber-200">
                                {{ $card['logic'] ?? 'AND' }}
                            </div>
                        </div>
                        <div class="mt-3 text-sm leading-6 text-stone-100">{{ $card['label'] ?? '' }}</div>
                        <div class="mt-2 text-xs leading-6 text-stone-400">{{ $card['description'] ?? '' }}</div>
                    </article>
                @endforeach
            </div>
        @endif

        @if ($status === 'loading')
            <div class="mt-4 rounded-[1.05rem] border border-white/10 bg-white/[0.04] px-4 py-3 text-xs text-stone-300">
                מתבצע חישוב מחדש של הזרימה והקהל...
            </div>
        @endif
    </div>
</div>
