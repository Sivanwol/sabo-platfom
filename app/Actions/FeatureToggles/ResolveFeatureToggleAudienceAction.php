<?php

namespace App\Actions\FeatureToggles;

use App\Enums\FeatureAudiencePreset;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class ResolveFeatureToggleAudienceAction
{
    /**
     * @param  array<string, mixed>  $definition
     * @return array{
     *     users: Collection<int, User>,
     *     eligible_count: int,
     *     matched_count: int,
     *     matched_percentage: float,
     *     breakdown: array<string, int>,
     *     eligible_breakdown: array<string, int>,
     *     filters: array<string, mixed>,
     *     is_global: bool,
     *     explicit_user_ids: array<int, string>,
     *     csv_emails: array<int, string>,
     *     csv_matched_users_count: int
     * }
     */
    public function __invoke(array $definition): array
    {
        /** @var Collection<int, User> $eligibleUsers */
        $eligibleUsers = User::query()
            ->with('subscriptions')
            ->get();
        $selectedUserIds = $this->normalizeStringList($definition['selected_user_ids'] ?? []);
        $csvEmails = $this->normalizeEmails($definition['csv_emails'] ?? []);
        $roles = $this->normalizeStringList($definition['roles'] ?? []);
        $statuses = $this->normalizeStringList($definition['statuses'] ?? []);
        $advancedFilters = $this->normalizeAdvancedFilters($definition['advanced_filters'] ?? []);
        $hasSources = $this->hasSourceSelection($definition, $selectedUserIds, $csvEmails);
        $hasNarrowingFilters = $roles !== [] || $statuses !== [] || $advancedFilters !== [];
        $isGlobal = ! $hasSources && ! $hasNarrowingFilters;

        /** @var Collection<int, User> $users */
        $users = $isGlobal
            ? $eligibleUsers
            : $this->resolveBaseAudience($eligibleUsers, $definition, $selectedUserIds, $csvEmails, $hasSources)
                ->unique(fn (User $user): string => (string) $user->getKey())
                ->values();

        if ($roles !== []) {
            $users = $users
                ->filter(fn (User $user): bool => in_array($user->role?->value, $roles, true))
                ->values();
        }

        if ($statuses !== []) {
            $users = $users
                ->filter(fn (User $user): bool => in_array($user->status?->value, $statuses, true))
                ->values();
        }

        if ($advancedFilters !== []) {
            $users = $this->applyAdvancedWorkflow($users, $advancedFilters);
        }

        $eligibleCount = $eligibleUsers->count();
        $matchedCount = $users->count();
        $eligibleBreakdown = $this->buildBreakdown($eligibleUsers);
        $breakdown = $this->buildBreakdown($users);

        return [
            'users' => $users,
            'eligible_count' => $eligibleCount,
            'matched_count' => $matchedCount,
            'matched_percentage' => (float) ($eligibleCount === 0 ? 0.0 : round(($matchedCount / $eligibleCount) * 100, 2)),
            'breakdown' => $breakdown,
            'eligible_breakdown' => $eligibleBreakdown,
            'filters' => [
                'roles' => $roles,
                'statuses' => $statuses,
                'advanced_filters' => $advancedFilters,
            ],
            'is_global' => $isGlobal,
            'explicit_user_ids' => $selectedUserIds,
            'csv_emails' => $csvEmails,
            'csv_matched_users_count' => $users
                ->filter(fn (User $user): bool => in_array(Str::lower((string) $user->normalized_email), $csvEmails, true))
                ->count(),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function normalizeStringList(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    private function normalizeEmails(mixed $value): array
    {
        return collect(is_array($value) ? $value : [$value])
            ->map(fn (mixed $item): string => str((string) $item)->lower()->trim()->value())
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $definition
     * @param  array<int, string>  $selectedUserIds
     * @param  array<int, string>  $csvEmails
     * @return Collection<int, User>
     */
    private function resolveBaseAudience(Collection $eligibleUsers, array $definition, array $selectedUserIds, array $csvEmails, bool $hasSources): Collection
    {
        if (! $hasSources) {
            return $eligibleUsers;
        }

        $presets = $this->normalizeStringList($definition['audience_presets'] ?? []);
        $selectedUsers = $selectedUserIds === []
            ? new Collection
            : $eligibleUsers->whereIn('id', $selectedUserIds)->values();
        $csvUsers = $csvEmails === []
            ? new Collection
            : $eligibleUsers
                ->filter(fn (User $user): bool => in_array(Str::lower((string) $user->normalized_email), $csvEmails, true))
                ->values();

        return $eligibleUsers
            ->filter(fn (User $user): bool => $this->userMatchesPresets($user, $presets))
            ->concat($selectedUsers)
            ->concat($csvUsers)
            ->values();
    }

    /**
     * @param  array<int, string>  $presets
     */
    private function userMatchesPresets(User $user, array $presets): bool
    {
        if ($presets === []) {
            return false;
        }

        foreach ($presets as $preset) {
            if (match ($preset) {
                FeatureAudiencePreset::AllUsers->value => true,
                FeatureAudiencePreset::AllStaffUsers->value => $user->isStaff(),
                FeatureAudiencePreset::BusinessUsers->value => $user->persona_type?->value === 'business',
                FeatureAudiencePreset::DeliveryUsers->value => $user->persona_type?->value === 'delivery',
                FeatureAudiencePreset::NonStaffUsers->value => ! $user->isStaff(),
                default => false,
            }) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $filters
     * @return Collection<int, User>
     */
    private function applyAdvancedWorkflow(Collection $users, array $filters): Collection
    {
        $current = $users;

        foreach ($filters as $filter) {
            $logic = Str::upper((string) ($filter['logic'] ?? 'AND'));
            $matched = $users
                ->filter(fn (User $user): bool => $this->userMatchesAdvancedFilter($user, $filter))
                ->values();

            $current = match ($logic) {
                'OR' => $current->concat($matched)->unique('id')->values(),
                'NOT' => $current->reject(fn (User $user): bool => $matched->contains('id', $user->getKey()))->values(),
                'NOR' => $users
                    ->reject(fn (User $user): bool => $current->contains('id', $user->getKey()) || $matched->contains('id', $user->getKey()))
                    ->values(),
                'XOR' => $users
                    ->filter(fn (User $user): bool => $current->contains('id', $user->getKey()) xor $matched->contains('id', $user->getKey()))
                    ->values(),
                default => $current->filter(fn (User $user): bool => $matched->contains('id', $user->getKey()))->values(),
            };
        }

        return $current->values();
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function userMatchesAdvancedFilter(User $user, array $filter): bool
    {
        $scope = (string) ($filter['scope'] ?? 'users');
        $field = (string) ($filter['field'] ?? '');
        $operator = (string) ($filter['operator'] ?? 'eq');
        $value = $this->normalizeAdvancedFilterValue($filter['value'] ?? null);

        if ($scope !== 'users') {
            return false;
        }

        $resolvedValue = match ($field) {
            'role' => $user->role?->value,
            'status' => $user->status?->value,
            'persona_type' => $user->persona_type?->value,
            'email', 'normalized_email' => Str::lower((string) $user->normalized_email),
            'name' => $user->name,
            'is_staff' => $user->isStaff() ? '1' : '0',
            'email_verified_at' => $user->email_verified_at !== null ? '1' : '0',
            'phone_verified_at' => $user->phone_verified_at !== null ? '1' : '0',
            'latest_subscription_status' => Str::upper((string) ($user->getLatestSubscriptionRecord()?->status?->value ?? '')),
            'created_at' => $user->created_at?->toIso8601String(),
            default => data_get($user, $field),
        };

        return $this->compareAdvancedFilter($resolvedValue, $operator, $value);
    }

    private function normalizeAdvancedFilterValue(mixed $value): mixed
    {
        if (is_string($value) && in_array(Str::lower(trim($value)), ['true', 'yes', '1', 'false', 'no', '0'], true)) {
            return in_array(Str::lower(trim($value)), ['true', 'yes', '1'], true) ? '1' : '0';
        }

        if (is_string($value) && str_contains($value, ',')) {
            return collect(explode(',', $value))
                ->map(fn (string $item): string => trim($item))
                ->filter()
                ->values()
                ->all();
        }

        return $value;
    }

    private function compareAdvancedFilter(mixed $resolvedValue, string $operator, mixed $value): bool
    {
        return match ($operator) {
            'neq' => $resolvedValue != $value,
            'in' => in_array((string) $resolvedValue, collect(is_array($value) ? $value : [$value])->map(fn (mixed $item): string => (string) $item)->all(), true),
            'not_in' => ! in_array((string) $resolvedValue, collect(is_array($value) ? $value : [$value])->map(fn (mixed $item): string => (string) $item)->all(), true),
            'contains' => str_contains(Str::lower((string) $resolvedValue), Str::lower((string) $value)),
            'gte' => (string) $resolvedValue >= (string) $value,
            'lte' => (string) $resolvedValue <= (string) $value,
            'gt' => (string) $resolvedValue > (string) $value,
            'lt' => (string) $resolvedValue < (string) $value,
            'between' => is_array($value) && count($value) === 2
                ? (string) $resolvedValue >= (string) $value[0] && (string) $resolvedValue <= (string) $value[1]
                : false,
            default => $resolvedValue == $value,
        };
    }

    /**
     * @param  array<int, array<string, mixed>>|mixed  $filters
     * @return array<int, array<string, mixed>>
     */
    private function normalizeAdvancedFilters(mixed $filters): array
    {
        return collect(is_array($filters) ? $filters : [])
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->map(function (array $filter): array {
                return [
                    'logic' => Str::upper((string) ($filter['logic'] ?? 'AND')),
                    'scope' => (string) ($filter['scope'] ?? 'users'),
                    'field' => (string) ($filter['field'] ?? ''),
                    'operator' => (string) ($filter['operator'] ?? 'eq'),
                    'value' => $filter['value'] ?? null,
                ];
            })
            ->filter(fn (array $filter): bool => filled($filter['field']) && filled($filter['value']))
            ->values()
            ->all();
    }

    private function hasSourceSelection(array $definition, array $selectedUserIds, array $csvEmails): bool
    {
        return $this->normalizeStringList($definition['audience_presets'] ?? []) !== []
            || $selectedUserIds !== []
            || $csvEmails !== [];
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array<string, int>
     */
    private function buildBreakdown(Collection $users): array
    {
        return [
            'business' => $users->where('persona_type.value', 'business')->count(),
            'delivery' => $users->where('persona_type.value', 'delivery')->count(),
            'staff' => $users->filter(fn (User $user): bool => $user->isStaff())->count(),
        ];
    }
}
