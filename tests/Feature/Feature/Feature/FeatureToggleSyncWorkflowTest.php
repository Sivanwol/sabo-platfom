<?php

namespace Tests\Feature\Feature\Feature;

use App\Actions\FeatureToggles\SyncAllFeatureTogglesToPennantAction;
use App\Actions\FeatureToggles\SyncFeatureToggleToPennantAction;
use App\Models\FeatureToggle;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pennant\Feature;
use Tests\TestCase;

class FeatureToggleSyncWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_toggle_sync_marks_record_as_synced_and_projects_it_to_pennant(): void
    {
        $user = User::factory()->create();
        $toggle = FeatureToggle::query()->create([
            'key' => 'SYNCED/FEATURE',
            'enabled' => true,
            'conditions' => [
                'audience_presets' => ['all_users'],
            ],
            'pending_sync' => true,
        ]);

        $audience = app(SyncFeatureToggleToPennantAction::class)($toggle);

        $toggle->refresh();

        $this->assertSame(1, $audience['matched_count']);
        $this->assertFalse($toggle->pending_sync);
        $this->assertNotNull($toggle->last_synced_at);
        $this->assertTrue(Feature::for($user)->active('SYNCED/FEATURE'));
    }

    public function test_disabled_toggle_sync_purges_existing_projection(): void
    {
        $user = User::factory()->create();
        $toggle = FeatureToggle::query()->create([
            'key' => 'SYNCED/DISABLED',
            'enabled' => false,
            'conditions' => [
                'audience_presets' => ['all_users'],
            ],
            'pending_sync' => true,
        ]);

        Feature::activateForEveryone('SYNCED/DISABLED');

        app(SyncFeatureToggleToPennantAction::class)($toggle);

        $toggle->refresh();

        $this->assertFalse($toggle->pending_sync);
        $this->assertFalse(Feature::for($user)->active('SYNCED/DISABLED'));
    }

    public function test_sync_all_rebuild_removes_orphaned_pennant_entries(): void
    {
        User::factory()->create();

        Feature::activateForEveryone('ORPHANED/FEATURE');

        FeatureToggle::query()->create([
            'key' => 'KEPT/FEATURE',
            'enabled' => true,
            'conditions' => [
                'audience_presets' => ['all_users'],
            ],
            'pending_sync' => true,
        ]);

        $count = app(SyncAllFeatureTogglesToPennantAction::class)->execute();

        $this->assertSame(1, $count);
        $this->assertDatabaseMissing('features', [
            'name' => 'ORPHANED/FEATURE',
        ]);
        $this->assertDatabaseHas('features', [
            'name' => 'KEPT/FEATURE',
        ]);
    }
}
