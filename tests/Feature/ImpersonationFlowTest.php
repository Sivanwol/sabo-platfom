<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class ImpersonationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
        config()->set('platform.domain', 'localhost');
    }

    public function test_admin_can_impersonate_a_user_and_home_receives_the_impersonation_payload(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->delivery()->create();

        $this
            ->actingAs($admin)
            ->get('/impersonation/take/'.$target->getKey())
            ->assertRedirect('http://localhost:8891');

        $this
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Home')
                ->where('impersonation.active', true)
                ->where('impersonation.impersonator.id', $admin->getKey())
                ->where('impersonation.target.id', $target->getKey())
                ->where('auth.user.id', $target->getKey()));
    }

    public function test_support_cannot_start_impersonation(): void
    {
        $support = User::factory()->support()->create();
        $target = User::factory()->business()->create();

        $this
            ->actingAs($support)
            ->get('/impersonation/take/'.$target->getKey())
            ->assertForbidden();
    }

    public function test_impersonation_can_be_left_and_returns_to_the_impersonator(): void
    {
        $admin = User::factory()->admin()->create();
        $target = User::factory()->business()->create();

        $this
            ->actingAs($admin)
            ->get('/impersonation/take/'.$target->getKey())
            ->assertRedirect('http://localhost:8891');

        $this
            ->get('/impersonation/leave')
            ->assertRedirect('http://localhost:8891');

        $this
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page): AssertableInertia => $page
                ->component('Home')
                ->where('impersonation.active', false)
                ->where('auth.user.id', $admin->getKey()));
    }
}
