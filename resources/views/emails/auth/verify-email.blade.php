<x-mail::message>
# {{ __('app.auth.mail.verify.greeting', ['name' => $recipientName ?: __('app.auth.mail.shared.default_name')]) }}

{{ __('app.auth.mail.verify.intro', ['app_name' => $appName]) }}

<x-mail::button :url="$verificationUrl">
{{ __('app.auth.mail.verify.cta') }}
</x-mail::button>

{{ __('app.auth.mail.verify.outro') }}

{{ $appName }}
</x-mail::message>
