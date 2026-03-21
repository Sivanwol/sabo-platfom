<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_home_page_contains_signature_footer(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Home')
                ->where('translations.app.footer.credit_by_label', __('app.footer.credit_by_label'))
                ->where('translations.app.footer.created_by_prefix', __('app.footer.created_by_prefix'))
                ->where('translations.app.footer.created_by_label', __('app.footer.created_by_label'))
                ->where('app.signature.url', config('platform.signature.url')));
    }
}
