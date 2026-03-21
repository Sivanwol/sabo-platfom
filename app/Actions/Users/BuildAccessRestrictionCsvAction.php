<?php

namespace App\Actions\Users;

use App\Enums\RestrictionIdentifierType;
use App\Models\AccessRestrictionCase;
use Illuminate\Database\Eloquent\Collection;

class BuildAccessRestrictionCsvAction
{
    /**
     * @param  Collection<int, AccessRestrictionCase>  $restrictionCases
     */
    public function export(Collection $restrictionCases): string
    {
        $rows = [
            ['user_id', 'restriction_type', 'ban_type', 'reason', 'starts_at', 'ends_at', 'emails', 'phones', 'ips'],
        ];

        foreach ($restrictionCases as $restrictionCase) {
            $rows[] = [
                $restrictionCase->user_id,
                $restrictionCase->restriction_type?->value,
                $restrictionCase->ban_type?->value,
                $restrictionCase->reason,
                $restrictionCase->starts_at?->toAtomString(),
                $restrictionCase->ends_at?->toAtomString(),
                $restrictionCase->getIdentifiersByType(RestrictionIdentifierType::Email)->pluck('display_value')->implode('|'),
                $restrictionCase->getIdentifiersByType(RestrictionIdentifierType::Phone)->pluck('display_value')->implode('|'),
                $restrictionCase->getIdentifiersByType(RestrictionIdentifierType::Ip)->pluck('display_value')->implode('|'),
            ];
        }

        return $this->stringifyRows($rows);
    }

    public function template(): string
    {
        return $this->stringifyRows([
            ['user_id', 'restriction_type', 'ban_type', 'reason', 'starts_at', 'ends_at', 'emails', 'phones', 'ips'],
            ['', 'ban', 'temporary', 'Demo reason', now()->toAtomString(), now()->addYears(3)->toAtomString(), 'blocked@example.com|blocked2@example.com', '0501234567', '192.168.1.12'],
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
