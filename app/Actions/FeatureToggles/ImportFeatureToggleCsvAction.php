<?php

namespace App\Actions\FeatureToggles;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ImportFeatureToggleCsvAction
{
    /**
     * @return array<int, string>
     */
    public function __invoke(TemporaryUploadedFile|UploadedFile|string|null $file): array
    {
        if ($file === null) {
            return [];
        }

        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || ! is_file($path)) {
            throw ValidationException::withMessages([
                'csv_file' => ['יש להעלות קובץ CSV תקין.'],
            ]);
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'csv_file' => ['לא ניתן לקרוא את קובץ ה־CSV.'],
            ]);
        }

        $header = fgetcsv($handle);

        if (! is_array($header) || collect($header)->map(fn (?string $value): string => Str::lower(trim((string) $value)))->values()->all() !== ['email']) {
            fclose($handle);

            throw ValidationException::withMessages([
                'csv_file' => ['קובץ ה־CSV חייב להכיל כותרת אחת בלבד בשם email.'],
            ]);
        }

        $emails = [];
        $line = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            $email = Str::lower(trim((string) ($row[0] ?? '')));

            if ($email === '') {
                continue;
            }

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                fclose($handle);

                throw ValidationException::withMessages([
                    'csv_file' => ["האימייל בשורה {$line} אינו תקין."],
                ]);
            }

            $emails[] = $email;
        }

        fclose($handle);

        return collect($emails)->unique()->values()->all();
    }
}
