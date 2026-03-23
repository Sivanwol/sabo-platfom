<?php

namespace App\Actions\BusinessTypes;

final readonly class ImportBusinessTypesResult
{
    /**
     * @param  list<string>  $skippedNames
     */
    public function __construct(
        public int $insertedCount,
        public int $skippedCount,
        public array $skippedNames,
    ) {}
}
