@php
    $isMultiFactorChallenge = filled($this->userUndertakingMultiFactorAuthentication);
    $headline = $isMultiFactorChallenge
        ? __('backoffice.auth.login.multi_factor_headline')
        : __('backoffice.auth.login.headline');
    $description = $isMultiFactorChallenge
        ? __('backoffice.auth.login.multi_factor_description')
        : __('backoffice.auth.login.description');
@endphp

<x-filament-panels::page.simple>
    <div class="sabo-auth-shell" dusk="backoffice-login-shell">
        <section class="sabo-auth-stage">
            <div class="sabo-auth-copy">
                <div class="sabo-auth-wordmark" dusk="backoffice-login-wordmark">
                    <span class="sabo-auth-wordmark__dot"></span>
                    <span>{{ config('platform.name') }}</span>
                </div>

                <div class="sabo-auth-copy__content">
                    <h1 class="sabo-auth-copy__title">{{ $headline }}</h1>
                    <p class="sabo-auth-copy__description">{{ $description }}</p>
                </div>

                <div class="sabo-auth-panel" dusk="backoffice-login-panel">
                    <div class="sabo-auth-panel__header">
                        <div>
                            <p class="sabo-auth-panel__eyebrow">{{ __('backoffice.auth.login.panel_eyebrow') }}</p>
                            <h2 class="sabo-auth-panel__title">{{ __('backoffice.auth.login.panel_title') }}</h2>
                        </div>

                        @if (filament()->hasPasswordReset())
                            <a
                                href="{{ filament()->getRequestPasswordResetUrl() }}"
                                class="sabo-auth-panel__link"
                                dusk="backoffice-forgot-password"
                            >
                                {{ __('backoffice.auth.login.forgot_password') }}
                            </a>
                        @endif
                    </div>

                    <div
                        class="sabo-loading-region"
                        wire:loading.class="sabo-loading-region--busy"
                        wire:target="authenticate"
                    >
                        <div
                            class="sabo-loading-region__veil"
                            wire:loading.flex
                            wire:target="authenticate"
                            dusk="backoffice-inline-loading"
                            role="status"
                            aria-live="polite"
                        >
                            <div class="sabo-loading-indicator sabo-loading-indicator--inline" aria-hidden="true">
                                <span></span>
                                <span></span>
                                <span></span>
                            </div>
                            <span class="sr-only">{{ __('backoffice.loading.inline') }}</span>
                        </div>

                        {{ $this->content }}
                    </div>
                </div>
            </div>

            <aside class="sabo-auth-showcase" aria-hidden="true">
                <div class="sabo-auth-showcase__copy">
                    <h2 class="sabo-auth-showcase__title">{{ __('backoffice.auth.login.showcase_title') }}</h2>
                    <p class="sabo-auth-showcase__description">{{ __('backoffice.auth.login.showcase_description') }}</p>
                </div>

                <div class="sabo-auth-showcase__visual">
                    <div class="sabo-auth-showcase__glow"></div>
                    <div class="sabo-auth-showcase__card sabo-auth-showcase__card--primary">
                        <span>{{ __('backoffice.auth.login.showcase_cards.control_title') }}</span>
                        <strong>{{ __('backoffice.auth.login.showcase_cards.control_value') }}</strong>
                    </div>
                    <div class="sabo-auth-showcase__card sabo-auth-showcase__card--secondary">
                        <span>{{ __('backoffice.auth.login.showcase_cards.flow_title') }}</span>
                        <strong>{{ __('backoffice.auth.login.showcase_cards.flow_value') }}</strong>
                    </div>
                    <div class="sabo-auth-showcase__ring"></div>
                    <div class="sabo-auth-showcase__core">
                        <span>{{ __('backoffice.auth.login.showcase_core') }}</span>
                    </div>
                </div>

                <ul class="sabo-auth-showcase__list">
                    @foreach (__('backoffice.auth.login.showcase_points') as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </aside>
        </section>

        <x-app-signature-footer />

        <x-backoffice.loading-overlay
            dusk="backoffice-overlay-loading"
            wire:loading.flex
            wire:target="authenticate"
            :title="__('backoffice.loading.overlay_title')"
        />
    </div>
</x-filament-panels::page.simple>
