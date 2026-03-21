<?php

namespace Tests\Browser;

use Database\Seeders\BackofficeUsersSeeder;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Test;
use Tests\DuskTestCase;

class BackofficeLoginPageTest extends DuskTestCase
{
    #[Test]
    public function backoffice_login_page_uses_centered_primary_action_and_localized_controls(): void
    {
        $this->browse(function (Browser $browser) {
            $browser
                ->visit('http://'.config('platform.backoffice.domain').':8891/login')
                ->waitFor('@backoffice-login-panel')
                ->assertPresent('@backoffice-forgot-password')
                ->assertSee(__('backoffice.auth.login.forgot_password'))
                ->assertSee(__('app.footer.credit_by_label'))
                ->assertDontSee('Show password')
                ->assertPresent('@app-signature-link');

            $ctaMetrics = $browser->script(<<<'JS'
                return [(() => {
                    const panel = document.querySelector('[dusk="backoffice-login-panel"]');
                    const button = document.querySelector('form button[type="submit"]');
                    const emailInput = document.querySelector('input[type="email"]');
                    const inputWrap = emailInput ? emailInput.closest('.fi-input-wrp') : null;
                    const forgot = document.querySelector('[dusk="backoffice-forgot-password"]');
                    const footer = document.querySelector('[dusk="app-signature-link"]');
                    const reveal = document.querySelector('.fi-input-wrp-actions button');
                    const checkbox = document.querySelector('.fi-checkbox-input');

                    if (!panel || !button || !inputWrap || !forgot || !footer || !checkbox || !emailInput) {
                        return JSON.stringify({});
                    }

                    const panelRect = panel.getBoundingClientRect();
                    const buttonRect = button.getBoundingClientRect();
                    const inputStyle = window.getComputedStyle(inputWrap);
                    const forgotStyle = window.getComputedStyle(forgot);
                    const checkboxStyle = window.getComputedStyle(checkbox);

                    return JSON.stringify({
                        ctaCenterOffset: Math.abs((buttonRect.left + buttonRect.width / 2) - (panelRect.left + panelRect.width / 2)),
                        ctaWidth: buttonRect.width,
                        inputBorderWidth: inputStyle.borderTopWidth,
                        inputBorderColor: inputStyle.borderTopColor,
                        inputWidthGap: Math.abs(inputWrap.getBoundingClientRect().width - emailInput.getBoundingClientRect().width),
                        forgotDisplay: forgotStyle.display,
                        forgotBorderRadius: forgotStyle.borderRadius,
                        footerHref: footer.getAttribute('href'),
                        revealLabel: reveal ? reveal.getAttribute('aria-label') : null,
                        checkboxAppearance: checkboxStyle.appearance,
                        checkboxBorderRadius: checkboxStyle.borderRadius,
                    });
                })()];
            JS);

            $rawMetrics = $ctaMetrics[0];

            if (is_array($rawMetrics)) {
                $rawMetrics = $rawMetrics[0] ?? $rawMetrics;
            }

            $metrics = is_string($rawMetrics)
                ? json_decode($rawMetrics, true, flags: JSON_THROW_ON_ERROR)
                : $rawMetrics;

            $this->assertIsArray($metrics);
            $this->assertLessThan(40, $metrics['ctaCenterOffset']);
            $this->assertGreaterThan(150, $metrics['ctaWidth']);
            $this->assertNotSame('0px', $metrics['inputBorderWidth']);
            $this->assertNotSame('rgba(0, 0, 0, 0)', $metrics['inputBorderColor']);
            $this->assertLessThan(8, $metrics['inputWidthGap']);
            $this->assertContains($metrics['forgotDisplay'], ['flex', 'inline-flex']);
            $this->assertNotSame('0px', $metrics['forgotBorderRadius']);
            $this->assertSame('https://www.devco-solution.online/', $metrics['footerHref']);
            $this->assertSame('הצג סיסמה', $metrics['revealLabel']);
            $this->assertSame('none', $metrics['checkboxAppearance']);
            $this->assertNotSame('0px', $metrics['checkboxBorderRadius']);
        });
    }

