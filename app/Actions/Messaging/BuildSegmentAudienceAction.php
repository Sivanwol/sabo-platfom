<?php

namespace App\Actions\Messaging;

use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class BuildSegmentAudienceAction
{
    /**
     * @return array{
     *     users: Collection<int, User>,
     *     eligible_count: int,
     *     matched_count: int,
     *     matched_percentage: float,
     *     breakdown: array<string, int>,
     *     eligible_breakdown: array<string, int>,
     *     filters: array<string, mixed>
     * }
     */
    public function execute(array $filters): array
    {
        $eligibleQuery = User::query()->with(['subscriptions', 'businessProfile.regions', 'deliveryProfile.regions', 'profile']);

        if (! ($filters['include_staff'] ?? false)) {
            $eligibleQuery->where('role', UserRole::User);
        }

        $matchedQuery = clone $eligibleQuery;

        $this->applyFilters($matchedQuery, $filters);

        /** @var Collection<int, User> $users */
        $users = $matchedQuery->get();
        /** @var Collection<int, User> $eligibleUsers */
        $eligibleUsers = (clone $eligibleQuery)->get();
        $eligibleCount = (clone $eligibleQuery)->count();
        $matchedCount = $users->count();

        return [
            'users' => $users,
            'eligible_count' => $eligibleCount,
            'matched_count' => $matchedCount,
            'matched_percentage' => $eligibleCount === 0 ? 0.0 : round(($matchedCount / $eligibleCount) * 100, 2),
            'breakdown' => $this->buildBreakdown($users),
            'eligible_breakdown' => $this->buildBreakdown($eligibleUsers),
            'filters' => $filters,
        ];
    }

    /**
     * @param  Collection<int, User>  $users
     * @return array<string, int>
     */
    private function buildBreakdown(Collection $users): array
    {
        return [
            'business' => $users->where('persona_type', PersonaType::Business)->count(),
            'delivery' => $users->where('persona_type', PersonaType::Delivery)->count(),
            'staff' => $users->filter(fn (User $user): bool => $user->isStaff())->count(),
        ];
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        $personaTypes = $this->normalizeFilterValues($filters['persona_types'] ?? $filters['persona_type'] ?? null);
        $statuses = $this->normalizeFilterValues($filters['statuses'] ?? $filters['status'] ?? null);
        $subscriptionStatuses = $this->normalizeFilterValues($filters['latest_subscription_statuses'] ?? $filters['latest_subscription_status'] ?? null);
        $subscriptionPlans = $this->normalizeFilterValues($filters['latest_subscription_plans'] ?? $filters['latest_subscription_plan'] ?? null);
        $cityIds = $this->normalizeFilterValues($filters['city_ids'] ?? $filters['city_id'] ?? null);
        $regionIds = $this->normalizeFilterValues($filters['region_ids'] ?? $filters['region_id'] ?? null);

        $query
            ->when(
                filled($filters['user_ids'] ?? null),
                fn (Builder $builder): Builder => $builder->whereIn('id', $filters['user_ids'])
            )
            ->when(
                $personaTypes !== [],
                fn (Builder $builder): Builder => $builder->whereIn('persona_type', $personaTypes)
            )
            ->when(
                $statuses !== [],
                fn (Builder $builder): Builder => $builder->whereIn('status', $statuses)
            )
            ->when(
                filled($filters['created_from'] ?? null),
                fn (Builder $builder): Builder => $builder->where('created_at', '>=', Carbon::parse($filters['created_from'])->startOfDay())
            )
            ->when(
                filled($filters['created_to'] ?? null),
                fn (Builder $builder): Builder => $builder->where('created_at', '<=', Carbon::parse($filters['created_to'])->endOfDay())
            );

        if ($subscriptionStatuses !== []) {
            $this->applyLatestSubscriptionFilter(
                $query,
                'status',
                $subscriptionStatuses,
            );
        }

        if ($subscriptionPlans !== []) {
            $this->applyLatestSubscriptionFilter(
                $query,
                'plan_type',
                $subscriptionPlans,
            );
        }

        if ($cityIds !== []) {
            $query->where(function (Builder $builder) use ($cityIds): void {
                $builder
                    ->whereHas('profile', fn (Builder $profile): Builder => $profile->whereIn('city_id', $cityIds))
                    ->orWhereHas('businessProfile', fn (Builder $business): Builder => $business->whereIn('cityId', $cityIds))
                    ->orWhereHas('deliveryProfile', fn (Builder $delivery): Builder => $delivery->whereIn('cityId', $cityIds));
            });
        }

        if ($regionIds !== []) {
            $query->where(function (Builder $builder) use ($regionIds): void {
                $builder
                    ->whereHas('businessProfile.regions', fn (Builder $regions): Builder => $regions->whereIn('regionId', $regionIds))
                    ->orWhereHas('deliveryProfile.regions', fn (Builder $regions): Builder => $regions->whereIn('regionId', $regionIds));
            });
        }

        foreach ($filters['advanced_filters'] ?? [] as $filter) {
            $this->applyAdvancedFilter($query, $filter);
        }
    }

    private function applyLatestSubscriptionFilter(Builder $query, string $field, string|array $value): void
    {
        $query->whereHas('subscriptions', function (Builder $builder) use ($field, $value): void {
            if (is_array($value)) {
                $builder->whereIn($field, $value);
            } else {
                $builder->where($field, $value);
            }

            $builder->whereRaw('created_at = (select max(created_at) from user_subscriptions as latest_subscriptions where latest_subscriptions.user_id = user_subscriptions.user_id)');
        });
    }

    /**
     * @param  array<string, mixed>  $filter
     */
    private function applyAdvancedFilter(Builder $query, array $filter): void
    {
        $scope = (string) ($filter['scope'] ?? '');
        $field = (string) ($filter['field'] ?? '');
        $operator = (string) ($filter['operator'] ?? 'eq');
        $value = $filter['value'] ?? null;

        $map = [
            'users' => ['status', 'created_at', 'persona_type'],
            'latest_subscription' => ['status', 'plan_type'],
            'business' => ['cityId', 'regionId'],
            'delivery' => ['cityId', 'regionId'],
        ];

        if (! in_array($field, $map[$scope] ?? [], true)) {
            return;
        }

        if ($scope === 'users') {
            $this->applyOperator($query, $field, $operator, $value);

            return;
        }

        if ($scope === 'latest_subscription') {
            $this->applyLatestSubscriptionFilter($query, $field, (string) $value);

            return;
        }

        $relation = $scope === 'business'
            ? ($field === 'regionId' ? 'businessProfile.regions' : 'businessProfile')
            : ($field === 'regionId' ? 'deliveryProfile.regions' : 'deliveryProfile');

        $query->whereHas($relation, function (Builder $builder) use ($field, $operator, $value): void {
            $this->applyOperator($builder, $field, $operator, $value);
        });
    }

    private function applyOperator(Builder $query, string $field, string $operator, mixed $value): void
    {
        match ($operator) {
            'neq' => $query->where($field, '!=', $value),
            'in' => $query->whereIn($field, is_array($value) ? $value : [$value]),
            'not_in' => $query->whereNotIn($field, is_array($value) ? $value : [$value]),
            'gte' => $query->where($field, '>=', $value),
            'lte' => $query->where($field, '<=', $value),
            'between' => is_array($value) && count($value) === 2 ? $query->whereBetween($field, [$value[0], $value[1]]) : null,
            default => $query->where($field, $value),
        };
    }

    /**
     * @return array<int, string>
     */
    private function normalizeFilterValues(mixed $value): array
    {
        if ($value === null) {
            return [];
        }

        return collect(is_array($value) ? $value : [$value])
            ->map(fn (mixed $item): string => trim((string) $item))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}
