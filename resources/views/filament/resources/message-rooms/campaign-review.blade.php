@php
    /** @var \App\Filament\Resources\MessageRooms\Pages\CreateMessageRoom $this */
    $preview = $this->getAudiencePreview();
    $state = $this->form->getRawState();
    $eligible = max((int) ($preview['eligible_count'] ?? 0), 0);
    $matched = max((int) ($preview['matched_count'] ?? 0), 0);
    $matchedPercentage = (float) ($preview['matched_percentage'] ?? 0);
    $matchedBreakdown = $preview['breakdown'] ?? [];
    $eligibleBreakdown = $preview['eligible_breakdown'] ?? [];
    $business = (int) ($matchedBreakdown['business'] ?? 0);
    $delivery = (int) ($matchedBreakdown['delivery'] ?? 0);
    $staff = (int) ($matchedBreakdown['staff'] ?? 0);
    $chartStyle = sprintf(
        'background: conic-gradient(#d97706 0deg %1$sdeg, #0f766e %1$sdeg %2$sdeg, #57534e %2$sdeg 360deg);',
        $matched === 0 ? 0 : round(($business / max($matched, 1)) * 360, 2),
        $matched === 0 ? 0 : round((($business + $delivery) / max($matched, 1)) * 360, 2),
    );
@endphp

<div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
    <div class="space-y-4 rounded-2xl border border-stone-200 bg-white p-5">
        <div>
            <div class="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">תצוגה מקדימה</div>
            <div class="mt-2 text-2xl font-semibold text-stone-950">{{ $state['subject'] ?? 'ללא כותרת' }}</div>
            <div class="mt-3 whitespace-pre-wrap text-sm leading-7 text-stone-700">{{ $state['body'] ?? 'עדיין לא נכתב תוכן להודעה.' }}</div>
        </div>

        @if (($state['message_kind'] ?? null) === 'poll')
            <div class="rounded-2xl border border-amber-200 bg-amber-50/70 p-4 text-sm text-stone-800">
                <div class="font-semibold">{{ data_get($state, 'poll.question', 'סקר ללא שאלה') }}</div>
                <ul class="mt-3 space-y-2">
                    @foreach (data_get($state, 'poll.options', []) as $option)
                        @if (filled($option['label'] ?? null))
                            <li class="rounded-xl border border-amber-200 bg-white px-3 py-2">{{ $option['label'] }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif
    </div>

    <div class="space-y-4 rounded-2xl border border-stone-200 bg-stone-50/80 p-5">
        <div class="text-xs font-semibold uppercase tracking-[0.28em] text-amber-700">קהל יעד</div>
        <div class="grid gap-3">
            <div class="rounded-2xl bg-white px-4 py-3">
                <div class="text-xs text-stone-500">סך זכאים</div>
                <div class="mt-1 text-2xl font-semibold text-stone-950">{{ number_format($eligible) }}</div>
            </div>
            <div class="rounded-2xl bg-white px-4 py-3">
                <div class="text-xs text-stone-500">משתמשים תואמים</div>
                <div class="mt-1 text-2xl font-semibold text-stone-950">{{ number_format($matched) }}</div>
                <div class="mt-2 text-sm text-stone-600">{{ number_format($matchedPercentage, 2) }}%</div>
            </div>
        </div>

        <div class="mx-auto h-40 w-40 rounded-full border-8 border-white shadow-sm" style="{{ $chartStyle }}"></div>

        <div class="space-y-2 text-sm text-stone-700">
            <div class="flex items-center justify-between"><span>עסקי</span><span>{{ $business }} / {{ $eligibleBreakdown['business'] ?? 0 }}</span></div>
            <div class="flex items-center justify-between"><span>שליח</span><span>{{ $delivery }} / {{ $eligibleBreakdown['delivery'] ?? 0 }}</span></div>
            <div class="flex items-center justify-between"><span>צוות</span><span>{{ $staff }} / {{ $eligibleBreakdown['staff'] ?? 0 }}</span></div>
        </div>
    </div>
</div>
