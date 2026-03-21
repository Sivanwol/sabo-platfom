<?php

namespace App\Actions\VehicleTypes;

use App\Models\LicenseType;
use App\Models\VehicleType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ImportVehicleTypesAction
{
    private const REQUIRED_HEADERS = [
        'license_type_key',
        'name_he',
    ];

    public function execute(UploadedFile|string $file): ImportVehicleTypesResult
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || ! is_file($path)) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.vehicle_types.import.invalid_file')],
            ]);
        }

        $rows = collect(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [])
            ->map(fn (string $line): array => str_getcsv($line));

        $header = $rows->shift();

        if (! is_array($header) || $header === []) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.vehicle_types.import.invalid_file')],
            ]);
        }

        $normalizedHeader = array_map(
            fn (mixed $value): string => $this->normalizeHeaderValue($value),
            $header,
        );

        $missingHeaders = array_values(array_diff(self::REQUIRED_HEADERS, $normalizedHeader));

        if ($missingHeaders !== []) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.vehicle_types.import.missing_headers', [
                    'headers' => implode(', ', $missingHeaders),
                ])],
            ]);
        }

        $existingNames = VehicleType::query()
            ->pluck('name_he')
            ->map(fn (mixed $name): string => trim((string) $name))
            ->filter()
            ->flip()
            ->all();
        $licenseTypeIds = LicenseType::query()
            ->pluck('id', 'key')
            ->all();

        $seenNames = [];
        $skippedCount = 0;
        $skippedNames = [];
        $insertedCount = 0;

        foreach ($rows as $index => $columns) {
            $row = array_combine($normalizedHeader, array_pad($columns, count($normalizedHeader), null));

            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.vehicle_types.import.invalid_row', [
                        'row' => $index + 2,
                    ])],
                ]);
            }

            $payload = [
                'license_type_key' => trim((string) ($row['license_type_key'] ?? '')),
                'name_he' => trim((string) ($row['name_he'] ?? '')),
                'name_en' => trim((string) ($row['name_en'] ?? '')),
            ];

            $validator = Validator::make(
                $payload,
                [
                    'license_type_key' => ['nullable', 'string', 'max:255'],
                    'name_he' => ['required', 'string', 'max:255'],
                    'name_en' => ['nullable', 'string', 'max:255'],
                ],
            );

            if ($validator->fails()) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.vehicle_types.import.invalid_row_with_reason', [
                        'row' => $index + 2,
                        'message' => $validator->errors()->first(),
                    ])],
                ]);
            }

            if ($payload['license_type_key'] !== '' && ! array_key_exists($payload['license_type_key'], $licenseTypeIds)) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.vehicle_types.import.invalid_license_type_key', [
                        'row' => $index + 2,
                        'key' => $payload['license_type_key'],
                    ])],
                ]);
            }

            $nameHe = $payload['name_he'];

            if (isset($existingNames[$nameHe]) || isset($seenNames[$nameHe])) {
                $skippedCount++;
                $skippedNames[] = $nameHe;

                continue;
            }

            VehicleType::query()->create([
                'license_type_id' => $payload['license_type_key'] !== ''
                    ? $licenseTypeIds[$payload['license_type_key']]
                    : null,
                'name_he' => $nameHe,
                'name_en' => $payload['name_en'] !== '' ? $payload['name_en'] : null,
            ]);

            $seenNames[$nameHe] = true;
            $insertedCount++;
        }

        return new ImportVehicleTypesResult(
            insertedCount: $insertedCount,
            skippedCount: $skippedCount,
            skippedKeys: array_values(array_unique($skippedNames)),
        );
    }

    private function normalizeHeaderValue(mixed $value): string
    {
        $header = trim((string) $value);

        return preg_replace('/^\xEF\xBB\xBF/', '', $header) ?? $header;
    }
}
