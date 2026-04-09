<?php

namespace App\Support\FeatureToggles;

use App\Enums\FeatureAudiencePreset;
use App\Enums\SubscriptionStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\FeatureToggle;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class BuildFeatureTogglePreviewPayload
{
    /**
     * @param  array<string, mixed>  $preview
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    public function fromFormPreview(array $preview, array $state, string $status = 'ready', ?string $error = null): array
    {
        $conditions = [
            'audience_presets' => $state['audience_presets'] ?? [],
            'advanced_filters' => $state['advanced_filters'] ?? [],
            'roles' => $state['roles'] ?? [],
            'statuses' => $state['statuses'] ?? [],
            'selected_user_ids' => $state['selected_user_ids'] ?? [],
            'existing_csv_emails' => $state['existing_csv_emails'] ?? [],
            'workflow_graph' => $state['workflow_graph'] ?? [],
        ];

        return $this->buildPayload(
            key: (string) ($state['key'] ?? ''),
            description: filled($state['description'] ?? null) ? (string) $state['description'] : null,
            preview: $preview,
            conditions: $conditions,
            status: $status,
            error: $error,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function fromRecord(FeatureToggle $record): array
    {
        $conditions = $record->conditions ?? [];
        $snapshot = data_get($conditions, 'snapshot', []);

        return $this->buildPayload(
            key: (string) $record->key,
            description: filled($record->description) ? (string) $record->description : null,
            preview: is_array($snapshot) ? $snapshot : [],
            conditions: $conditions,
            status: 'ready',
            error: null,
        );
    }

    /**
     * @param  array<string, mixed>  $preview
     * @param  array<string, mixed>  $conditions
     * @return array<string, mixed>
     */
    private function buildPayload(string $key, ?string $description, array $preview, array $conditions, string $status, ?string $error): array
    {
        $eligibleCount = max((int) ($preview['eligible_count'] ?? 0), 0);
        $matchedCount = max((int) ($preview['matched_count'] ?? 0), 0);
        $matchedPercentage = (float) ($preview['matched_percentage'] ?? 0.0);
        $breakdown = is_array($preview['breakdown'] ?? null) ? $preview['breakdown'] : [];
        $eligibleBreakdown = is_array($preview['eligible_breakdown'] ?? null) ? $preview['eligible_breakdown'] : [];
        $businessCount = max((int) ($breakdown['business'] ?? 0), 0);
        $deliveryCount = max((int) ($breakdown['delivery'] ?? 0), 0);
        $staffCount = max((int) ($breakdown['staff'] ?? 0), 0);
        $unmatchedCount = max($eligibleCount - $matchedCount, 0);
        $audiencePresets = $this->mapPresetLabels($conditions['audience_presets'] ?? []);
        $roles = $this->mapTranslatedList($conditions['roles'] ?? [], 'backoffice.roles.');
        $statuses = $this->mapTranslatedList($conditions['statuses'] ?? [], 'backoffice.statuses.');
        $explicitUsersCount = count($conditions['selected_user_ids'] ?? $preview['explicit_user_ids'] ?? []);
        $csvMatchedUsersCount = (int) ($preview['csv_matched_users_count'] ?? 0);
        $existingCsvCount = count($conditions['existing_csv_emails'] ?? $preview['csv_emails'] ?? []);
        $advancedFilters = collect($conditions['advanced_filters'] ?? [])
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values();

        [$graphNodes, $graphEdges, $groupPositions] = $this->buildGraph(
            audiencePresets: $audiencePresets,
            explicitUsersCount: $explicitUsersCount,
            existingCsvCount: $existingCsvCount,
            advancedFilters: $advancedFilters,
            workflowGraph: is_array($conditions['workflow_graph'] ?? null) ? $conditions['workflow_graph'] : [],
        );

        $selectedGroupId = $this->resolveSelectedGroupId(
            is_array($conditions['workflow_graph'] ?? null) ? $conditions['workflow_graph'] : [],
            $advancedFilters->count(),
        );

        return [
            'key' => $key,
            'description' => $description,
            'status' => $status,
            'error' => $error,
            'audience' => [
                'eligibleCount' => $eligibleCount,
                'matchedCount' => $matchedCount,
                'matchedPercentage' => $matchedPercentage,
                'isGlobal' => (bool) ($preview['is_global'] ?? false),
                'segments' => [
                    [
                        'key' => 'business',
                        'label' => 'עסקי',
                        'count' => $businessCount,
                    ],
                    [
                        'key' => 'delivery',
                        'label' => 'שליח',
                        'count' => $deliveryCount,
                    ],
                    [
                        'key' => 'staff',
                        'label' => 'צוות',
                        'count' => $staffCount,
                    ],
                    [
                        'key' => 'unmatched',
                        'label' => 'לא תואמים',
                        'count' => $unmatchedCount,
                    ],
                ],
                'breakdownRows' => [
                    [
                        'label' => 'עסקי',
                        'value' => sprintf('%d / %d', $businessCount, (int) ($eligibleBreakdown['business'] ?? 0)),
                    ],
                    [
                        'label' => 'שליח',
                        'value' => sprintf('%d / %d', $deliveryCount, (int) ($eligibleBreakdown['delivery'] ?? 0)),
                    ],
                    [
                        'label' => 'צוות',
                        'value' => sprintf('%d / %d', $staffCount, (int) ($eligibleBreakdown['staff'] ?? 0)),
                    ],
                    [
                        'label' => 'מצב גלובלי',
                        'value' => (bool) ($preview['is_global'] ?? false) ? 'כן' : 'לא',
                    ],
                ],
            ],
            'metrics' => [
                [
                    'label' => 'קבוצות בסיס',
                    'value' => (string) max($audiencePresets->count(), 1),
                ],
                [
                    'label' => 'משתמשים מפורשים',
                    'value' => (string) $explicitUsersCount,
                ],
                [
                    'label' => 'CSV',
                    'value' => sprintf('%d / %d', $csvMatchedUsersCount, $existingCsvCount),
                ],
            ],
            'graph' => [
                'status' => $status,
                'headline' => sprintf('Workflow עם %d תנאים מתוך 5', $advancedFilters->count()),
                'summary' => $this->buildGraphSummary($audiencePresets, $explicitUsersCount, $existingCsvCount, $advancedFilters->count()),
                'hint' => 'Zoom: גלגלת או +/- | Fit: F | Reset: 0',
                'conditionCount' => $advancedFilters->count(),
                'maxConditionCount' => 5,
                'nodeCount' => count($graphNodes),
                'startNodeId' => 'start-node',
                'endNodeId' => 'end-node',
                'viewport' => [
                    'x' => (float) data_get($conditions, 'workflow_graph.viewport.x', 0),
                    'y' => (float) data_get($conditions, 'workflow_graph.viewport.y', 0),
                    'zoom' => (float) data_get($conditions, 'workflow_graph.viewport.zoom', 1),
                ],
                'selectedGroupId' => $selectedGroupId,
                'groupPositions' => $groupPositions,
                'nodes' => $graphNodes,
                'edges' => $graphEdges,
                'validationIssues' => [],
            ],
            'details' => [
                'rules' => [
                    [
                        'label' => 'קבוצות בסיס',
                        'value' => $audiencePresets->implode(', ') ?: 'כל המשתמשים',
                    ],
                    [
                        'label' => 'משתמשים מפורשים',
                        'value' => $explicitUsersCount > 0 ? $explicitUsersCount.' נבחרו ידנית' : 'ללא',
                    ],
                    [
                        'label' => 'מסננים מתקדמים',
                        'value' => $advancedFilters->isNotEmpty() ? 'כולל '.$advancedFilters->count().' תנאים' : 'ללא',
                    ],
                    [
                        'label' => 'רולים / סטטוסים legacy',
                        'value' => collect([$roles->implode(', '), $statuses->implode(', ')])
                            ->filter()
                            ->implode(' | ') ?: 'ללא',
                    ],
                ],
            ],
        ];
    }

    /**
     * @param  Collection<int, string>  $audiencePresets
     * @param  Collection<int, array<string, mixed>>  $advancedFilters
     * @param  array<string, mixed>  $workflowGraph
     * @return array{0: array<int, array<string, mixed>>, 1: array<int, array<string, mixed>>, 2: array<string, array{x: float, y: float}>}
     */
    private function buildGraph(
        Collection $audiencePresets,
        int $explicitUsersCount,
        int $existingCsvCount,
        Collection $advancedFilters,
        array $workflowGraph,
    ): array {
        unset($audiencePresets, $explicitUsersCount, $existingCsvCount);

        $nodes = [];
        $edges = [];
        $groupPositions = [];
        $startX = 120;
        $chainY = 214;
        $startWidth = 164;
        $startHeight = 88;
        $groupGap = 220;
        $groupPaddingX = 34;
        $groupPaddingY = 26;
        $nodeGap = 30;
        $sourceWidth = 244;
        $operatorWidth = 188;
        $valueWidth = 244;
        $nodeHeight = 132;
        $groupWidth = ($groupPaddingX * 2) + $sourceWidth + $nodeGap + $operatorWidth + $nodeGap + $valueWidth;
        $groupHeight = ($groupPaddingY * 2) + $nodeHeight;
        $groupTop = $chainY - (int) round($groupHeight / 2);

        $nodes[] = [
            'id' => 'start-node',
            'type' => 'start',
            'tone' => 'start',
            'title' => 'Start',
            'subtitle' => 'תחילת המסע',
            'description' => '',
            'badges' => [],
            'summary' => [],
            'x' => $startX,
            'y' => $chainY - (int) round($startHeight / 2),
        ];

        $previousGroupId = null;
        $lastGroupX = $startX + $startWidth;

        foreach ($advancedFilters as $index => $filter) {
            $group = $index + 1;
            $groupId = 'condition-'.$group;
            $defaultX = $startX + $startWidth + 120 + ($index * ($groupWidth + $groupGap));
            $groupPosition = [
                'x' => (float) data_get($workflowGraph, 'group_positions.'.$groupId.'.x', $defaultX),
                'y' => (float) data_get($workflowGraph, 'group_positions.'.$groupId.'.y', $groupTop),
            ];
            $groupPositions[$groupId] = $groupPosition;

            $sourceNodeId = $groupId.'-source';
            $logicNodeId = $groupId.'-operator';
            $valueNodeId = 'condition-'.$group.'-value';
            $field = (string) ($filter['field'] ?? '');
            $logic = Str::upper((string) ($filter['logic'] ?? 'AND'));
            $operator = (string) ($filter['operator'] ?? 'eq');
            $value = $this->formatWorkflowValue($field, $filter['value'] ?? null);

            $nodes[] = [
                'id' => $sourceNodeId,
                'type' => 'condition_source',
                'tone' => 'source',
                'title' => 'Source',
                'subtitle' => $this->translateWorkflowField($field),
                'description' => '',
                'badges' => [],
                'summary' => [],
                'x' => $groupPosition['x'] + $groupPaddingX,
                'y' => $groupPosition['y'] + $groupPaddingY,
                'groupId' => $groupId,
                'filterIndex' => $index,
            ];
            $nodes[] = [
                'id' => $logicNodeId,
                'type' => 'condition_operator',
                'tone' => 'operator',
                'connector' => $logic,
                'title' => 'Operator',
                'subtitle' => $logic,
                'description' => '',
                'badges' => [],
                'summary' => [],
                'x' => $groupPosition['x'] + $groupPaddingX + $sourceWidth + $nodeGap,
                'y' => $groupPosition['y'] + $groupPaddingY,
                'groupId' => $groupId,
                'filterIndex' => $index,
            ];
            $nodes[] = [
                'id' => $valueNodeId,
                'type' => 'condition_value',
                'tone' => 'value',
                'title' => 'Value',
                'subtitle' => $this->translateWorkflowOperator($operator).' '.$value,
                'description' => '',
                'badges' => [],
                'summary' => [],
                'x' => $groupPosition['x'] + $groupPaddingX + $sourceWidth + $nodeGap + $operatorWidth + $nodeGap,
                'y' => $groupPosition['y'] + $groupPaddingY,
                'groupId' => $groupId,
                'filterIndex' => $index,
            ];

            $edges[] = [
                'id' => ($previousGroupId ?? 'start-node').'-'.$groupId,
                'from' => $previousGroupId ?? 'start-node',
                'to' => $groupId,
                'tone' => 'chain',
            ];
            $edges[] = [
                'id' => $sourceNodeId.'-'.$logicNodeId,
                'from' => $sourceNodeId,
                'to' => $logicNodeId,
                'tone' => 'chain',
            ];
            $edges[] = [
                'id' => $logicNodeId.'-'.$valueNodeId,
                'from' => $logicNodeId,
                'to' => $valueNodeId,
                'tone' => 'chain',
            ];

            $previousGroupId = $groupId;
            $lastGroupX = $groupPosition['x'] + $groupWidth;
        }

        $nodes[] = [
            'id' => 'end-node',
            'type' => 'end',
            'tone' => 'end',
            'title' => 'End',
            'subtitle' => 'סוף המסע',
            'description' => '',
            'badges' => [],
            'summary' => [],
            'x' => $advancedFilters->isEmpty() ? $startX + 440 : $lastGroupX + 188,
            'y' => $chainY - (int) round($startHeight / 2),
        ];

        $edges[] = [
            'id' => ($previousGroupId ?? 'start-node').'-end-node',
            'from' => $previousGroupId ?? 'start-node',
            'to' => 'end-node',
            'tone' => 'chain',
        ];

        return [$nodes, $edges, $groupPositions];
    }

    private function buildGraphSummary(Collection $audiencePresets, int $explicitUsersCount, int $existingCsvCount, int $advancedFilterCount): string
    {
        $parts = [
            $audiencePresets->isNotEmpty() ? $audiencePresets->implode(', ') : 'קהל בסיס כללי',
            $explicitUsersCount > 0 ? $explicitUsersCount.' משתמשים מפורשים' : null,
            $existingCsvCount > 0 ? $existingCsvCount.' כתובות מ-CSV' : null,
            $advancedFilterCount > 0 ? $advancedFilterCount.' תנאי access' : 'ללא תנאים מתקדמים',
        ];

        return collect($parts)->filter()->implode(' · ');
    }

    /**
     * @return Collection<int, string>
     */
    private function mapPresetLabels(mixed $presets): Collection
    {
        return collect(is_array($presets) ? $presets : [$presets])
            ->map(function (mixed $preset): string {
                $presetValue = trim((string) $preset);

                return FeatureAudiencePreset::tryFrom($presetValue)?->label()
                    ?? __('backoffice.feature_toggles.presets.'.$presetValue);
            })
            ->filter()
            ->values();
    }

    /**
     * @return Collection<int, string>
     */
    private function mapTranslatedList(mixed $values, string $translationPrefix): Collection
    {
        return collect(is_array($values) ? $values : [$values])
            ->map(fn (mixed $value): string => __($translationPrefix.trim((string) $value)))
            ->filter()
            ->values();
    }

    private function buildWorkflowCardLabel(string $logic, string $field, string $operator, string $value): string
    {
        return sprintf(
            '%s %s %s %s',
            $this->translateWorkflowLogic($logic),
            $this->translateWorkflowField($field),
            $this->translateWorkflowOperator($operator),
            $value,
        );
    }

    /**
     * @param  array<string, mixed>  $workflowGraph
     */
    private function resolveSelectedGroupId(array $workflowGraph, int $filterCount): ?string
    {
        $selectedGroupId = data_get($workflowGraph, 'selected_group_id');

        if (is_string($selectedGroupId) && $selectedGroupId !== '') {
            return $selectedGroupId;
        }

        $legacySelectedNodeId = (string) data_get($workflowGraph, 'selected_node_id', '');

        if (preg_match('/^(condition-\d+)-/', $legacySelectedNodeId, $matches) === 1) {
            return $matches[1];
        }

        if ($filterCount === 0) {
            return null;
        }

        return 'condition-1';
    }

    private function translateWorkflowField(string $field): string
    {
        return match ($field) {
            'role' => 'Role',
            'status' => 'Status',
            'persona_type' => 'Persona Type',
            'is_staff' => 'Staff / Non-staff',
            'email_verified_at' => 'Email Verified',
            'phone_verified_at' => 'Phone Verified',
            'latest_subscription_status' => 'Latest Subscription Status',
            'email', 'normalized_email' => 'Email',
            'name' => 'Name',
            default => $field !== '' ? Str::headline(str_replace('_', ' ', $field)) : 'Field',
        };
    }

    private function translateWorkflowScope(string $scope): string
    {
        return match ($scope) {
            'subscriptions' => 'latest subscription',
            default => 'users',
        };
    }

    private function translateWorkflowLogic(string $logic): string
    {
        return match ($logic) {
            'OR' => 'או',
            'NOT' => 'לא',
            'NOR' => 'לא וגם לא',
            'XOR' => 'או בלעדי',
            default => 'וגם',
        };
    }

    private function translateWorkflowOperator(string $operator): string
    {
        return match ($operator) {
            'neq' => 'אינו שווה',
            'in' => 'בתוך',
            'not_in' => 'לא בתוך',
            'contains' => 'מכיל',
            'gte' => 'גדול או שווה',
            'lte' => 'קטן או שווה',
            'gt' => 'גדול מ',
            'lt' => 'קטן מ',
            'between' => 'בין',
            default => '=',
        };
    }

    private function formatWorkflowValue(string $field, mixed $value): string
    {
        $segments = collect(preg_split('/[\s,\/|]+/', trim((string) $value)) ?: [])
            ->filter()
            ->values();

        if ($segments->isEmpty()) {
            return 'ללא ערך';
        }

        return match ($field) {
            'role' => $segments
                ->map(fn (string $segment): string => UserRole::tryFrom($segment) !== null ? __('backoffice.roles.'.$segment) : $segment)
                ->implode(', '),
            'status' => $segments
                ->map(fn (string $segment): string => UserStatus::tryFrom($segment) !== null ? __('backoffice.statuses.'.$segment) : $segment)
                ->implode(', '),
            'latest_subscription_status' => $segments
                ->map(fn (string $segment): string => SubscriptionStatus::tryFrom(Str::upper($segment)) !== null
                    ? __('backoffice.users.subscription_statuses.'.Str::lower($segment))
                    : $segment)
                ->implode(', '),
            'is_staff', 'email_verified_at', 'phone_verified_at' => $segments
                ->map(fn (string $segment): string => in_array(Str::lower($segment), ['1', 'true', 'yes'], true) ? 'כן' : 'לא')
                ->implode(', '),
            default => $segments->implode(', '),
        };
    }
}
