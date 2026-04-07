<?php

namespace Tests\Feature\Feature;

use App\Enums\TablePaginationOption;
use App\Filament\Resources\AuditTrailResource\Pages\ListAuditTrailRecords;
use App\Models\ActivityLog;
use App\Models\AuditTrailWatch;
use App\Models\User;
use App\Models\VehicleType;
use App\Support\Audit;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class AuditTrailResourceTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    private User $supportUser;

    private User $regularUser;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);

        $this->adminUser = User::factory()->admin()->create();
        $this->supportUser = User::factory()->support()->create();
        $this->regularUser = User::factory()->create();
    }

    public function test_admin_user_can_access_audit_trail_index(): void
    {
        $this->actingAs($this->adminUser)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/audit-trails')
            ->assertOk();
    }

    public function test_support_user_cannot_access_audit_trail_index(): void
    {
        $this->actingAs($this->supportUser)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/audit-trails')
            ->assertForbidden();
    }

    public function test_regular_user_cannot_access_audit_trail_index(): void
    {
        $this->actingAs($this->regularUser)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/audit-trails')
            ->assertForbidden();
    }

    public function test_audit_trail_table_uses_standard_pagination_and_exposes_investigation_filters(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $this->actingAs($this->adminUser);

        $component = Livewire::test(ListAuditTrailRecords::class);
        $table = $component->instance()->getTable();

        $this->assertSame(TablePaginationOption::values(), $table->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $table->getDefaultPaginationPageOption());

        $component
            ->assertTableFilterExists('investigation')
            ->assertTableActionExists('watchEntity');
    }

    public function test_actor_filter_shows_only_records_created_by_the_selected_staff_user(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $actorOne = User::factory()->admin()->create();
        $actorTwo = User::factory()->support()->create();
        $affectedUserOne = User::factory()->delivery()->create();
        $affectedUserTwo = User::factory()->business()->create();

        $firstActivity = $this->logHumanActivity($actorOne, $affectedUserOne, logName: 'users', event: 'updated');
        $secondActivity = $this->logHumanActivity($actorTwo, $affectedUserTwo, logName: 'users', event: 'updated');

        $this->actingAs($this->adminUser);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'actor_user_id' => $actorOne->getKey(),
            ])
            ->assertCanSeeTableRecords([$firstActivity])
            ->assertCanNotSeeTableRecords([$secondActivity]);
    }

    public function test_affected_entity_filters_support_entity_type_partial_search_and_partial_entity_id(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $actor = User::factory()->admin()->create();
        $affectedUser = User::factory()->create([
            'name' => 'Affected Delivery Owner',
            'email' => 'affected-owner@example.com',
        ]);
        $vehicleType = VehicleType::factory()->create([
            'name_he' => 'רכב מיוחד',
            'name_en' => 'Special Vehicle',
        ]);

        $userActivity = $this->logHumanActivity($actor, $affectedUser, logName: 'users', event: 'updated');
        $vehicleActivity = $this->logHumanActivity($actor, $vehicleType, logName: 'vehicle_types', event: 'updated');

        $this->actingAs($this->adminUser);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'affected_entity_type' => User::class,
                'affected_entity_search' => 'affected-owner',
            ])
            ->assertCanSeeTableRecords([$userActivity])
            ->assertCanNotSeeTableRecords([$vehicleActivity]);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'entity_id' => substr((string) $vehicleType->getKey(), -8),
            ])
            ->assertCanSeeTableRecords([$vehicleActivity])
            ->assertCanNotSeeTableRecords([$userActivity]);
    }

    public function test_source_filter_can_switch_between_human_and_specific_system_sources(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $affectedUser = User::factory()->delivery()->create();

        $humanActivity = $this->logHumanActivity($this->adminUser, $affectedUser, logName: 'users', event: 'updated');
        $systemActivity = $this->logSystemActivity($affectedUser, logName: 'users', event: 'updated', source: 'queue');

        $this->actingAs($this->adminUser);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'source_mode' => 'human',
            ])
            ->assertCanSeeTableRecords([$humanActivity])
            ->assertCanNotSeeTableRecords([$systemActivity]);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'source_mode' => 'system',
                'system_source' => 'queue',
            ])
            ->assertCanSeeTableRecords([$systemActivity])
            ->assertCanNotSeeTableRecords([$humanActivity]);
    }

    public function test_category_event_and_date_filters_can_be_combined_for_investigation(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $affectedUser = User::factory()->business()->create();
        $oldActivity = $this->logHumanActivity($this->adminUser, $affectedUser, logName: 'users', event: 'deleted', createdAt: now()->subDays(5));
        $recentVehicleActivity = $this->logHumanActivity(
            $this->adminUser,
            VehicleType::factory()->create(['name_he' => 'ישן', 'name_en' => 'Old']),
            logName: 'vehicle_types',
            event: 'updated',
            createdAt: now()->subHour(),
        );

        $this->actingAs($this->adminUser);

        Livewire::test(ListAuditTrailRecords::class)
            ->filterTable('investigation', [
                'category_search' => 'user',
                'event' => 'deleted',
                'from' => now()->subWeek()->toDateString(),
                'until' => now()->subDay()->toDateString(),
            ])
            ->assertCanSeeTableRecords([$oldActivity])
            ->assertCanNotSeeTableRecords([$recentVehicleActivity]);
    }

    public function test_watch_entity_table_action_creates_a_watch_for_the_affected_entity(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $affectedUser = User::factory()->delivery()->create();
        $activity = $this->logHumanActivity($this->adminUser, $affectedUser, logName: 'users', event: 'updated');

        $this->actingAs($this->adminUser);

        Livewire::test(ListAuditTrailRecords::class)
            ->callTableAction('watchEntity', $activity, [
                'events' => ['updated', 'deleted'],
            ])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $this->assertDatabaseHas('audit_trail_watches', [
            'user_id' => $this->adminUser->getKey(),
            'subject_type' => User::class,
            'subject_id' => (string) $affectedUser->getKey(),
            'is_active' => true,
        ]);
    }

    public function test_matching_watch_sends_a_filament_database_notification_only_to_the_creating_admin(): void
    {
        $watchingAdmin = User::factory()->admin()->create();
        $otherAdmin = User::factory()->admin()->create();
        $affectedUser = User::factory()->delivery()->create([
            'name' => 'Watched User',
            'email' => 'watched-user@example.com',
        ]);

        AuditTrailWatch::query()->create([
            'user_id' => $watchingAdmin->getKey(),
            'subject_type' => User::class,
            'subject_id' => (string) $affectedUser->getKey(),
            'subject_label' => $affectedUser->email,
            'events' => ['updated'],
            'is_active' => true,
        ]);

        $activity = $this->logHumanActivity($this->adminUser, $affectedUser, logName: 'users', event: 'updated');

        $watchingNotification = $watchingAdmin->notifications()->first();

        $this->assertNotNull($watchingNotification);
        $this->assertSame('filament', $watchingNotification->data['format']);
        $this->assertStringContainsString('Watched User', (string) $watchingNotification->data['title']);
        $this->assertStringContainsString('updated', strtolower((string) $watchingNotification->data['body']));
        $this->assertSame(
            "http://{$this->backofficeHost()}/audit-trails/{$activity->getKey()}",
            $watchingNotification->data['actions'][0]['url'] ?? null,
        );
        $this->assertNull($otherAdmin->notifications()->first());
    }

    public function test_system_activity_helper_includes_source(): void
    {
        $activity = Audit::systemActivity('queue')
            ->useLogName('users')
            ->event('system_action')
            ->log('test.system');

        $this->assertSame('queue', $activity->properties['system_source']);
    }

    public function test_activity_log_table_uses_jsonb_properties(): void
    {
        $this->logHumanActivity($this->adminUser, User::factory()->create(), logName: 'users', event: 'updated');

        if (DB::getDriverName() !== 'pgsql') {
            $this->assertTrue(true);

            return;
        }

        $columnType = DB::selectOne(
            "SELECT data_type FROM information_schema.columns WHERE table_name = 'activity_log' AND column_name = 'properties'"
        );

        $this->assertNotNull($columnType);
        $this->assertEquals('jsonb', $columnType->data_type);
    }

    private function logHumanActivity(User $actor, Model $subject, string $logName, string $event, $createdAt = null): ActivityLog
    {
        /** @var ActivityLog $activity */
        $activity = activity()
            ->useLogName($logName)
            ->causer($actor)
            ->performedOn($subject)
            ->event($event)
            ->withProperties([
                'old' => ['status' => 'before'],
                'new' => ['status' => 'after'],
            ])
            ->log("{$logName}.{$event}");

        if ($createdAt !== null) {
            $activity->forceFill(['created_at' => $createdAt])->saveQuietly();
        }

        return ActivityLog::query()->findOrFail($activity->getKey());
    }

    private function logSystemActivity(Model $subject, string $logName, string $event, string $source): ActivityLog
    {
        /** @var ActivityLog $activity */
        $activity = Audit::systemActivity($source)
            ->useLogName($logName)
            ->performedOn($subject)
            ->event($event)
            ->log("{$logName}.{$event}");

        return ActivityLog::query()->findOrFail($activity->getKey());
    }

    private function backofficeHost(): string
    {
        return (string) config('platform.backoffice.domain');
    }
}
