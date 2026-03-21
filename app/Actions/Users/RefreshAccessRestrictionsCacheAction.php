<?php

namespace App\Actions\Users;

use App\Enums\RestrictionIdentifierType;
use App\Models\AccessBan;
use App\Models\AccessRestrictionCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class RefreshAccessRestrictionsCacheAction
{
    public const CACHE_KEY = 'access-restrictions.snapshot';

    /**
     * @return array{
     *     user_ids: array<string, bool>,
     *     emails: array<string, bool>,
     *     phone_numbers: array<string, bool>,
     *     ip_addresses: array<string, bool>,
     *     refreshed_at: string
     * }
     */
    public function execute(): array
    {
        $snapshot = $this->buildSnapshot();

        Cache::put(self::CACHE_KEY, $snapshot, now()->addYears(3));

        return $snapshot;
    }

    /**
     * @return array{
     *     user_ids: array<string, bool>,
     *     emails: array<string, bool>,
     *     phone_numbers: array<string, bool>,
     *     ip_addresses: array<string, bool>,
     *     refreshed_at: string
     * }
     */
    public function getSnapshot(): array
    {
        /** @var array{
         *     user_ids: array<string, bool>,
         *     emails: array<string, bool>,
         *     phone_numbers: array<string, bool>,
         *     ip_addresses: array<string, bool>,
         *     refreshed_at: string
         * } $snapshot
         */
        $snapshot = Cache::remember(
            self::CACHE_KEY,
            now()->addYears(3),
            fn (): array => $this->buildSnapshot(),
        );

        return $snapshot;
    }

    /**
     * @return array{
     *     user_ids: array<string, bool>,
     *     emails: array<string, bool>,
     *     phone_numbers: array<string, bool>,
     *     ip_addresses: array<string, bool>,
     *     refreshed_at: string
     * }
     */
    private function buildSnapshot(): array
    {
        if (Schema::hasTable('access_restriction_cases') && Schema::hasTable('access_restriction_identifiers')) {
            $restrictionCases = AccessRestrictionCase::query()
                ->with('identifiers')
                ->currentlyActive()
                ->get(['id', 'user_id']);

            return [
                'user_ids' => $restrictionCases
                    ->pluck('user_id')
                    ->filter()
                    ->mapWithKeys(fn (string $value): array => [$value => true])
                    ->all(),
                'emails' => $restrictionCases
                    ->flatMap(fn (AccessRestrictionCase $case) => $case->getIdentifiersByType(RestrictionIdentifierType::Email)->pluck('normalized_value'))
                    ->filter()
                    ->mapWithKeys(fn (string $value): array => [$value => true])
                    ->all(),
                'phone_numbers' => $restrictionCases
                    ->flatMap(fn (AccessRestrictionCase $case) => $case->getIdentifiersByType(RestrictionIdentifierType::Phone)->pluck('normalized_value'))
                    ->filter()
                    ->mapWithKeys(fn (string $value): array => [$value => true])
                    ->all(),
                'ip_addresses' => $restrictionCases
                    ->flatMap(fn (AccessRestrictionCase $case) => $case->getIdentifiersByType(RestrictionIdentifierType::Ip)->pluck('normalized_value'))
                    ->filter()
                    ->mapWithKeys(fn (string $value): array => [$value => true])
                    ->all(),
                'refreshed_at' => now()->toIso8601String(),
            ];
        }

        if (! Schema::hasTable('access_bans')) {
            return [
                'user_ids' => [],
                'emails' => [],
                'phone_numbers' => [],
                'ip_addresses' => [],
                'refreshed_at' => now()->toIso8601String(),
            ];
        }

        $bans = AccessBan::query()
            ->whereNull('revoked_at')
            ->where(function ($query) {
                $query->whereNull('starts_at')
                    ->orWhere('starts_at', '<=', now());
            })
            ->where(function ($query) {
                $query->whereNull('ends_at')
                    ->orWhere('ends_at', '>', now());
            })
            ->get([
                'user_id',
                'normalized_email',
                'normalized_phone_number',
                'ip_address',
            ]);

        return [
            'user_ids' => $bans
                ->pluck('user_id')
                ->filter()
                ->mapWithKeys(fn (string $value): array => [$value => true])
                ->all(),
            'emails' => $bans
                ->pluck('normalized_email')
                ->filter()
                ->mapWithKeys(fn (string $value): array => [$value => true])
                ->all(),
            'phone_numbers' => $bans
                ->pluck('normalized_phone_number')
                ->filter()
                ->mapWithKeys(fn (string $value): array => [$value => true])
                ->all(),
            'ip_addresses' => $bans
                ->pluck('ip_address')
                ->filter()
                ->mapWithKeys(fn (string $value): array => [$value => true])
                ->all(),
            'refreshed_at' => now()->toIso8601String(),
        ];
    }
}
