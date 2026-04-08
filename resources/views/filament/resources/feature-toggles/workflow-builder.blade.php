@php
    use App\Enums\UserRole;
    use App\Enums\UserStatus;

    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    $payload = $this->getFeatureTogglePreviewPayload();
    $state = $this->form->getRawState();
    $advancedFilters = collect($state['advanced_filters'] ?? [])
        ->filter(fn (mixed $filter): bool => is_array($filter))
        ->values();
    $roleSelections = collect($state['roles'] ?? [])->filter()->values()->all();
    $statusSelections = collect($state['statuses'] ?? [])->filter()->values()->all();
    $operatorHints = $this->getFeatureToggleWorkflowOperatorHints();
    $fieldLabels = [
        'role' => 'רול',
        'status' => 'סטטוס',
        'email' => 'אימייל',
        'name' => 'שם',
        'is_staff' => 'משתמש צוות',
    ];
    $operatorLabels = [
        'eq' => '=',
        'neq' => '!=',
        'in' => 'בתוך רשימה',
        'not_in' => 'לא ברשימה',
        'contains' => 'מכיל',
    ];
@endphp

<div class="space-y-4">
    <div class="rounded-[1.5rem] border border-white/10 bg-stone-950/40 p-4">
        <div class="flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="text-sm font-semibold text-white">Workflow</div>
                <p class="mt-1 text-xs leading-6 text-stone-400">
                    הזרימה מוצגת קודם כדי שיהיה ברור איך הקהל נבנה ומה באמת משפיע על התוצאה.
                </p>
            </div>

            <div class="rounded-full border border-emerald-400/20 bg-emerald-500/10 px-3 py-1 text-xs font-medium text-emerald-100">
                {{ data_get($payload, 'audience.matchedCount', 0) }} מתוך {{ data_get($payload, 'audience.eligibleCount', 0) }} יקבלו את הפיצ׳ר
            </div>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-[minmax(0,1.35fr)_minmax(24rem,0.95fr)]">
        <section class="relative">
            <div class="rounded-[1.6rem] border border-white/10 bg-stone-950/50 p-4">
                @include('filament.resources.feature-toggles.workflow-summary', ['payload' => $payload])
            </div>

            <div
                wire:loading.flex
                wire:target="data,addFeatureToggleSelectedUser,removeFeatureToggleSelectedUser,toggleFeatureToggleSelectedUser,addFeatureToggleWorkflowCard,removeFeatureToggleWorkflowCard"
                class="pointer-events-none absolute inset-0 items-center justify-center rounded-[1.6rem] border border-white/10 bg-stone-950/55 backdrop-blur-sm"
            >
                <div class="w-full max-w-2xl space-y-3 px-6">
                    <div class="h-4 animate-pulse rounded-full bg-white/10"></div>
                    <div class="grid gap-3 md:grid-cols-2">
                        <div class="h-28 animate-pulse rounded-[1.2rem] bg-white/10"></div>
                        <div class="h-28 animate-pulse rounded-[1.2rem] bg-white/10"></div>
                    </div>
                    <div class="h-24 animate-pulse rounded-[1.2rem] bg-white/10"></div>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div class="rounded-[1.5rem] border border-white/10 bg-stone-950/40 p-4">
                <div class="text-sm font-semibold text-white">מסננים מהירים</div>
                <p class="mt-1 text-xs leading-6 text-stone-400">
                    המסננים האלה מצמצמים את הקהל מתוך הבסיס והתוספות הידניות.
                </p>

                <div class="mt-4 space-y-4">
                    <div>
                        <div class="text-xs font-medium text-stone-300">רולים</div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach (UserRole::cases() as $role)
                                <label
                                    @class([
                                        'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-2 text-xs transition',
                                        'border-amber-400/30 bg-amber-500/10 text-amber-100' => in_array($role->value, $roleSelections, true),
                                        'border-white/10 bg-white/[0.03] text-stone-300 hover:border-white/20' => ! in_array($role->value, $roleSelections, true),
                                    ])
                                >
                                    <input class="hidden" type="checkbox" value="{{ $role->value }}" wire:model.live="data.roles">
                                    <span>{{ __('backoffice.roles.'.$role->value) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="text-xs font-medium text-stone-300">סטטוס משתמש</div>
                        <div class="mt-3 flex flex-wrap gap-2">
                            @foreach (UserStatus::cases() as $status)
                                <label
                                    @class([
                                        'inline-flex cursor-pointer items-center gap-2 rounded-full border px-3 py-2 text-xs transition',
                                        'border-sky-400/30 bg-sky-500/10 text-sky-100' => in_array($status->value, $statusSelections, true),
                                        'border-white/10 bg-white/[0.03] text-stone-300 hover:border-white/20' => ! in_array($status->value, $statusSelections, true),
                                    ])
                                >
                                    <input class="hidden" type="checkbox" value="{{ $status->value }}" wire:model.live="data.statuses">
                                    <span>{{ __('backoffice.statuses.'.$status->value) }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-[1.5rem] border border-white/10 bg-stone-950/40 p-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <div class="text-sm font-semibold text-white">כרטיסי תנאים</div>
                        <p class="mt-1 text-xs leading-6 text-stone-400">
                            כל כרטיס מגדיר תנאי נוסף ב־workflow המתקדם. רק הכרטיס הפעיל פתוח לעריכה.
                        </p>
                    </div>

                    <button
                        class="inline-flex items-center gap-2 rounded-full border border-amber-400/30 bg-amber-500/10 px-4 py-2 text-xs font-medium text-amber-100 transition hover:bg-amber-500/20"
                        type="button"
                        wire:click="addFeatureToggleWorkflowCard"
                    >
                        <span>+</span>
                        <span>הוסף תנאי</span>
                    </button>
                </div>

                <div class="mt-4 space-y-3">
                    @forelse ($advancedFilters as $index => $filter)
                        @php
                            $isActive = $this->activeFeatureToggleWorkflowCard === $index;
                            $summaryFieldLabel = $fieldLabels[$filter['field'] ?? ''] ?? 'שדה';
                            $summaryOperatorLabel = $operatorLabels[$filter['operator'] ?? 'eq'] ?? '=';
                            $summaryValue = filled($filter['value'] ?? null) ? (string) $filter['value'] : 'עדיין לא הוגדר ערך';
                        @endphp

                        <article
                            @class([
                                'rounded-[1.25rem] border px-4 py-4 transition',
                                'border-amber-400/30 bg-amber-500/10 shadow-[0_18px_44px_rgba(245,158,11,0.12)]' => $isActive,
                                'border-white/10 bg-white/[0.03]' => ! $isActive,
                            ])
                            wire:key="feature-toggle-workflow-card-editor-{{ $index }}"
                        >
                            <div class="flex flex-col gap-3 lg:flex-row lg:items-start lg:justify-between">
                                <button
                                    class="text-right"
                                    type="button"
                                    wire:click="selectFeatureToggleWorkflowCard({{ $index }})"
                                >
                                    <div class="flex items-center gap-2">
                                        <span class="rounded-full border border-white/10 bg-black/20 px-2.5 py-1 text-[0.68rem] font-semibold tracking-[0.18em] text-amber-200">
                                            {{ $filter['logic'] ?? 'AND' }}
                                        </span>
                                        <span class="text-sm font-semibold text-white">תנאי {{ $index + 1 }}</span>
                                    </div>

                                    <div class="mt-2 text-sm leading-6 text-stone-200">
                                        {{ $summaryFieldLabel }} {{ $summaryOperatorLabel }} {{ $summaryValue }}
                                    </div>
                                </button>

                                <button
                                    class="inline-flex items-center gap-1 rounded-full border border-rose-400/20 bg-rose-500/10 px-3 py-1.5 text-xs font-medium text-rose-100 transition hover:bg-rose-500/20"
                                    type="button"
                                    wire:click="removeFeatureToggleWorkflowCard({{ $index }})"
                                >
                                    מחק
                                </button>
                            </div>

                            @if ($isActive)
                                <div class="mt-4 grid gap-3 md:grid-cols-2">
                                    <label class="space-y-2 text-xs text-stone-300">
                                        <span class="font-medium text-stone-200">לוגיקה</span>
                                        <select class="w-full rounded-[1rem] border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white" wire:model.live="data.advanced_filters.{{ $index }}.logic">
                                            @foreach (['AND', 'OR', 'NOT', 'NOR', 'XOR'] as $logic)
                                                <option value="{{ $logic }}">{{ $logic }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="space-y-2 text-xs text-stone-300">
                                        <span class="font-medium text-stone-200">תחום</span>
                                        <select class="w-full rounded-[1rem] border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white" wire:model.live="data.advanced_filters.{{ $index }}.scope">
                                            <option value="users">משתמשים</option>
                                        </select>
                                    </label>

                                    <label class="space-y-2 text-xs text-stone-300">
                                        <span class="font-medium text-stone-200">שדה</span>
                                        <select class="w-full rounded-[1rem] border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white" wire:model.live="data.advanced_filters.{{ $index }}.field">
                                            @foreach ($fieldLabels as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="space-y-2 text-xs text-stone-300">
                                        <span class="font-medium text-stone-200">אופרטור</span>
                                        <select class="w-full rounded-[1rem] border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white" wire:model.live="data.advanced_filters.{{ $index }}.operator">
                                            @foreach ($operatorLabels as $value => $label)
                                                <option value="{{ $value }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </label>

                                    <label class="space-y-2 text-xs text-stone-300 md:col-span-2">
                                        <span class="font-medium text-stone-200">ערך</span>
                                        <input
                                            class="w-full rounded-[1rem] border border-white/10 bg-black/20 px-3 py-2.5 text-sm text-white placeholder:text-stone-500"
                                            placeholder="active / admin / business"
                                            type="text"
                                            wire:model.live.debounce.250ms="data.advanced_filters.{{ $index }}.value"
                                        >
                                    </label>
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="rounded-[1.15rem] border border-dashed border-white/10 bg-white/[0.03] px-4 py-6 text-sm leading-7 text-stone-300">
                            עדיין לא הוגדר workflow מתקדם. אפשר להתחיל עם תנאי אחד ולהרחיב משם.
                        </div>
                    @endforelse
                </div>
            </div>

            <div class="rounded-[1.5rem] border border-white/10 bg-stone-950/40 p-4">
                <div class="text-sm font-semibold text-white">מילון operators</div>
                <div class="mt-3 space-y-2">
                    @foreach ($operatorHints as $hint)
                        <div class="rounded-[1rem] border border-white/10 bg-white/[0.03] px-3 py-3">
                            <div class="text-xs font-semibold tracking-[0.18em] text-amber-200">{{ $hint['label'] }}</div>
                            <div class="mt-1 text-xs leading-6 text-stone-300">{{ $hint['description'] }}</div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</div>
