@props([
    'title',
    'message' => null,
])

<div {{ $attributes->class('sabo-loading-overlay') }}>
    <div class="sabo-loading-overlay__card" role="status" aria-live="polite">
        <div class="sabo-loading-indicator sabo-loading-indicator--overlay" aria-hidden="true">
            <span></span>
            <span></span>
            <span></span>
        </div>

        <div class="sabo-loading-overlay__copy">
            <p class="sabo-loading-overlay__title">{{ $title }}</p>

            @if (filled($message))
                <p class="sabo-loading-overlay__message">{{ $message }}</p>
            @endif
        </div>
    </div>
</div>
