<?php

namespace Tests\Feature\Feature;

use App\Models\VehicleType;
use Database\Seeders\LicenseTypeSeeder;
use Database\Seeders\VehicleTypeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VehicleCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_catalog_seeders_create_the_expected_license_types_and_vehicle_types(): void
    {
        $this->seed([
            LicenseTypeSeeder::class,
            VehicleTypeSeeder::class,
        ]);

        $this->assertDatabaseCount('license_types', 3);
        $this->assertDatabaseCount('vehicle_types', 17);

        $expectedMappings = [
            'אופניים' => null,
            'ריקשה' => null,
            'קטנוע - עד 125' => 'a',
            'אופנוע - מעל 125' => 'a',
            'רכב פרטי' => 'b',
            'מסחרית קטנה / טנדר' => 'b',
            'מסחרית קטנה עם נגרר' => 'b',
            'מסחרית קטנה עם קירור' => 'b',
            'מסחרית קטנה עם קירור והקפאה' => 'b',
            'מסחרית גדולה / טרנזית' => 'b',
            'מסחרית גדולה עם קירור' => 'b',
            'מסחרית גדולה עם קירור והקפאה' => 'b',
            'משאית' => 'c',
            'משאית עם רמפה' => 'c',
            'משאית עם קירור' => 'c',
            'משאית עם קירור ורמפה' => 'c',
            'משאית עם מנוף' => 'c',
        ];

        foreach ($expectedMappings as $vehicleName => $licenseKey) {
            $vehicleType = VehicleType::query()
                ->with('licenseType')
                ->where('name_he', $vehicleName)
                ->first();

            $this->assertNotNull($vehicleType);
            $this->assertSame($licenseKey, $vehicleType?->licenseType?->key);
        }

        $this->assertDatabaseHas('license_types', [
            'key' => 'c',
            'name_he' => 'רישיון C',
        ]);

        $this->assertSame(
            [
                'אופניים',
                'ריקשה',
                'קטנוע - עד 125',
                'אופנוע - מעל 125',
                'רכב פרטי',
                'מסחרית קטנה / טנדר',
                'מסחרית קטנה עם נגרר',
                'מסחרית קטנה עם קירור',
                'מסחרית קטנה עם קירור והקפאה',
                'מסחרית גדולה / טרנזית',
                'מסחרית גדולה עם קירור',
                'מסחרית גדולה עם קירור והקפאה',
                'משאית',
                'משאית עם רמפה',
                'משאית עם קירור',
                'משאית עם קירור ורמפה',
                'משאית עם מנוף',
            ],
            VehicleType::query()
                ->leftJoin('license_types as vehicle_type_license_types', 'vehicle_type_license_types.id', '=', 'vehicle_types.license_type_id')
                ->orderByRaw(
                    "case vehicle_type_license_types.key
                        when 'a' then 2
                        when 'b' then 3
                        when 'c' then 4
                        else 1
                    end asc"
                )
                ->orderByRaw('case when vehicle_types.sort_order is null then 1 else 0 end asc')
                ->orderBy('vehicle_types.sort_order')
                ->orderBy('vehicle_types.name_he')
                ->pluck('vehicle_types.name_he')
                ->all(),
        );
    }
}