    #[Test]
    public function backoffice_login_loading_state_uses_compact_overlay_and_inline_patterns(): void
    {
        $this->browse(function (Browser $browser) {
            $browser
                ->visit('http://'.config('platform.backoffice.domain').':8891/login')
                ->waitFor('@backoffice-login-panel');

            $loadingMetrics = $browser->script(<<<'JS'
                return [(() => {
                    const overlay = document.querySelector('[dusk="backoffice-overlay-loading"]');
                    const overlayCard = overlay?.querySelector('.sabo-loading-overlay__card');
                    const overlayDot = overlay?.querySelector('.sabo-loading-indicator--overlay span');
                    const inlineVeil = document.querySelector('[dusk="backoffice-inline-loading"]');
                    const inlinePill = inlineVeil?.querySelector('.sabo-loading-indicator');
                    const inlineDot = inlineVeil?.querySelector('.sabo-loading-indicator--inline span');

                    if (!overlay || !overlayCard || !overlayDot || !inlineVeil || !inlinePill || !inlineDot) {
                        return JSON.stringify({});
                    }

                    overlay.style.display = 'flex';
                    inlineVeil.style.display = 'flex';

                    const overlayCardStyle = window.getComputedStyle(overlayCard);
                    const overlayDotStyle = window.getComputedStyle(overlayDot);
                    const inlinePillStyle = window.getComputedStyle(inlinePill);
                    const inlineDotStyle = window.getComputedStyle(inlineDot);

                    return JSON.stringify({
                        overlayWidth: overlayCard.getBoundingClientRect().width,
                        overlayPaddingTop: overlayCardStyle.paddingTop,
                        overlayBorderRadius: overlayCardStyle.borderRadius,
                        overlayDotWidth: overlayDot.getBoundingClientRect().width,
                        inlinePillWidth: inlinePill.getBoundingClientRect().width,
                        inlinePillBorderRadius: inlinePillStyle.borderRadius,
                        inlineDotWidth: inlineDot.getBoundingClientRect().width,
                        inlineBackground: inlinePillStyle.backgroundColor,
                    });
                })()];
            JS);

            $rawMetrics = $loadingMetrics[0];

            if (is_array($rawMetrics)) {
                $rawMetrics = $rawMetrics[0] ?? $rawMetrics;
            }

            $metrics = is_string($rawMetrics)
                ? json_decode($rawMetrics, true, flags: JSON_THROW_ON_ERROR)
                : $rawMetrics;

            $this->assertIsArray($metrics);
            $this->assertGreaterThan(160, $metrics['overlayWidth']);
            $this->assertLessThan(280, $metrics['overlayWidth']);
            $this->assertNotSame('0px', $metrics['overlayBorderRadius']);
            $this->assertLessThan(14, $metrics['overlayDotWidth']);
            $this->assertGreaterThan(40, $metrics['inlinePillWidth']);
            $this->assertNotSame('0px', $metrics['inlinePillBorderRadius']);
            $this->assertLessThan(14, $metrics['inlineDotWidth']);
            $this->assertNotSame('rgba(0, 0, 0, 0)', $metrics['inlineBackground']);
        });
    }

    #[Test]
    public function backoffice_login_flow_redirects_into_the_dashboard_placeholder(): void
    {
        $email = 'admin@'.parse_url('https://'.config('platform.seeding.backoffice_user_domain'), PHP_URL_HOST);

        $this->browse(function (Browser $browser) use ($email) {
            $browser
                ->visit('http://'.config('platform.backoffice.domain').':8891/login')
                ->waitFor('input[type="email"]')
                ->type('email', $email)
                ->type('password', BackofficeUsersSeeder::INITIAL_PASSWORD)
                ->press(__('pages/auth/login.form.actions.authenticate.label'))
                ->waitFor('@backoffice-dashboard-placeholder')
                ->assertPathIs('/dashboard')
                ->assertSee(__('backoffice.dashboard.coming_soon'));
        });
    }

    #[Test]
    public function backoffice_dashboard_uses_normal_sized_navigation_icons(): void
    {
        $email = 'admin@'.parse_url('https://'.config('platform.seeding.backoffice_user_domain'), PHP_URL_HOST);

        $this->browse(function (Browser $browser) use ($email) {
            $browser
                ->visit('http://'.config('platform.backoffice.domain').':8891/login')
                ->waitFor('input[type="email"]')
                ->type('email', $email)
                ->type('password', BackofficeUsersSeeder::INITIAL_PASSWORD)
                ->press(__('pages/auth/login.form.actions.authenticate.label'))
                ->waitFor('@backoffice-dashboard-placeholder');

            $iconMetrics = $browser->script(<<<'JS'
                return [(() => {
                    const icons = [...document.querySelectorAll('.fi-sidebar-item-icon')];

                    if (icons.length === 0) {
                        return JSON.stringify({});
                    }

                    const sizes = icons.map((icon) => {
                        const rect = icon.getBoundingClientRect();

                        return {
                            width: rect.width,
                            height: rect.height,
                        };
                    });

                    return JSON.stringify({
                        maxWidth: Math.max(...sizes.map((size) => size.width)),
                        maxHeight: Math.max(...sizes.map((size) => size.height)),
                    });
                })()];
            JS);

            $rawMetrics = $iconMetrics[0];

            if (is_array($rawMetrics)) {
                $rawMetrics = $rawMetrics[0] ?? $rawMetrics;
            }

            $metrics = is_string($rawMetrics)
                ? json_decode($rawMetrics, true, flags: JSON_THROW_ON_ERROR)
                : $rawMetrics;

            $this->assertIsArray($metrics);
            $this->assertLessThan(32, $metrics['maxWidth']);
            $this->assertLessThan(32, $metrics['maxHeight']);
        });
    }
}
