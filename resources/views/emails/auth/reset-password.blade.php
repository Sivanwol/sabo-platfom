<x-mail::message>
# {{ __('app.auth.mail.reset.greeting', ['name' => $recipientName ?: __('app.auth.mail.shared.default_name')]) }}

{{ __('app.auth.mail.reset.intro', ['app_name' => $appName]) }}

<x-mail::button :url="$resetUrl">
{{ __('app.auth.mail.reset.cta') }}
</x-mail::button>

{{ __('app.auth.mail.reset.outro') }}

{{ $appName }}
</x-mail::message>
