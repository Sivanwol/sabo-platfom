<?php

namespace Tests\Feature\Feature;

use App\Filament\Pages\Dashboard;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class BackofficeDashboardPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    #[Test]
    public function guests_are_redirected_to_the_backoffice_login_page(): void
    {
        $response = $this
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/');

        $response->assertRedirect('http://'.config('platform.backoffice.domain').'/login');
    }

    #[Test]
    public function dashboard_placeholder_view_renders_the_coming_soon_message(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        Livewire::test(Dashboard::class)
            ->assertSee(__('backoffice.dashboard.coming_soon'))
            ->assertSee(__('backoffice.dashboard.title'));
    }

    #[Test]
    public function authenticated_backoffice_users_can_open_the_users_resource_index(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/users');

        $response
            ->assertOk()
            ->assertSee(__('backoffice.users.plural'))
            ->assertSee(__('backoffice.users.fields.role'));
    }

    #[Test]
    public function authenticated_backoffice_users_see_the_shared_signature_footer_on_the_dashboard(): void
    {
        $user = User::factory()->admin()->create();

        $response = $this
            ->actingAs($user)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/dashboard');

        $response
            ->assertOk()
            ->assertSee(__('app.footer.created_by_prefix'))
            ->assertSee(__('app.footer.created_by_label'))
            ->assertSee(__('app.footer.rights_reserved_prefix'))
            ->assertSee(__('app.footer.trademark_symbol'))
            ->assertSee(config('platform.name'));
    }
}
