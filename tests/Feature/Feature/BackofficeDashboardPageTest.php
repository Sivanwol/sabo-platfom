<?php

namespace Tests\Feature\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\UserAccessGaugeWidget;
use App\Filament\Widgets\UserPersonaBreakdownWidget;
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
    public function dashboard_page_renders_the_user_overview_widgets(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        Livewire::test(Dashboard::class)
            ->assertSeeLivewire(UserAccessGaugeWidget::class)
            ->assertSeeLivewire(UserPersonaBreakdownWidget::class)
            ->assertSee(__('backoffice.dashboard.title'));

        Livewire::test(UserAccessGaugeWidget::class)
            ->assertSee(__('backoffice.dashboard.widgets.user_access.heading'))
            ->assertSee(__('backoffice.dashboard.widgets.user_access.active'))
            ->assertSee(__('backoffice.dashboard.widgets.user_access.restricted'));

        Livewire::test(UserPersonaBreakdownWidget::class)
            ->assertSee(__('backoffice.dashboard.widgets.personas.heading'))
            ->assertSee(__('backoffice.dashboard.widgets.personas.delivery'))
            ->assertSee(__('backoffice.dashboard.widgets.personas.business'));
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
            ->assertSee(__('backoffice.users.fields.role'))
            ->assertSee(__('backoffice.users.tabs.active'))
            ->assertSee(__('backoffice.users.tabs.restricted'));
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
