<?php

namespace App\Actions\VehicleTypes;

final readonly class ImportVehicleTypesResult
{
    /**
     * @param  list<string>  $skippedKeys
     */
    public function __construct(
        public int $insertedCount,
        public int $skippedCount,
        public array $skippedKeys,
    ) {}

    public function hasSkippedRecords(): bool
    {
        return $this->skippedCount > 0;
    }

    /**
     * @return list<string>
     */
    public function previewSkippedKeys(int $limit = 5): array
    {
        return array_slice($this->skippedKeys, 0, $limit);
    }

    public function remainingSkippedKeysCount(int $limit = 5): int
    {
        return max(0, count($this->skippedKeys) - $limit);
    }
}
