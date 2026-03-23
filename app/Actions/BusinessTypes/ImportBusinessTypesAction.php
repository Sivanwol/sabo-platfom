<?php

namespace App\Actions\BusinessTypes;

use App\Models\BusinessType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportBusinessTypesAction
{
    public function execute(UploadedFile|string $file): ImportBusinessTypesResult
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || ! is_file($path)) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.business_types.import.invalid_file')],
            ]);
        }

        $rows = collect(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [])
            ->map(fn (string $line): array => str_getcsv($line));

        $header = $rows->shift();

        if (! is_array($header) || $header === []) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.business_types.import.invalid_file')],
            ]);
        }

        $normalizedHeader = array_map(
            fn (mixed $value): string => $this->normalizeHeaderValue($value),
            $header,
        );

        if ($normalizedHeader !== ['name']) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.business_types.import.missing_headers')],
            ]);
        }

        $existingNames = BusinessType::query()
            ->pluck('name')
            ->map(fn (mixed $name): string => trim((string) $name))
            ->filter()
            ->flip()
            ->all();

        $seenNames = [];
        $skippedNames = [];
        $insertedCount = 0;

        foreach ($rows as $index => $columns) {
            $row = array_combine($normalizedHeader, array_pad($columns, count($normalizedHeader), null));

            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.business_types.import.invalid_row', ['row' => $index + 2])],
                ]);
            }

            $payload = [
                'name' => trim((string) ($row['name'] ?? '')),
            ];

            $validator = Validator::make($payload, [
                'name' => ['required', 'string', 'max:255'],
            ]);

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.business_types.import.invalid_row', ['row' => $index + 2])],
                ]);
            }

            if (isset($existingNames[$payload['name']]) || isset($seenNames[$payload['name']])) {
                $skippedNames[] = $payload['name'];

                continue;
            }

            BusinessType::query()->create([
                'name' => $payload['name'],
            ]);

            $seenNames[$payload['name']] = true;
            $insertedCount++;
        }

        return new ImportBusinessTypesResult(
            insertedCount: $insertedCount,
            skippedCount: count($skippedNames),
            skippedNames: array_values(array_unique($skippedNames)),
        );
    }

    private function normalizeHeaderValue(mixed $value): string
    {
        $header = trim((string) $value);

        return preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
    }
}
