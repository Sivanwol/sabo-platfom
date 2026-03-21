<?php

namespace Database\Seeders;

use App\Models\LicenseType;
use App\Models\VehicleType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class VehicleTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $licenseTypeIds = LicenseType::query()
            ->pluck('id', 'key')
            ->all();

        foreach ($this->catalog() as $vehicleType) {
            VehicleType::query()->updateOrCreate(
                ['name_he' => $vehicleType['name_he']],
                [
                    'license_type_id' => $licenseTypeIds[$vehicleType['license_key']] ?? null,
                    'sort_order' => $vehicleType['sort_order'],
                    'name_en' => $vehicleType['name_en'],
                ],
            );
        }
    }

    /**
     * @return list<array{license_key: ?string, sort_order: int, name_he: string, name_en: null}>
     */
    private function catalog(): array
    {
        return [
            ['license_key' => null, 'sort_order' => 10, 'name_he' => 'אופניים', 'name_en' => null],
            ['license_key' => null, 'sort_order' => 20, 'name_he' => 'ריקשה', 'name_en' => null],
            ['license_key' => 'a', 'sort_order' => 30, 'name_he' => 'קטנוע - עד 125', 'name_en' => null],
            ['license_key' => 'a', 'sort_order' => 40, 'name_he' => 'אופנוע - מעל 125', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 50, 'name_he' => 'רכב פרטי', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 60, 'name_he' => 'מסחרית קטנה / טנדר', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 70, 'name_he' => 'מסחרית קטנה עם נגרר', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 80, 'name_he' => 'מסחרית קטנה עם קירור', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 90, 'name_he' => 'מסחרית קטנה עם קירור והקפאה', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 100, 'name_he' => 'מסחרית גדולה / טרנזית', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 110, 'name_he' => 'מסחרית גדולה עם קירור', 'name_en' => null],
            ['license_key' => 'b', 'sort_order' => 120, 'name_he' => 'מסחרית גדולה עם קירור והקפאה', 'name_en' => null],
            ['license_key' => 'c', 'sort_order' => 130, 'name_he' => 'משאית', 'name_en' => null],
            ['license_key' => 'c', 'sort_order' => 140, 'name_he' => 'משאית עם רמפה', 'name_en' => null],
            ['license_key' => 'c', 'sort_order' => 150, 'name_he' => 'משאית עם קירור', 'name_en' => null],
            ['license_key' => 'c', 'sort_order' => 160, 'name_he' => 'משאית עם קירור ורמפה', 'name_en' => null],
            ['license_key' => 'c', 'sort_order' => 170, 'name_he' => 'משאית עם מנוף', 'name_en' => null],
        ];
    }
}
