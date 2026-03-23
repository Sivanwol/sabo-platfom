<?php

namespace Tests\Feature\Feature;

use App\Filament\Resources\RegionResource\Pages\EditRegion;
use App\Filament\Resources\RegionResource\Pages\ListRegions;
use App\Models\Region;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserBusinessRegion;
use App\Models\UserDelivery;
use App\Models\UserDeliveryRegion;
use App\Models\UserProfile;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    public function test_admin_and_support_can_open_regions_index_page(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $region = Region::query()->create([
            'nameHe' => 'תל אביב',
            'nameEn' => 'Tel Aviv',
        ]);

        $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/regions')
            ->assertOk()
            ->assertSee(__('backoffice.regions.navigation'))
            ->assertSee($region->nameHe);

        $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/regions')
            ->assertOk()
            ->assertSee(__('backoffice.regions.navigation'));
    }

    public function test_regions_table_has_no_pagination_and_no_bulk_actions(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $table = Livewire::test(ListRegions::class)->instance()->getTable();

        $this->assertFalse($table->isPaginated());
        $this->assertSame([], $table->getPaginationPageOptions());
        $this->assertSame([], $table->getBulkActions());
    }

    public function test_admin_can_edit_region(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $region = Region::query()->create([
            'nameHe' => 'ירושלים',
            'nameEn' => 'Jerusalem',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditRegion::class, [
            'record' => $region->getKey(),
        ])
            ->fillForm([
                'nameHe' => 'חיפה',
                'nameEn' => 'Haifa',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('IsraeliCity', [
            'id' => $region->getKey(),
            'nameHe' => 'חיפה',
            'nameEn' => 'Haifa',
        ]);
    }

    public function test_admin_can_delete_unused_region(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $region = Region::query()->create([
            'nameHe' => 'אשדוד',
            'nameEn' => 'Ashdod',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditRegion::class, [
            'record' => $region->getKey(),
        ])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseMissing('IsraeliCity', [
            'id' => $region->getKey(),
        ]);
    }

    public function test_admin_cannot_delete_region_when_it_has_bound_entities(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $businessUser = User::factory()->business()->create();
        $deliveryUser = User::factory()->delivery()->create();
        $profileUser = User::factory()->create();
        $region = Region::query()->create([
            'nameHe' => 'באר שבע',
            'nameEn' => 'Beersheba',
        ]);

        UserProfile::query()->create([
            'user_id' => $profileUser->getKey(),
            'city_id' => $region->getKey(),
        ]);

        UserBusiness::query()->create([
            'userId' => $businessUser->getKey(),
            'cityId' => $region->getKey(),
        ]);

        UserDelivery::query()->create([
            'userId' => $deliveryUser->getKey(),
            'cityId' => $region->getKey(),
        ]);

        UserBusinessRegion::query()->create([
            'userBusinessId' => $businessUser->getKey(),
            'regionId' => $region->getKey(),
        ]);

        UserDeliveryRegion::query()->create([
            'userDeliveryId' => $deliveryUser->getKey(),
            'regionId' => $region->getKey(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditRegion::class, [
            'record' => $region->getKey(),
        ])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseHas('IsraeliCity', [
            'id' => $region->getKey(),
        ]);
    }
}
