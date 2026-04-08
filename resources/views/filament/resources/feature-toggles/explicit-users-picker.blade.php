@php
    use App\Models\User;
    use Illuminate\Pagination\LengthAwarePaginator;

    /** @var \App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle|\App\Filament\Resources\FeatureToggleResource\Pages\EditFeatureToggle $this */
    /** @var LengthAwarePaginator<int, User> $users */
    $users = $this->getFeatureToggleUsersPaginator();
    $existingCsvEmails = collect($get('existing_csv_emails') ?? [])->filter()->values();
    $selectedIds = collect($get('selected_user_ids') ?? [])->map(fn (mixed $id): string => (string) $id)->all();
    $roleOptions = $this->getFeatureToggleUserRoleFilterOptions();
    $statusOptions = $this->getFeatureToggleUserStatusFilterOptions();
    $showOnlySelected = $this->selectedFeatureToggleUsersOnly;
@endphp

<div class="space-y-4 rounded-[1.5rem] border border-white/10 bg-white/[0.03] p-4">
    <div class="flex flex-col gap-3 xl:flex-row xl:items-start xl:justify-between">
        <div>
            <div class="text-sm font-semibold text-white">משתמשים מפורשים</div>
            <p class="mt-1 text-xs leading-6 text-stone-400">
                עובדים מטבלה אחת בלבד. הכפתור מתחלף בין הוספה להסרה, ואפשר לעבור למצב שמציג רק את הבחירות הנוכחיות.
            </p>
        </div>
    </div>

    <section class="space-y-4 rounded-[1.2rem] border border-white/10 bg-black/20 p-4">
        <div class="grid gap-3 xl:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(12rem,0.7fr)_minmax(12rem,0.7fr)_minmax(8rem,0.5fr)]">
            <div>
                <label class="mb-2 block text-xs font-medium text-stone-300" for="feature-toggle-user-name-filter">
                    חיפוש לפי שם
                </label>
                <input
                    id="feature-toggle-user-name-filter"
                    type="text"
                    wire:model.live.debounce.350ms="selectedFeatureToggleUserNameFilter"
                    placeholder="מתחיל לפעול משני תווים"
                    class="fi-input w-full"
                />
            </div>

            <div>
                <label class="mb-2 block text-xs font-medium text-stone-300" for="feature-toggle-user-email-filter">
                    חיפוש לפי אימייל
                </label>
                <input
                    id="feature-toggle-user-email-filter"
                    type="text"
                    wire:model.live.debounce.350ms="selectedFeatureToggleUserEmailFilter"
                    placeholder="name@example.com"
                    class="fi-input w-full"
                />
            </div>

            <div>
                <label class="mb-2 block text-xs font-medium text-stone-300" for="feature-toggle-user-role-filter">
                    סינון לפי role
                </label>
                <select
                    id="feature-toggle-user-role-filter"
                    wire:model.live="selectedFeatureToggleUserRoleFilter"
                    class="fi-input w-full"
                >
                    <option value="">כל ה־roles</option>
                    @foreach ($roleOptions as $roleValue => $roleLabel)
                        <option value="{{ $roleValue }}">{{ $roleLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-xs font-medium text-stone-300" for="feature-toggle-user-status-filter">
                    סינון לפי סטטוס
                </label>
                <select
                    id="feature-toggle-user-status-filter"
                    wire:model.live="selectedFeatureToggleUserStatusFilter"
                    class="fi-input w-full"
                >
                    <option value="">כל הסטטוסים</option>
                    @foreach ($statusOptions as $statusValue => $statusLabel)
                        <option value="{{ $statusValue }}">{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-2 block text-xs font-medium text-stone-300" for="feature-toggle-user-per-page">
                    שורות בעמוד
                </label>
                <select
                    id="feature-toggle-user-per-page"
                    wire:model.live="selectedFeatureToggleUserPerPage"
                    class="fi-input w-full"
                >
                    @foreach ([20, 50, 75, 100] as $perPage)
                        <option value="{{ $perPage }}">{{ $perPage }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="flex flex-col gap-3 rounded-[1rem] border border-white/10 bg-white/[0.03] px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="text-xs leading-6 text-stone-400">
                חיפוש טקסטואלי מתחיל משני תווים. סינוני role וסטטוס עובדים מיד, כך שאפשר לצמצם מהר גם על רשימות גדולות.
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    wire:click="$toggle('selectedFeatureToggleUsersOnly')"
                    @class([
                        'inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                        'border-emerald-400/20 bg-emerald-500/10 text-emerald-200 hover:bg-emerald-500/20' => $showOnlySelected,
                        'border-white/10 bg-white/[0.02] text-stone-300 hover:bg-white/[0.05]' => ! $showOnlySelected,
                    ])
                >
                    {{ $showOnlySelected ? 'מציג רק נבחרים' : 'הצג רק נבחרים' }}
                </button>

                <div class="text-xs font-medium text-stone-300">
                    מציג {{ $users->firstItem() ?? 0 }}–{{ $users->lastItem() ?? 0 }} מתוך {{ $users->total() }}
                </div>
            </div>
        </div>

        <div class="overflow-hidden rounded-[1rem] border border-white/10">
            <table class="min-w-full divide-y divide-white/10 text-sm">
                <thead class="bg-white/[0.04] text-right text-xs uppercase tracking-[0.18em] text-stone-400">
                    <tr>
                        <th class="px-3 py-3">משתמש</th>
                        <th class="px-3 py-3">אימייל</th>
                        <th class="px-3 py-3">סוג</th>
                        <th class="px-3 py-3">role</th>
                        <th class="px-3 py-3">סטטוס</th>
                        <th class="px-3 py-3 text-left">פעולה</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-white/5 bg-white/[0.02] text-stone-200">
                    @forelse ($users as $user)
                        @php
                            $isSelected = in_array((string) $user->getKey(), $selectedIds, true);
                        @endphp

                        <tr
                            wire:key="feature-toggle-user-row-{{ $user->getKey() }}"
                            class="transition"
                        >
                            <td class="px-3 py-3 font-medium text-white">{{ $user->name ?: 'ללא שם' }}</td>
                            <td class="px-3 py-3">
                                <span class="block max-w-[15rem] truncate font-mono text-xs text-stone-300" title="{{ $user->email ?: '—' }}">
                                    {{ $user->email ?: '—' }}
                                </span>
                            </td>
                            <td class="px-3 py-3">{{ $user->persona_type?->value ?? 'רגיל' }}</td>
                            <td class="px-3 py-3">{{ __('backoffice.roles.'.($user->role?->value ?? 'user')) }}</td>
                            <td class="px-3 py-3">{{ __('backoffice.statuses.'.($user->status?->value ?? 'active')) }}</td>
                            <td class="px-3 py-3 text-left">
                                <button
                                    type="button"
                                    wire:click="toggleFeatureToggleSelectedUser('{{ $user->getKey() }}')"
                                    @class([
                                        'inline-flex items-center rounded-full border px-3 py-1.5 text-xs font-semibold transition',
                                        'border-rose-400/20 bg-rose-500/10 text-rose-200 hover:bg-rose-500/20' => $isSelected,
                                        'border-amber-400/30 bg-amber-500/10 text-amber-200 hover:bg-amber-500/20' => ! $isSelected,
                                    ])
                                >
                                    {{ $isSelected ? 'הסר' : 'הוסף' }}
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-8 text-center text-sm text-stone-400">
                                {{ $showOnlySelected ? 'אין כרגע משתמשים נבחרים להצגה.' : 'לא נמצאו משתמשים למסננים שבחרת. נסה/י לרכך את החיפוש או לאפס את הסינונים.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-col gap-3 rounded-[1rem] border border-white/10 bg-white/[0.03] px-4 py-3 lg:flex-row lg:items-center lg:justify-between">
            <div class="text-xs leading-6 text-stone-400">
                CSV הוא מקור קהל נוסף לאותו טאב. הקובץ נשמר יחד עם הבחירה הידנית ומופיע גם ב־workflow summary.
            </div>

            <div class="flex items-center gap-2 text-xs text-stone-300">
                <span>{{ $users->currentPage() }} / {{ max($users->lastPage(), 1) }}</span>
                <button
                    type="button"
                    wire:click="previousFeatureToggleUsersPage"
                    @disabled($users->onFirstPage())
                    class="inline-flex items-center rounded-full border border-white/10 px-3 py-1.5 font-semibold transition enabled:hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    הקודם
                </button>
                <button
                    type="button"
                    wire:click="nextFeatureToggleUsersPage"
                    @disabled(! $users->hasMorePages())
                    class="inline-flex items-center rounded-full border border-white/10 px-3 py-1.5 font-semibold transition enabled:hover:bg-white/5 disabled:cursor-not-allowed disabled:opacity-40"
                >
                    הבא
                </button>
            </div>
        </div>

        <div id="feature-toggle-csv-panel" class="rounded-[1rem] border border-white/10 bg-white/[0.03] px-4 py-3 text-sm text-stone-300">
            <div class="flex items-center justify-between gap-3">
                <span class="font-medium text-stone-100">CSV קיים</span>
                <span class="text-xs text-stone-400">{{ $existingCsvEmails->count() }} אימיילים שמורים</span>
            </div>
            <div class="mt-2 text-xs leading-6 text-stone-400">
                אם תטען קובץ CSV חדש, הוא ייצבר עם הבחירה הידנית מאותה לשונית ולא ייפתח לך אזור כפול נוסף.
            </div>
        </div>
    </section>
</div>
