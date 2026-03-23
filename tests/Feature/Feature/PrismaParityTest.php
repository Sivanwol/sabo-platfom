<?php

namespace Tests\Feature\Feature;

use App\Models\BusinessType;
use App\Models\Region;
use App\Models\UserBusiness;
use App\Models\UserBusinessType;
use App\Models\UserDelivery;
use App\Models\UserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PrismaParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_prisma_managed_tables_exist_with_expected_surface(): void
    {
        $tables = [
            'UserSession',
            'UserBusiness',
            'UserBusinessSupplements',
            'UserBusinessDeliveryPackageTypes',
            'UserBusinessWorkingHours',
            'UserBusinessWeightLimits',
            'UserBusinessLicenses',
            'UserBusinessTypes',
            'UserBusinessVehicles',
            'UserBusinessRegions',
            'UserDelivery',
            'UserDeliveryWeightLimits',
            'UserDeliveryLicenses',
            'UserDeliveryTypes',
            'UserDeliveryVehicles',
            'UserDeliveryRegions',
            'IsraeliCity',
            'SupportLanguage',
            'Vehicle',
            'DeliveryPackageType',
            'Notification',
            'ContactThread',
            'ContactMessage',
            'StoredFile',
            'FeatureToggleExplicitUser',
            'BusinessType',
        ];

        foreach ($tables as $table) {
            $this->assertTrue(Schema::hasTable($table), sprintf('Expected table [%s] to exist.', $table));
        }

        $this->assertTrue(Schema::hasColumns('BusinessType', ['id', 'name', 'createdAt', 'updatedAt']));
        $this->assertTrue(Schema::hasColumns('UserBusinessTypes', ['id', 'userBusinessId', 'businessTypeId']));
        $this->assertTrue(Schema::hasColumns('IsraeliCity', ['id', 'nameHe', 'nameEn', 'translationKey']));
        $this->assertFalse(Schema::hasTable('CronExecution'));
        $this->assertFalse(Schema::hasTable('JobExecution'));
    }

    public function test_prisma_business_and_region_models_use_expected_table_mapping(): void
    {
        $this->assertSame('BusinessType', (new BusinessType)->getTable());
        $this->assertSame('IsraeliCity', (new Region)->getTable());
        $this->assertSame('UserBusiness', (new UserBusiness)->getTable());
        $this->assertSame('UserBusinessTypes', (new UserBusinessType)->getTable());
        $this->assertSame('UserDelivery', (new UserDelivery)->getTable());
        $this->assertSame('UserSession', (new UserSession)->getTable());
    }
}
