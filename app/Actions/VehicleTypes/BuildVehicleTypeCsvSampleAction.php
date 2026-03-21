<?php

namespace App\Actions\VehicleTypes;

class BuildVehicleTypeCsvSampleAction
{
    public function build(): string
    {
        return $this->stringifyRows([
            ['license_type_key', 'name_he', 'name_en'],
            ['', 'אופניים', ''],
        ]);
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function stringifyRows(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);

        $content = stream_get_contents($handle) ?: '';

        fclose($handle);

        return $content;
    }
}
