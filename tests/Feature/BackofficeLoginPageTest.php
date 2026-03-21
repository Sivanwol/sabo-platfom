<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BackofficeLoginPageTest extends TestCase
{
    #[Test]
    public function backoffice_login_page_renders_custom_hebrew_shell(): void
    {
        $response = $this
            ->followingRedirects()
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/login');

        $response
            ->assertOk()
            ->assertSee(__('backoffice.auth.login.headline'))
            ->assertSee(__('backoffice.auth.login.description'))
            ->assertSee(__('app.footer.created_by_prefix'))
            ->assertSee(__('app.footer.created_by_label'))
            ->assertSee(__('app.footer.rights_reserved_prefix'))
            ->assertSee(__('app.footer.trademark_symbol'))
            ->assertSee(config('platform.name'))
            ->assertSee(__('backoffice.auth.login.forgot_password'))
            ->assertSee(__('backoffice.loading.inline'))
            ->assertSee(__('backoffice.loading.overlay_title'))
            ->assertSee(__('backoffice.auth.login.fields.password_label'))
            ->assertSee(__('backoffice.auth.login.fields.password_placeholder'))
            ->assertSee(__('backoffice.auth.login.fields.remember_label'))
            ->assertSee((string) now()->year)
            ->assertSee('הצג סיסמה')
            ->assertDontSee('Show password');

        $this->assertSame(1, substr_count($response->getContent(), __('backoffice.auth.login.forgot_password')));
        $this->assertSame(1, substr_count($response->getContent(), 'dusk="backoffice-login-wordmark"'));
        $this->assertStringContainsString('dusk="backoffice-inline-loading"', $response->getContent());
        $this->assertStringContainsString('dusk="backoffice-overlay-loading"', $response->getContent());
        $this->assertStringNotContainsString('<header class="fi-simple-header"', $response->getContent());
    }

    #[Test]
    public function backoffice_login_page_links_footer_signature_to_devco_solution(): void
    {
        $response = $this
            ->followingRedirects()
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/login');

        $response
            ->assertOk()
            ->assertSee('https://www.devco-solution.online/', false);
    }
}
