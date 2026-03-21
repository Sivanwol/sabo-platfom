<?php

namespace Database\Seeders;

use App\Models\LicenseType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class LicenseTypeSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $catalog = $this->catalog();

        foreach ($catalog as $licenseType) {
            LicenseType::query()->updateOrCreate(
                ['key' => $licenseType['key']],
                [
                    'name_he' => $licenseType['name_he'],
                    'name_en' => $licenseType['name_en'],
                ],
            );
        }

        LicenseType::query()
            ->whereNotIn('key', array_column($catalog, 'key'))
            ->delete();
    }

    /**
     * @return list<array{key: string, name_he: string, name_en: string}>
     */
    private function catalog(): array
    {
        return [
            ['key' => 'a', 'name_he' => 'רישיון A', 'name_en' => 'License A'],
            ['key' => 'b', 'name_he' => 'רישיון B', 'name_en' => 'License B'],
            ['key' => 'c', 'name_he' => 'רישיון C', 'name_en' => 'License C'],
        ];
    }
}
