<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    public function test_backoffice_login_page_smoke(): void
    {
        $this->browse(function (Browser $browser) {
            $browser
                ->visit('http://'.config('platform.backoffice.domain').':8891/login')
                ->waitFor('@backoffice-login-shell')
                ->assertPresent('@backoffice-login-panel')
                ->assertVisible('input[type="email"]')
                ->assertVisible('input[type="password"]')
                ->assertPresent('@backoffice-forgot-password')
                ->assertSee(__('backoffice.auth.login.headline'));
        });
    }
}
