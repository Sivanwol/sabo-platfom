<?php

namespace Tests\Feature\Feature;

use App\Actions\BusinessTypes\BuildBusinessTypeCsvAction;
use App\Actions\BusinessTypes\ImportBusinessTypesAction;
use App\Enums\TablePaginationOption;
use App\Filament\Resources\BusinessTypeResource\Pages\CreateBusinessType;
use App\Filament\Resources\BusinessTypeResource\Pages\EditBusinessType;
use App\Filament\Resources\BusinessTypeResource\Pages\ListBusinessTypes;
use App\Models\BusinessType;
use App\Models\User;
use App\Models\UserBusiness;
use App\Models\UserBusinessType;
use Database\Seeders\BusinessTypeSeeder;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class BusinessTypeManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    public function test_admin_and_support_can_open_business_types_index_page(): void
    {
        $admin = User::factory()->admin()->create();
        $support = User::factory()->support()->create();

        $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/business-types')
            ->assertOk()
            ->assertSee(__('backoffice.business_types.navigation'))
            ->assertSee(__('backoffice.business_types.actions.download_sample'))
            ->assertSee(__('backoffice.business_types.actions.import'))
            ->assertSee(__('backoffice.business_types.actions.export'));

        $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/business-types')
            ->assertOk()
            ->assertSee(__('backoffice.business_types.navigation'));
    }

    public function test_business_types_table_uses_standard_pagination_options(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $table = Livewire::test(ListBusinessTypes::class)->instance()->getTable();

        $this->assertSame(TablePaginationOption::values(), $table->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $table->getDefaultPaginationPageOption());
        $this->assertTrue($table->getColumn('name')->isSortable());
    }

    public function test_admin_can_create_business_type(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        Livewire::test(CreateBusinessType::class)
            ->fillForm([
                'name' => 'חנויות בדיקה',
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified()
            ->assertRedirect();

        $this->assertDatabaseHas('BusinessType', [
            'name' => 'חנויות בדיקה',
        ]);
    }

    public function test_admin_can_edit_business_type(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $businessType = BusinessType::query()->create([
            'name' => 'עסק קיים',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditBusinessType::class, [
            'record' => $businessType->getKey(),
        ])
            ->fillForm([
                'name' => 'עסק מעודכן',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $this->assertDatabaseHas('BusinessType', [
            'id' => $businessType->getKey(),
            'name' => 'עסק מעודכן',
        ]);
    }

    public function test_admin_can_delete_unused_business_type(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $businessType = BusinessType::query()->create([
            'name' => 'למחיקה',
        ]);

        $this->actingAs($admin);

        Livewire::test(EditBusinessType::class, [
            'record' => $businessType->getKey(),
        ])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseMissing('BusinessType', [
            'id' => $businessType->getKey(),
        ]);
    }

    public function test_admin_cannot_delete_business_type_when_it_is_linked(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $businessUser = User::factory()->business()->create();
        $businessType = BusinessType::query()->create([
            'name' => 'מקושר',
        ]);

        UserBusiness::query()->create([
            'userId' => $businessUser->getKey(),
        ]);

        UserBusinessType::query()->create([
            'userBusinessId' => $businessUser->getKey(),
            'businessTypeId' => $businessType->getKey(),
        ]);

        $this->actingAs($admin);

        Livewire::test(EditBusinessType::class, [
            'record' => $businessType->getKey(),
        ])
            ->callAction('delete')
            ->assertNotified();

        $this->assertDatabaseHas('BusinessType', [
            'id' => $businessType->getKey(),
        ]);
    }

    public function test_admin_can_bulk_delete_only_unused_business_types(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $deletableTypes = collect([
            BusinessType::query()->create(['name' => 'ראשון']),
            BusinessType::query()->create(['name' => 'שני']),
        ]);

        $this->actingAs($admin);

        Livewire::test(ListBusinessTypes::class)
            ->selectTableRecords($deletableTypes)
            ->callAction(TestAction::make(DeleteBulkAction::class)->table()->bulk())
            ->assertNotified();

        foreach ($deletableTypes as $businessType) {
            $this->assertDatabaseMissing('BusinessType', [
                'id' => $businessType->getKey(),
            ]);
        }
    }

    public function test_csv_sample_contains_only_the_expected_headers(): void
    {
        $csv = app(BuildBusinessTypeCsvAction::class)->sample();

        $this->assertSame(
            "name\nעסק לדוגמה\n",
            str_replace("\r\n", "\n", $csv),
        );
    }

    public function test_export_contains_existing_business_types(): void
    {
        BusinessType::query()->create(['name' => 'אחד']);
        BusinessType::query()->create(['name' => 'שתיים']);

        $csv = app(BuildBusinessTypeCsvAction::class)->export(BusinessType::query()->orderBy('name')->get());

        $this->assertSame(
            "name\nאחד\nשתיים\n",
            str_replace("\r\n", "\n", $csv),
        );
    }

    public function test_import_inserts_only_new_business_types(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'business-types');

        file_put_contents($path, implode(PHP_EOL, [
            'name',
            'חנויות פרחים',
            'חנויות צעצועים',
        ]));

        $result = app(ImportBusinessTypesAction::class)->execute($path);

        $this->assertSame(2, $result->insertedCount);
        $this->assertSame(0, $result->skippedCount);
        $this->assertSame([], $result->skippedNames);
        $this->assertDatabaseHas('BusinessType', ['name' => 'חנויות פרחים']);
        $this->assertDatabaseHas('BusinessType', ['name' => 'חנויות צעצועים']);
    }

    public function test_import_skips_duplicates(): void
    {
        BusinessType::query()->create(['name' => 'חנויות פרחים']);

        $path = tempnam(sys_get_temp_dir(), 'business-types');

        file_put_contents($path, implode(PHP_EOL, [
            'name',
            'חנויות פרחים',
            'חנויות ציוד משרדי',
        ]));

        $result = app(ImportBusinessTypesAction::class)->execute($path);

        $this->assertSame(1, $result->insertedCount);
        $this->assertSame(1, $result->skippedCount);
        $this->assertSame(['חנויות פרחים'], $result->skippedNames);
    }

    public function test_import_requires_a_valid_csv_file(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('backoffice.business_types.import.invalid_file'));

        app(ImportBusinessTypesAction::class)->execute('/tmp/does-not-exist.csv');
    }

    public function test_business_type_seeder_inserts_the_expected_catalog(): void
    {
        $this->seed(BusinessTypeSeeder::class);

        $this->assertDatabaseCount('BusinessType', 68);
        $this->assertDatabaseHas('BusinessType', ['name' => 'חנויות בגדים']);
        $this->assertDatabaseHas('BusinessType', ['name' => 'אמנים/מעצבים שמוכרים יצירות']);
    }
}
