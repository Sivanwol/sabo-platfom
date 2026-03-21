<?php

namespace Tests\Feature\Feature;

use App\Actions\VehicleTypes\BuildVehicleTypeCsvSampleAction;
use App\Actions\VehicleTypes\ImportVehicleTypesAction;
use App\Enums\TablePaginationOption;
use App\Filament\Resources\VehicleTypeResource\Pages\CreateVehicleType;
use App\Filament\Resources\VehicleTypeResource\Pages\EditVehicleType;
use App\Filament\Resources\VehicleTypeResource\Pages\ListVehicleTypes;
use App\Models\LicenseType;
use App\Models\User;
use App\Models\VehicleType;
use Database\Seeders\LicenseTypeSeeder;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
        $this->seed(LicenseTypeSeeder::class);
    }

    public function test_admin_and_support_can_open_vehicle_types_index_page(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/vehicle-types')
            ->assertOk()
            ->assertSee(__('backoffice.vehicle_types.navigation'))
            ->assertSee(__('backoffice.vehicle_types.actions.download_sample'))
            ->assertSee(__('backoffice.vehicle_types.actions.import'));

        $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/vehicle-types')
            ->assertOk()
            ->assertSee(__('backoffice.vehicle_types.navigation'));
    }

    public function test_vehicle_types_table_uses_standard_pagination_options_and_identity_columns_configuration(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $table = Livewire::test(ListVehicleTypes::class)->instance()->getTable();

        $this->assertSame(TablePaginationOption::values(), $table->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $table->getDefaultPaginationPageOption());
        $this->assertNull($table->getDefaultSortColumn());
        $this->assertTrue($table->getColumn('name_he')->isSortable());
        $this->assertTrue($table->getColumn('name_en')->isSortable());
        $this->assertNull($table->getColumn('key'));
    }

    public function test_admin_can_create_vehicle_type_from_the_create_page(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $licenseType = LicenseType::query()->where('key', 'a')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(CreateVehicleType::class)
            ->fillForm([
                'license_type_id' => $licenseType->getKey(),
                'name_he' => 'אופנוע',
                'name_en' => 'Motorcycle',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $this->assertDatabaseHas('vehicle_types', [
            'license_type_id' => $licenseType->getKey(),
            'name_he' => 'אופנוע',
            'name_en' => 'Motorcycle',
        ]);
    }

    public function test_admin_can_edit_vehicle_type_from_the_edit_page(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $licenseType = LicenseType::query()->where('key', 'a')->firstOrFail();
        $vehicleType = VehicleType::factory()->create([
            'license_type_id' => LicenseType::query()->where('key', 'b')->firstOrFail()->getKey(),
            'name_he' => 'קטנוע',
            'name_en' => 'Scooter',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditVehicleType::class, [
            'record' => $vehicleType->getKey(),
        ])
            ->fillForm([
                'license_type_id' => $licenseType->getKey(),
                'name_he' => 'קטנוע עירוני',
                'name_en' => 'Urban Scooter',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('vehicle_types', [
            'id' => $vehicleType->getKey(),
            'license_type_id' => $licenseType->getKey(),
            'name_he' => 'קטנוע עירוני',
            'name_en' => 'Urban Scooter',
        ]);
    }

    public function test_admin_can_delete_a_single_vehicle_type(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $vehicleType = VehicleType::factory()->create();

        $this->actingAs($admin);

        Livewire::test(EditVehicleType::class, [
            'record' => $vehicleType->getKey(),
        ])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseMissing('vehicle_types', [
            'id' => $vehicleType->getKey(),
        ]);
    }

    public function test_admin_can_bulk_delete_vehicle_types(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $vehicleTypes = VehicleType::factory()->count(3)->create();

        $this->actingAs($admin);

        Livewire::test(ListVehicleTypes::class)
            ->selectTableRecords($vehicleTypes)
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertNotified();

        foreach ($vehicleTypes as $vehicleType) {
            $this->assertDatabaseMissing('vehicle_types', [
                'id' => $vehicleType->getKey(),
            ]);
        }
    }

    public function test_csv_sample_contains_only_the_expected_headers(): void
    {
        $csv = app(BuildVehicleTypeCsvSampleAction::class)->build();

        $this->assertSame(
            "license_type_key,name_he,name_en\n,אופניים,\n",
            str_replace("\r\n", "\n", $csv),
        );
    }

    public function test_import_inserts_only_new_vehicle_types(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vehicle-types');

        file_put_contents($path, implode(PHP_EOL, [
            'license_type_key,name_he,name_en',
            'b,רכב,Car',
            ',אופניים,Bike',
        ]));

        $result = app(ImportVehicleTypesAction::class)->execute($path);

        $this->assertSame(2, $result->insertedCount);
        $this->assertSame(0, $result->skippedCount);
        $this->assertSame([], $result->skippedKeys);

        $this->assertDatabaseHas('vehicle_types', [
            'license_type_id' => LicenseType::query()->where('key', 'b')->firstOrFail()->getKey(),
            'name_he' => 'רכב',
            'name_en' => 'Car',
        ]);
        $this->assertDatabaseHas('vehicle_types', [
            'license_type_id' => null,
            'name_he' => 'אופניים',
            'name_en' => 'Bike',
        ]);
    }

    public function test_import_skips_existing_keys_and_reports_them(): void
    {
        VehicleType::factory()->create([
            'license_type_id' => LicenseType::query()->where('key', 'b')->firstOrFail()->getKey(),
            'name_he' => 'רכב קיים',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'vehicle-types');

        file_put_contents($path, implode(PHP_EOL, [
            'license_type_key,name_he,name_en',
            'b,רכב קיים,Car New',
            'b,ואן,Van',
        ]));

        $result = app(ImportVehicleTypesAction::class)->execute($path);

        $this->assertSame(1, $result->insertedCount);
        $this->assertSame(1, $result->skippedCount);
        $this->assertSame(['רכב קיים'], $result->skippedKeys);
        $this->assertTrue($result->hasSkippedRecords());

        $this->assertDatabaseHas('vehicle_types', [
            'name_he' => 'רכב קיים',
        ]);
        $this->assertDatabaseHas('vehicle_types', [
            'license_type_id' => LicenseType::query()->where('key', 'b')->firstOrFail()->getKey(),
            'name_he' => 'ואן',
            'name_en' => 'Van',
        ]);
    }

    public function test_import_skips_duplicate_keys_inside_the_same_file_after_the_first_insert(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vehicle-types');

        file_put_contents($path, implode(PHP_EOL, [
            'license_type_key,name_he,name_en',
            'b,רכב,Car',
            'b,רכב,Another Car',
        ]));

        $result = app(ImportVehicleTypesAction::class)->execute($path);

        $this->assertSame(1, $result->insertedCount);
        $this->assertSame(1, $result->skippedCount);
        $this->assertSame(['רכב'], $result->skippedKeys);
        $this->assertDatabaseCount('vehicle_types', 1);
        $this->assertDatabaseHas('vehicle_types', [
            'name_he' => 'רכב',
            'name_en' => 'Car',
        ]);
    }

    public function test_create_page_allows_vehicle_type_without_license_type_selection(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateVehicleType::class)
            ->fillForm([
                'license_type_id' => null,
                'name_he' => 'בייק חדש',
                'name_en' => 'New Bicycle',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('vehicle_types', [
            'name_he' => 'בייק חדש',
            'license_type_id' => null,
        ]);
    }

    public function test_import_fails_for_invalid_files(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('backoffice.vehicle_types.import.invalid_file'));

        app(ImportVehicleTypesAction::class)->execute('/tmp/does-not-exist.csv');
    }

    public function test_import_fails_when_required_headers_are_missing(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vehicle-types');

        file_put_contents($path, implode(PHP_EOL, [
            'name_en',
            'Car',
        ]));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('backoffice.vehicle_types.import.missing_headers', [
            'headers' => 'license_type_key, name_he',
        ]));

        app(ImportVehicleTypesAction::class)->execute($path);
    }

    public function test_import_fails_when_license_type_key_is_invalid(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'vehicle-types');

        file_put_contents($path, implode(PHP_EOL, [
            'license_type_key,name_he,name_en',
            'z,רכב,Car',
        ]));

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('backoffice.vehicle_types.import.invalid_license_type_key', [
            'row' => 2,
            'key' => 'z',
        ]));

        app(ImportVehicleTypesAction::class)->execute($path);
    }
}
