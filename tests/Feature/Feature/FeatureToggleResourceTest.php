<?php

namespace Tests\Feature\Feature;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Filament\Resources\FeatureToggleResource\Pages\CreateFeatureToggle;
use App\Models\FeatureToggle;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FeatureToggleResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_feature_toggle_index_exposes_visible_create_and_edit_actions(): void
    {
        $admin = User::factory()->admin()->create();
        FeatureToggle::query()->create([
            'key' => 'api_debug_payload',
            'enabled' => false,
            'pending_sync' => true,
        ]);

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/feature-toggles');

        $response
            ->assertOk()
            ->assertSee('יצירת פיצ׳ר')
            ->assertSee('סנכרון עם המערכת')
            ->assertSee('הורדת CSV לדוגמה')
            ->assertSee('ממתין לסנכרון')
            ->assertSee('API_DEBUG_PAYLOAD');
    }

    public function test_feature_toggle_create_page_renders_review_gated_save_and_canvas_editor_shell(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/feature-toggles/create');

        $response
            ->assertOk()
            ->assertSee('CHECKOUT_V2')
            ->assertSee('שמירה')
            ->assertSee('ביטול')
            ->assertSee('קבוצות בסיס')
            ->assertSee('יוזרים אינדיבידואליים')
            ->assertSee('Workflow')
            ->assertSee('קבוצות בסיס')
            ->assertSee('טוען את עורך ה־workflow בצורה מבודדת')
            ->assertSee('aria-pressed="false"', false)
            ->assertDontSee('aria-pressed="true"', false)
            ->assertDontSee('הורדת CSV לדוגמה')
            ->assertDontSee('checkBoxListFormComponent', false)
            ->assertSee('data-feature-toggle-editor-root', false)
            ->assertSee('data-feature-toggle-editor-app', false)
            ->assertSee('wire:ignore', false)
            ->assertSee('data-feature-toggle-editor-livewire-id', false)
            ->assertSee('data-feature-toggle-editor-build-signature', false)
            ->assertDontSee('data-feature-toggle-editor-payload', false)
            ->assertSee('feature-toggle-preview', false)
            ->assertSee('data-feature-toggle-preview-root', false)
            ->assertSee('data-feature-toggle-preview-variant="wizard"', false)
            ->assertSee('data-feature-toggle-preview-shell', false)
            ->assertDontSee('data-feature-toggle-preview-payload', false)
            ->assertDontSee('טוען תצוגה מקדימה...');
    }

    public function test_explicit_users_tab_uses_a_single_filterable_toggle_table(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $selectedUser = User::factory()->create([
            'name' => 'אסף לוי',
            'email' => 'asaf@example.com',
            'role' => UserRole::Admin,
            'status' => UserStatus::Active,
        ]);
        $hiddenUser = User::factory()->create([
            'name' => 'Dana Support',
            'email' => 'dana@example.com',
            'role' => UserRole::Support,
            'status' => UserStatus::Frozen,
        ]);
        User::factory()->count(25)->create();

        $this->actingAs($admin);

        $component = Livewire::test(CreateFeatureToggle::class)
            ->set('selectedFeatureToggleUserNameFilter', 'אס')
            ->assertSee('אסף לוי')
            ->call('toggleFeatureToggleSelectedUser', (string) $selectedUser->getKey())
            ->assertSet('data.selected_user_ids', [(string) $selectedUser->getKey()])
            ->set('selectedFeatureToggleUsersOnly', true)
            ->set('selectedFeatureToggleUserRoleFilter', UserRole::Admin->value)
            ->set('selectedFeatureToggleUserStatusFilter', UserStatus::Active->value)
            ->set('selectedFeatureToggleUserPerPage', 50);

        $paginator = $component->instance()->getFeatureToggleUsersPaginator();
        $names = $paginator->getCollection()->pluck('name')->all();

        $this->assertSame(50, $paginator->perPage());
        $this->assertGreaterThanOrEqual(1, $paginator->total());
        $this->assertContains('אסף לוי', $names);
        $this->assertNotContains('Dana Support', $names);

        $component
            ->call('toggleFeatureToggleSelectedUser', (string) $selectedUser->getKey())
            ->assertSet('data.selected_user_ids', []);
    }

    public function test_feature_toggle_record_preview_view_renders_react_mount_shell(): void
    {
        $toggle = FeatureToggle::query()->create([
            'key' => 'TEST_V1',
            'description' => 'Toggle preview',
            'enabled' => true,
            'conditions' => [
                'audience_presets' => ['business_users'],
                'subscription_plans' => ['PREMIUM'],
                'advanced_filters' => [
                    ['scope' => 'users', 'field' => 'status', 'operator' => 'eq', 'value' => 'active'],
                ],
                'snapshot' => [
                    'eligible_count' => 12,
                    'matched_count' => 8,
                    'matched_percentage' => 66.67,
                    'breakdown' => [
                        'business' => 4,
                        'delivery' => 2,
                        'staff' => 2,
                    ],
                    'eligible_breakdown' => [
                        'business' => 6,
                        'delivery' => 3,
                        'staff' => 3,
                    ],
                    'explicit_user_ids' => ['user-1'],
                    'csv_matched_users_count' => 1,
                    'is_global' => false,
                ],
            ],
        ]);

        $this->view('filament.resources.feature-toggles.record-audience-preview', [
            'record' => $toggle,
        ])
            ->assertSee('feature-toggle-preview', false)
            ->assertSee('data-feature-toggle-preview-root', false)
            ->assertSee('data-feature-toggle-preview-variant="modal"', false)
            ->assertSee('data-feature-toggle-preview-shell', false)
            ->assertSee('TEST_V1');
    }

    public function test_switching_wizard_steps_clears_the_previous_validation_lock(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $component = Livewire::test(CreateFeatureToggle::class)
            ->set('data.key', 'מפתח-לא-חוקי')
            ->call('validateFeatureToggleDetailsStep')
            ->assertHasErrors(['data.key'])
            ->assertSet('featureToggleValidationModalOpen', true)
            ->call('syncFeatureToggleWizardStep', 'feature-toggle-audience')
            ->assertSet('featureToggleValidationModalOpen', false)
            ->call('syncFeatureToggleWizardStep', 'feature-toggle-details')
            ->set('data.key', 'VALID_KEY')
            ->call('validateFeatureToggleDetailsStep')
            ->assertSet('featureToggleValidationModalOpen', false);
    }

    public function test_updated_data_accepts_a_missing_nested_key_without_throwing(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $component = Livewire::test(CreateFeatureToggle::class);

        $component->instance()->updatedData(null, null);

        $component->assertSet('featureTogglePreviewStatus', 'ready');
    }

    public function test_workflow_graph_nested_state_can_be_updated_without_throwing(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateFeatureToggle::class)
            ->set('data.advanced_filters', [[
                'logic' => 'AND',
                'scope' => 'users',
                'field' => 'role',
                'operator' => 'eq',
                'value' => 'admin',
            ]])
            ->set('data.workflow_graph.selected_group_id', 'condition-1')
            ->set('data.workflow_graph.viewport', [
                'x' => 16,
                'y' => -12,
                'zoom' => 0.92,
            ])
            ->set('data.workflow_graph.group_positions.condition-1', [
                'x' => 420,
                'y' => 178,
            ])
            ->assertSet('data.workflow_graph.selected_group_id', 'condition-1')
            ->assertSet('data.workflow_graph.viewport', [
                'x' => 16,
                'y' => -12,
                'zoom' => 0.92,
            ])
            ->assertSet('data.workflow_graph.group_positions.condition-1', [
                'x' => 420,
                'y' => 178,
            ])
            ->assertSet('featureTogglePreviewStatus', 'ready');
    }

    public function test_toggling_a_single_audience_preset_only_updates_that_preset(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateFeatureToggle::class)
            ->call('toggleFeatureToggleAudiencePreset', 'business_users')
            ->assertSet('data.audience_presets', ['business_users'])
            ->call('toggleFeatureToggleAudiencePreset', 'all_users')
            ->assertSet('data.audience_presets', ['business_users', 'all_users'])
            ->call('toggleFeatureToggleAudiencePreset', 'business_users')
            ->assertSet('data.audience_presets', ['all_users'])
            ->assertSet('featureTogglePreviewStatus', 'ready');
    }
}
