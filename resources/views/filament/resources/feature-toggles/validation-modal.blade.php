@if ($this->featureToggleValidationModalOpen && $this->featureToggleValidationIssues !== [])
    <div class="fixed inset-0 z-[120] flex items-center justify-center bg-black/40 px-4 py-8 backdrop-blur-sm">
        <div class="w-full max-w-3xl rounded-[1.6rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel-strong)] p-5 shadow-[var(--sabo-shadow-panel)]">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <div class="text-[0.68rem] uppercase tracking-[0.3em] text-[color:var(--sabo-brand-primary)]">Validation</div>
                    <h3 class="mt-2 text-xl font-semibold text-[color:var(--sabo-text-strong)]">יש כמה דברים שצריך לתקן לפני שממשיכים</h3>
                    <p class="mt-2 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                        כל בעיה כאן חוסמת מעבר לשלב הבא. אפשר ללחוץ על כל שורה כדי להתמקד בדיוק במקום הרלוונטי.
                    </p>
                </div>

                <button
                    type="button"
                    wire:click="closeFeatureToggleValidationModal"
                    class="rounded-full border border-[color:var(--sabo-border-soft)] px-4 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                >
                    סגירה
                </button>
            </div>

            <div class="mt-5 space-y-3">
                @foreach ($this->featureToggleValidationIssues as $issue)
                    <button
                        type="button"
                        wire:click="jumpToFeatureToggleValidationIssue('{{ $issue['id'] }}')"
                        class="flex w-full items-start justify-between gap-4 rounded-[1.2rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-4 text-right transition hover:border-[color:var(--sabo-border-strong)] hover:bg-[color:var(--sabo-surface-panel)]"
                    >
                        <div>
                            <div class="text-sm font-semibold text-[color:var(--sabo-text-strong)]">{{ $issue['title'] }}</div>
                            <div class="mt-2 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">{{ $issue['message'] }}</div>
                        </div>

                        <div class="shrink-0 rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-1 text-[0.68rem] font-semibold tracking-[0.18em] text-[color:var(--sabo-brand-primary)]">
                            {{ $issue['step'] ?? 'Form' }}
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
@endif
