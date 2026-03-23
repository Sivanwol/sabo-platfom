<?php

namespace App\Actions\BusinessTypes;

use App\Models\BusinessType;
use Illuminate\Database\Eloquent\Collection;

class BuildBusinessTypeCsvAction
{
    public function sample(): string
    {
        return "name\nעסק לדוגמה\n";
    }

    /**
     * @param  Collection<int, BusinessType>  $businessTypes
     */
    public function export(Collection $businessTypes): string
    {
        $rows = [['name']];

        foreach ($businessTypes as $businessType) {
            $rows[] = [$businessType->name];
        }

        return $this->stringifyRows($rows);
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
