@props([])

<footer {{ $attributes->class('sabo-signature-footer') }}>
    <span>{{ __('app.footer.created_by_prefix') }}</span>
    <a
        href="{{ config('platform.signature.url') }}"
        target="_blank"
        rel="noreferrer noopener"
        dusk="app-signature-link"
    >
        {{ __('app.footer.created_by_label') }}
    </a>
    <span class="sabo-signature-footer__divider" aria-hidden="true">·</span>
    <span class="sabo-signature-footer__credit">{{ __('app.footer.rights_reserved_prefix') }} {{ config('platform.name') }}</span>
    <span class="sabo-signature-footer__divider" aria-hidden="true">·</span>
    <span class="sabo-signature-footer__credit">{{ __('app.footer.trademark_symbol') }}</span>
    <time dateTime="{{ now()->year }}">{{ now()->year }}</time>
</footer>
