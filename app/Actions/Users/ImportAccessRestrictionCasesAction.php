<?php

namespace App\Actions\Users;

use App\Enums\BanType;
use App\Enums\RestrictionType;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ImportAccessRestrictionCasesAction
{
    public function __construct(private readonly UpsertAccessRestrictionCaseAction $upsertAccessRestrictionCaseAction) {}

    /**
     * @return Collection<int, mixed>
     */
    public function execute(UploadedFile|string $file, User $actorUser): Collection
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || ! is_file($path)) {
            throw ValidationException::withMessages([
                'csv_file' => [__('backoffice.restrictions.import.invalid_file')],
            ]);
        }

        $rows = collect(file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [])
            ->map(fn (string $line): array => str_getcsv($line));

        $header = $rows->shift();

        if (! is_array($header)) {
            return collect();
        }

        return $rows->map(function (array $columns) use ($header, $actorUser) {
            $row = array_combine($header, array_pad($columns, count($header), null));

            if (! is_array($row)) {
                throw ValidationException::withMessages([
                    'csv_file' => [__('backoffice.restrictions.import.invalid_row')],
                ]);
            }

            $user = filled($row['user_id'] ?? null) ? User::query()->find($row['user_id']) : null;
            $restrictionType = RestrictionType::from((string) ($row['restriction_type'] ?? RestrictionType::Ban->value));
            $banType = filled($row['ban_type'] ?? null) ? BanType::from((string) $row['ban_type']) : null;

            return $this->upsertAccessRestrictionCaseAction->execute(
                restrictionCase: null,
                targetUser: $user,
                actorUser: $actorUser,
                restrictionType: $restrictionType,
                reason: (string) ($row['reason'] ?? ''),
                emails: $this->splitPipeValues($row['emails'] ?? null),
                phones: $this->splitPipeValues($row['phones'] ?? null),
                ips: $this->splitPipeValues($row['ips'] ?? null),
                banType: $banType,
                startsAt: filled($row['starts_at'] ?? null) ? new \DateTimeImmutable((string) $row['starts_at']) : null,
                endsAt: filled($row['ends_at'] ?? null) ? new \DateTimeImmutable((string) $row['ends_at']) : null,
            );
        });
    }

    /**
     * @return array<int, string>
     */
    private function splitPipeValues(mixed $value): array
    {
        if (! is_string($value) || blank($value)) {
            return [];
        }

        return collect(explode('|', $value))
            ->map(fn (string $item): string => trim($item))
            ->filter()
            ->values()
            ->all();
    }
}
