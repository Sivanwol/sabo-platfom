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
    <span class="sabo-signature-footer__credit">{{ __('app.footer.credit_by_label') }}</span>
    <span class="sabo-signature-footer__divider" aria-hidden="true">·</span>
    <time dateTime="{{ now()->year }}">{{ now()->year }}</time>
</footer>
