<?php

namespace App\Filament\Resources\FeatureToggleResource\Pages\Concerns;

use App\Actions\FeatureToggles\ImportFeatureToggleCsvAction;
use App\Actions\FeatureToggles\ResolveFeatureToggleAudienceAction;
use App\Enums\FeatureAudiencePreset;
use App\Enums\FeatureTargetScope;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\FeatureToggle;
use App\Models\User;
use App\Support\FeatureToggles\BuildFeatureTogglePreviewPayload;
use Filament\Actions\Action;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

trait InteractsWithFeatureToggleAudience
{
    public string $featureToggleWizardStep = 'feature-toggle-review';

    public string $selectedFeatureToggleUserNameFilter = '';

    public string $selectedFeatureToggleUserEmailFilter = '';

    public string $selectedFeatureToggleUserRoleFilter = '';

    public string $selectedFeatureToggleUserStatusFilter = '';

    public int $selectedFeatureToggleUserPage = 1;

    public int $selectedFeatureToggleUserPerPage = 20;

    public bool $selectedFeatureToggleUsersOnly = false;

    public ?int $activeFeatureToggleWorkflowCard = null;

    /**
     * @var array<string, mixed>
     */
    public array $featureTogglePreviewPayload = [];

    /**
     * @var array<string, mixed>
     */
    public array $lastSuccessfulFeatureTogglePreviewPayload = [];

    /**
     * @var array<string, mixed>
     */
    public array $lastSuccessfulFeatureToggleAudiencePreview = [];

    public string $featureTogglePreviewStatus = 'idle';

    public ?string $featureTogglePreviewError = null;

    public bool $featureToggleValidationModalOpen = false;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $featureToggleValidationIssues = [];

    /**
     * @return array<string, mixed>
     */
    public function getAudiencePreview(): array
    {
        return $this->lastSuccessfulFeatureToggleAudiencePreview !== []
            ? $this->lastSuccessfulFeatureToggleAudiencePreview
            : $this->emptyFeatureToggleAudiencePreview($this->featureTogglePreviewError);
    }

    public function updatedData(mixed $value, ?string $key = null): void
    {
        unset($value);

        $this->syncActiveFeatureToggleWorkflowCard($key);
        $this->refreshFeatureTogglePreviewState();
    }

    public function initializeFeatureToggleAudienceExperience(): void
    {
        if (! is_array(data_get($this, 'data.workflow_graph.group_positions'))) {
            data_set($this, 'data.workflow_graph.group_positions', []);
        }

        if (blank(data_get($this, 'data.workflow_graph.viewport'))) {
            data_set($this, 'data.workflow_graph.viewport', [
                'x' => 0,
                'y' => 0,
                'zoom' => 1,
            ]);
        }

        $this->syncActiveFeatureToggleWorkflowCard();
        $this->refreshFeatureTogglePreviewState();
    }

    /**
     * @return array<string, mixed>
     */
    public function getFeatureTogglePreviewPayload(): array
    {
        return $this->featureTogglePreviewPayload !== []
            ? $this->featureTogglePreviewPayload
            : $this->buildDefaultFeatureTogglePreviewPayload(
                $this->currentFeatureToggleFormState(),
                status: 'idle',
                error: null,
            );
    }

    /**
     * @return array<string, mixed>
     */
    public function getFeatureToggleWorkflowEditorPayload(): array
    {
        $state = $this->currentFeatureToggleFormState();
        $payload = $this->getFeatureTogglePreviewPayload();
        $selectedGroupId = $this->resolveFeatureToggleSelectedGroupId($state);

        $payload['graph']['selectedGroupId'] = $selectedGroupId;
        $payload['graph']['validationIssues'] = $this->featureToggleValidationIssues;
        $payload['editor'] = [
            'readOnly' => false,
            'selectedGroupId' => $selectedGroupId,
            'canAddCondition' => count(data_get($state, 'advanced_filters', [])) < 5,
            'selectedAudiencePresets' => $this->normalizeStringList(data_get($state, 'audience_presets', [])),
            'audiencePresetOptions' => collect(FeatureAudiencePreset::cases())
                ->map(fn (FeatureAudiencePreset $preset): array => [
                    'value' => $preset->value,
                    'label' => $preset->label(),
                ])
                ->values()
                ->all(),
            'conditionSourceOptions' => $this->featureToggleConditionSourceOptions(),
            'logicOptions' => collect($this->getFeatureToggleWorkflowOperatorHints())
                ->map(fn (array $hint): array => [
                    'value' => $hint['key'],
                    'label' => $hint['label'],
                    'description' => $hint['description'],
                ])
                ->values()
                ->all(),
            'operatorOptions' => $this->featureToggleOperatorOptions(),
            'selectedUsers' => $this->getSelectedFeatureToggleUsers()
                ->map(fn (User $user): array => $this->mapFeatureToggleUserOption($user))
                ->values()
                ->all(),
            'userSearchResults' => collect($this->getFeatureToggleUsersPaginator()->items())
                ->map(fn (User $user): array => $this->mapFeatureToggleUserOption($user))
                ->values()
                ->all(),
            'selectedUserSearch' => trim($this->selectedFeatureToggleUserNameFilter.' '.$this->selectedFeatureToggleUserEmailFilter),
            'csvSummary' => [
                'storedCount' => count($this->normalizeStringList(data_get($state, 'existing_csv_emails', []))),
                'helper' => 'אפשר לטעון CSV דרך פאנל השירות שמתחת לקנבס. הקובץ צריך לכלול עמודת email אחת.',
            ],
            'filters' => collect(data_get($state, 'advanced_filters', []))
                ->filter(fn (mixed $filter): bool => is_array($filter))
                ->values()
                ->all(),
        ];

        return $payload;
    }

    /**
     * @return array<int, array{key: string, label: string, description: string}>
     */
    public function getFeatureToggleWorkflowOperatorHints(): array
    {
        return [
            [
                'key' => 'AND',
                'label' => 'AND',
                'description' => 'משאיר רק את מי שעומד גם בתנאי החדש.',
            ],
            [
                'key' => 'OR',
                'label' => 'OR',
                'description' => 'מוסיף קהל נוסף מתוך אותו מקור.',
            ],
            [
                'key' => 'NOT',
                'label' => 'NOT',
                'description' => 'מוציא מהקהל את מי שעומד בתנאי.',
            ],
            [
                'key' => 'NOR',
                'label' => 'NOR',
                'description' => 'משאיר רק מי שלא עומד לא בקהל הקיים ולא בתנאי החדש.',
            ],
            [
                'key' => 'XOR',
                'label' => 'XOR',
                'description' => 'משאיר רק התאמה בלעדית בין הקהל הקיים לבין התנאי החדש.',
            ],
        ];
    }

    public function addFeatureToggleWorkflowCard(): void
    {
        $this->addFeatureToggleConditionGroup();
    }

    public function addFeatureToggleConditionGroup(): void
    {
        $advancedFilters = collect(data_get($this, 'data.advanced_filters', []))
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values()
            ->all();

        if (count($advancedFilters) >= 5) {
            $this->openFeatureToggleValidationModal([
                [
                    'id' => 'conditions-limit',
                    'title' => 'הגעת למגבלת התנאים',
                    'message' => 'בגרסה הזו אפשר להוסיף עד חמישה תנאים בלבד.',
                    'step' => 'קהל יעד',
                    'path' => 'data.advanced_filters',
                    'nodeId' => 'end-node',
                ],
            ]);

            return;
        }

        $advancedFilters[] = [
            'logic' => 'AND',
            'scope' => 'users',
            'field' => 'role',
            'operator' => 'eq',
            'value' => '',
        ];

        data_set($this, 'data.advanced_filters', $advancedFilters);
        data_set($this, 'data.workflow_graph.group_positions', []);
        data_set($this, 'data.workflow_graph.selected_group_id', $this->featureToggleGroupId(count($advancedFilters) - 1));
        data_set($this, 'data.workflow_graph.selected_node_id', $this->featureToggleSourceNodeId(count($advancedFilters) - 1));

        $this->activeFeatureToggleWorkflowCard = count($advancedFilters) - 1;
        $this->refreshFeatureTogglePreviewState();
    }

    public function removeFeatureToggleWorkflowCard(int $index): void
    {
        $advancedFilters = collect(data_get($this, 'data.advanced_filters', []))
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values()
            ->all();

        if (! array_key_exists($index, $advancedFilters)) {
            return;
        }

        unset($advancedFilters[$index]);

        $advancedFilters = array_values($advancedFilters);

        data_set($this, 'data.advanced_filters', $advancedFilters);
        data_set($this, 'data.workflow_graph.group_positions', []);
        data_set($this, 'data.workflow_graph.selected_group_id', $advancedFilters === [] ? null : $this->featureToggleGroupId(count($advancedFilters) - 1));
        data_set($this, 'data.workflow_graph.selected_node_id', $advancedFilters === [] ? null : $this->featureToggleSourceNodeId(count($advancedFilters) - 1));

        if ($advancedFilters === []) {
            $this->activeFeatureToggleWorkflowCard = null;
        } elseif ($this->activeFeatureToggleWorkflowCard === null || $this->activeFeatureToggleWorkflowCard >= count($advancedFilters)) {
            $this->activeFeatureToggleWorkflowCard = count($advancedFilters) - 1;
        }

        $this->refreshFeatureTogglePreviewState();
    }

    public function selectFeatureToggleWorkflowCard(?int $index): void
    {
        $advancedFilters = collect(data_get($this, 'data.advanced_filters', []))
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values()
            ->all();

        if ($index === null || ! array_key_exists($index, $advancedFilters)) {
            $this->activeFeatureToggleWorkflowCard = null;
            data_set($this, 'data.workflow_graph.selected_group_id', null);
            data_set($this, 'data.workflow_graph.selected_node_id', null);

            return;
        }

        $this->activeFeatureToggleWorkflowCard = $index;
        data_set($this, 'data.workflow_graph.selected_group_id', $this->featureToggleGroupId($index));
        data_set($this, 'data.workflow_graph.selected_node_id', $this->featureToggleSourceNodeId($index));
        $this->pushFeatureToggleRendererPayloads();
    }

    public function closeFeatureToggleValidationModal(): void
    {
        $this->featureToggleValidationModalOpen = false;
    }

    public function jumpToFeatureToggleValidationIssue(string $issueId): void
    {
        $issue = collect($this->featureToggleValidationIssues)
            ->first(fn (array $validationIssue): bool => (string) ($validationIssue['id'] ?? '') === $issueId);

        if (is_array($issue) && filled($issue['nodeId'] ?? null)) {
            $selectedGroupId = $this->extractFeatureToggleGroupId((string) $issue['nodeId']);

            data_set($this, 'data.workflow_graph.selected_group_id', $selectedGroupId);
            data_set($this, 'data.workflow_graph.selected_node_id', (string) $issue['nodeId']);
            $this->activeFeatureToggleWorkflowCard = $selectedGroupId !== null
                ? $this->extractFeatureToggleGroupIndex($selectedGroupId)
                : null;
        }

        $this->featureToggleValidationModalOpen = false;
        $this->pushFeatureToggleRendererPayloads();
    }

    public function validateFeatureToggleDetailsStep(): void
    {
        $state = $this->currentFeatureToggleFormState();
        $normalizedKey = $this->normalizeFeatureKey((string) ($state['key'] ?? ''));
        data_set($this, 'data.key', $normalizedKey);

        $validator = Validator::make(
            ['key' => $normalizedKey],
            [
                'key' => ['required', 'regex:/^[A-Z][A-Z0-9_\\/]*$/'],
            ],
            [
                'key.required' => 'צריך להזין מפתח לפיצ׳ר לפני שממשיכים.',
                'key.regex' => 'המפתח חייב להיות באותיות אנגליות גדולות בלבד.',
            ],
        );

        $issues = [];

        if ($validator->fails()) {
            $issues[] = [
                'id' => 'details-key-format',
                'title' => 'יש בעיה במפתח הפיצ׳ר',
                'message' => (string) $validator->errors()->first('key'),
                'step' => 'פרטי הפיצ׳ר',
                'path' => 'data.key',
                'nodeId' => null,
            ];
        }

        $record = $this->resolveCurrentFeatureToggleRecord();

        if (
            $normalizedKey !== ''
            && FeatureToggle::query()
                ->when($record !== null, fn ($query) => $query->whereKeyNot($record->getKey()))
                ->where('key', $normalizedKey)
                ->exists()
        ) {
            $issues[] = [
                'id' => 'details-key-unique',
                'title' => 'המפתח כבר קיים',
                'message' => 'כבר קיים פיצ׳ר אחר עם אותו מפתח. צריך לבחור מפתח ייחודי.',
                'step' => 'פרטי הפיצ׳ר',
                'path' => 'data.key',
                'nodeId' => null,
            ];
        }

        if ($issues !== []) {
            $this->openFeatureToggleValidationModal($issues);

            throw ValidationException::withMessages([
                'data.key' => collect($issues)->pluck('message')->all(),
            ]);
        }

        $this->featureToggleValidationIssues = [];
        $this->featureToggleValidationModalOpen = false;
    }

    public function validateFeatureToggleAudienceStep(): void
    {
        $issues = $this->collectFeatureToggleAudienceValidationIssues($this->currentFeatureToggleFormState());

        if ($issues !== []) {
            $this->openFeatureToggleValidationModal($issues);

            throw ValidationException::withMessages(
                collect($issues)
                    ->groupBy(fn (array $issue): string => (string) $issue['path'])
                    ->map(fn (Collection $group): array => $group->pluck('message')->all())
                    ->all(),
            );
        }

        $this->featureToggleValidationIssues = [];
        $this->featureToggleValidationModalOpen = false;
    }

    public function refreshFeatureTogglePreviewState(): void
    {
        $state = $this->currentFeatureToggleFormState();
        $this->featureTogglePreviewStatus = 'loading';
        $this->featureTogglePreviewError = null;

        try {
            $preview = $this->resolveAudiencePreviewForState($state);
            $payload = app(BuildFeatureTogglePreviewPayload::class)->fromFormPreview(
                $preview,
                $state,
                status: 'ready',
                error: null,
            );

            $this->lastSuccessfulFeatureToggleAudiencePreview = $preview;
            $this->lastSuccessfulFeatureTogglePreviewPayload = $payload;
            $this->featureTogglePreviewPayload = $payload;
            $this->featureTogglePreviewStatus = 'ready';
            $this->pushFeatureToggleRendererPayloads();

            return;
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?: 'לא הצלחנו לחשב כרגע את קהל היעד.';

            $this->featureTogglePreviewError = $message;
            $this->featureTogglePreviewStatus = 'error';
            $this->featureTogglePreviewPayload = $this->buildFallbackFeatureTogglePreviewPayload($state, $message);
            $this->pushFeatureToggleRendererPayloads();
        } catch (\Throwable $exception) {
            report($exception);

            $message = 'לא הצלחנו לרענן כרגע את תרשים הזרימה. התצוגה האחרונה נשמרה.';

            $this->featureTogglePreviewError = $message;
            $this->featureTogglePreviewStatus = 'error';
            $this->featureTogglePreviewPayload = $this->buildFallbackFeatureTogglePreviewPayload($state, $message);
            $this->pushFeatureToggleRendererPayloads();
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{
     *     key: string,
     *     enabled: bool,
     *     description: ?string,
     *     conditions: array<string, mixed>,
     *     selected_user_ids: array<int, string>
     * }
     */
    protected function buildFeatureTogglePayload(array $data, ?FeatureToggle $record = null): array
    {
        $audiencePresets = $this->normalizeStringList($data['audience_presets'] ?? []);
        $selectedUserIds = $this->normalizeStringList($data['selected_user_ids'] ?? []);
        $csvEmails = $this->extractCsvEmails(
            $data['csv_file'] ?? null,
            $this->normalizeStringList($data['existing_csv_emails'] ?? $record?->conditions['csv_emails'] ?? []),
        );
        $roles = $this->normalizeStringList($data['roles'] ?? []);
        $statuses = $this->normalizeStringList($data['statuses'] ?? []);
        $advancedFilters = array_values(array_filter(
            $data['advanced_filters'] ?? [],
            fn (array $filter): bool => filled($filter['scope'] ?? null) && filled($filter['field'] ?? null) && filled($filter['value'] ?? null),
        ));

        $conditions = array_filter([
            'audience_presets' => $audiencePresets,
            'roles' => $roles,
            'statuses' => $statuses,
            'advanced_filters' => array_map(function (array $filter): array {
                return [
                    'logic' => Str::upper((string) ($filter['logic'] ?? 'AND')),
                    'scope' => (string) ($filter['scope'] ?? 'users'),
                    'field' => trim((string) ($filter['field'] ?? '')),
                    'operator' => (string) ($filter['operator'] ?? 'eq'),
                    'value' => $filter['value'],
                ];
            }, array_slice($advancedFilters, 0, 5)),
            'boolean_workflow' => collect($advancedFilters)
                ->map(fn (array $filter): string => Str::upper((string) ($filter['logic'] ?? 'AND')))
                ->values()
                ->all(),
            'csv_emails' => $csvEmails,
            'workflow_graph' => [
                'selected_group_id' => $this->resolveFeatureToggleSelectedGroupId($data),
                'selected_node_id' => $this->resolveFeatureToggleSelectedNodeId($data),
                'viewport' => [
                    'x' => (float) data_get($data, 'workflow_graph.viewport.x', 0),
                    'y' => (float) data_get($data, 'workflow_graph.viewport.y', 0),
                    'zoom' => (float) data_get($data, 'workflow_graph.viewport.zoom', 1),
                ],
                'group_positions' => $this->normalizeFeatureToggleWorkflowGroupPositions(
                    data_get($data, 'workflow_graph.group_positions', []),
                ),
            ],
        ], fn (mixed $value): bool => is_array($value) ? $value !== [] : filled($value));

        return [
            'key' => $this->normalizeFeatureKey((string) ($data['key'] ?? '')),
            'enabled' => (bool) ($data['enabled'] ?? false),
            'description' => filled($data['description'] ?? null) ? trim((string) $data['description']) : null,
            'conditions' => $conditions,
            'selected_user_ids' => $selectedUserIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function fillFeatureToggleFormData(array $data, FeatureToggle $record): array
    {
        $conditions = $data['conditions'] ?? [];
        $legacyAdvancedFilters = collect($conditions['advanced_filters'] ?? [])
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values();
        $legacyRoleFilters = collect($conditions['roles'] ?? [])
            ->map(fn (mixed $role): array => [
                'logic' => 'AND',
                'scope' => 'users',
                'field' => 'role',
                'operator' => 'eq',
                'value' => (string) $role,
            ]);
        $legacyStatusFilters = collect($conditions['statuses'] ?? [])
            ->map(fn (mixed $status): array => [
                'logic' => 'AND',
                'scope' => 'users',
                'field' => 'status',
                'operator' => 'eq',
                'value' => (string) $status,
            ]);
        $userTargetIds = $record->targets()
            ->where('scope', FeatureTargetScope::User->value)
            ->pluck('value')
            ->all();
        $legacyEmailTargets = $record->targets()
            ->where('scope', FeatureTargetScope::Email->value)
            ->pluck('value')
            ->all();

        return [
            ...$data,
            'key' => $this->normalizeFeatureKey((string) ($data['key'] ?? '')),
            'audience_presets' => $conditions['audience_presets'] ?? $this->inferAudiencePresets($conditions),
            'selected_user_ids' => $userTargetIds,
            'roles' => [],
            'statuses' => [],
            'advanced_filters' => $legacyAdvancedFilters
                ->concat($legacyRoleFilters)
                ->concat($legacyStatusFilters)
                ->take(5)
                ->values()
                ->all(),
            'csv_file' => null,
            'existing_csv_emails' => $conditions['csv_emails'] ?? $legacyEmailTargets,
            'workflow_graph' => $conditions['workflow_graph'] ?? [
                'selected_group_id' => null,
                'selected_node_id' => null,
                'viewport' => [
                    'x' => 0,
                    'y' => 0,
                    'zoom' => 1,
                ],
                'group_positions' => [],
            ],
        ];
    }

    public function syncFeatureToggleWizardStep(string $step): void
    {
        $this->featureToggleWizardStep = $step;
        $this->featureToggleValidationModalOpen = false;
        $this->resetErrorBag();
        $this->resetValidation();

        if ($this->featureTogglePreviewPayload === []) {
            $this->refreshFeatureTogglePreviewState();

            return;
        }

        $this->pushFeatureToggleRendererPayloads();
    }

    public function addFeatureToggleSelectedUser(string $userId): void
    {
        $selectedUserIds = $this->normalizeStringList(data_get($this, 'data.selected_user_ids', []));
        $selectedUserIds[] = $userId;

        data_set($this, 'data.selected_user_ids', array_values(array_unique($selectedUserIds)));
        $this->refreshFeatureTogglePreviewState();
    }

    public function toggleFeatureToggleSelectedUser(string $userId): void
    {
        if ($this->isFeatureToggleUserSelected($userId)) {
            $this->removeFeatureToggleSelectedUser($userId);

            return;
        }

        $this->addFeatureToggleSelectedUser($userId);
    }

    public function removeFeatureToggleSelectedUser(string $userId): void
    {
        data_set($this, 'data.selected_user_ids', array_values(array_filter(
            $this->normalizeStringList(data_get($this, 'data.selected_user_ids', [])),
            fn (string $selectedUserId): bool => $selectedUserId !== $userId,
        )));

        $this->refreshFeatureTogglePreviewState();
    }

    public function toggleFeatureToggleAudiencePreset(string $preset): void
    {
        $selectedPresets = $this->normalizeStringList(data_get($this, 'data.audience_presets', []));

        if (in_array($preset, $selectedPresets, true)) {
            $selectedPresets = array_values(array_filter(
                $selectedPresets,
                fn (string $selectedPreset): bool => $selectedPreset !== $preset,
            ));
        } else {
            $selectedPresets[] = $preset;
            $selectedPresets = array_values(array_unique($selectedPresets));
        }

        data_set($this, 'data.audience_presets', $selectedPresets);
        $this->refreshFeatureTogglePreviewState();
    }

    public function updatedSelectedFeatureToggleUserNameFilter(): void
    {
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function updatedSelectedFeatureToggleUserEmailFilter(): void
    {
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function updatedSelectedFeatureToggleUserRoleFilter(): void
    {
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function updatedSelectedFeatureToggleUserStatusFilter(): void
    {
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function updatedSelectedFeatureToggleUserPerPage(mixed $value): void
    {
        $perPage = (int) $value;

        $this->selectedFeatureToggleUserPerPage = in_array($perPage, [20, 50, 75, 100], true)
            ? $perPage
            : 20;
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function updatedSelectedFeatureToggleUsersOnly(): void
    {
        $this->selectedFeatureToggleUserPage = 1;
    }

    public function goToFeatureToggleUsersPage(int $page): void
    {
        $lastPage = max($this->getFeatureToggleUsersPaginator()->lastPage(), 1);
        $this->selectedFeatureToggleUserPage = max(1, min($page, $lastPage));
    }

    public function nextFeatureToggleUsersPage(): void
    {
        $this->goToFeatureToggleUsersPage($this->selectedFeatureToggleUserPage + 1);
    }

    public function previousFeatureToggleUsersPage(): void
    {
        $this->goToFeatureToggleUsersPage($this->selectedFeatureToggleUserPage - 1);
    }

    public function isFeatureToggleUserSelected(string $userId): bool
    {
        return in_array($userId, $this->normalizeStringList(data_get($this, 'data.selected_user_ids', [])), true);
    }

    /**
     * @return array<string, string>
     */
    public function getFeatureToggleUserRoleFilterOptions(): array
    {
        return collect(UserRole::cases())
            ->mapWithKeys(fn (UserRole $role): array => [
                $role->value => (string) __('backoffice.roles.'.$role->value),
            ])
            ->all();
    }

    /**
     * @return array<string, string>
     */
    public function getFeatureToggleUserStatusFilterOptions(): array
    {
        return collect(UserStatus::cases())
            ->mapWithKeys(fn (UserStatus $status): array => [
                $status->value => (string) __('backoffice.statuses.'.$status->value),
            ])
            ->all();
    }

    public function getFeatureToggleUsersPaginator(): LengthAwarePaginator
    {
        $selectedIds = $this->normalizeStringList(data_get($this, 'data.selected_user_ids', []));
        $nameFilter = trim($this->selectedFeatureToggleUserNameFilter);
        $emailFilter = trim($this->selectedFeatureToggleUserEmailFilter);
        $roleFilter = trim($this->selectedFeatureToggleUserRoleFilter);
        $statusFilter = trim($this->selectedFeatureToggleUserStatusFilter);

        return User::query()
            ->when($this->selectedFeatureToggleUsersOnly, function ($query) use ($selectedIds): void {
                if ($selectedIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereIn('id', $selectedIds);
            })
            ->when(mb_strlen($nameFilter) >= 2, fn ($query) => $query->where('name', 'like', '%'.$nameFilter.'%'))
            ->when(mb_strlen($emailFilter) >= 2, fn ($query) => $query->where('email', 'like', '%'.$emailFilter.'%'))
            ->when($roleFilter !== '', fn ($query) => $query->where('role', $roleFilter))
            ->when($statusFilter !== '', fn ($query) => $query->where('status', $statusFilter))
            ->orderByRaw('case when role = ? then 1 when role = ? then 2 else 3 end', [
                UserRole::Admin->value,
                UserRole::Support->value,
            ])
            ->orderBy('name')
            ->orderBy('email')
            ->paginate(
                perPage: $this->selectedFeatureToggleUserPerPage,
                columns: ['*'],
                pageName: 'featureToggleUsersPage',
                page: $this->selectedFeatureToggleUserPage,
            );
    }

    /**
     * @return Collection<int, User>
     */
    public function getSelectedFeatureToggleUsers(): Collection
    {
        $selectedIds = $this->normalizeStringList(data_get($this, 'data.selected_user_ids', []));

        if ($selectedIds === []) {
            return new Collection;
        }

        /** @var Collection<int, User> $users */
        $users = User::query()
            ->whereIn('id', $selectedIds)
            ->get()
            ->sortBy(fn (User $user): int => array_search((string) $user->getKey(), $selectedIds, true) ?: 0)
            ->values();

        return $users;
    }

    public function isFeatureToggleReviewStepActive(): bool
    {
        return $this->featureToggleWizardStep === 'feature-toggle-review';
    }

    protected function featureToggleCsvTemplateAction(): Action
    {
        return Action::make('downloadCsvTemplate')
            ->label('הורדת CSV לדוגמה')
            ->icon('heroicon-o-arrow-down-tray')
            ->action(function () {
                $csv = "email\nuser1@example.com\nuser2@example.com\n";

                return response()->streamDownload(function () use ($csv): void {
                    echo $csv;
                }, 'feature-toggle-users-sample.csv', [
                    'Content-Type' => 'text/csv',
                ]);
            });
    }

    private function resolveCurrentFeatureToggleRecord(): ?FeatureToggle
    {
        if (method_exists($this, 'getRecord')) {
            try {
                $record = $this->getRecord();

                return $record instanceof FeatureToggle ? $record : null;
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function currentFeatureToggleFormState(): array
    {
        $state = $this->form->getRawState();

        return is_array($state) ? $state : [];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function resolveAudiencePreviewForState(array $state): array
    {
        $payload = $this->buildFeatureTogglePayload($state, $this->resolveCurrentFeatureToggleRecord());

        return app(ResolveFeatureToggleAudienceAction::class)([
            ...$payload['conditions'],
            'selected_user_ids' => $payload['selected_user_ids'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function buildFallbackFeatureTogglePreviewPayload(array $state, string $message): array
    {
        $preview = $this->lastSuccessfulFeatureToggleAudiencePreview !== []
            ? $this->lastSuccessfulFeatureToggleAudiencePreview
            : $this->emptyFeatureToggleAudiencePreview($message);

        return app(BuildFeatureTogglePreviewPayload::class)->fromFormPreview(
            $preview,
            $state,
            status: 'error',
            error: $message,
        );
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<string, mixed>
     */
    private function buildDefaultFeatureTogglePreviewPayload(array $state, string $status, ?string $error): array
    {
        return app(BuildFeatureTogglePreviewPayload::class)->fromFormPreview(
            $this->lastSuccessfulFeatureToggleAudiencePreview !== []
                ? $this->lastSuccessfulFeatureToggleAudiencePreview
                : $this->emptyFeatureToggleAudiencePreview($error),
            $state,
            status: $status,
            error: $error,
        );
    }

    private function syncActiveFeatureToggleWorkflowCard(?string $dataPath = null): void
    {
        if (is_string($dataPath) && Str::startsWith($dataPath, 'advanced_filters.')) {
            $index = (int) Str::before(Str::after($dataPath, 'advanced_filters.'), '.');

            $this->activeFeatureToggleWorkflowCard = $index;
            data_set($this, 'data.workflow_graph.selected_group_id', $this->featureToggleGroupId($index));
            data_set($this, 'data.workflow_graph.selected_node_id', $this->featureToggleSourceNodeId($index));

            return;
        }

        if ($dataPath === 'workflow_graph.selected_group_id') {
            $selectedGroupId = data_get($this, 'data.workflow_graph.selected_group_id');

            if (! is_string($selectedGroupId) || $selectedGroupId === '') {
                $this->activeFeatureToggleWorkflowCard = null;
                data_set($this, 'data.workflow_graph.selected_node_id', null);

                return;
            }

            $this->activeFeatureToggleWorkflowCard = $this->extractFeatureToggleGroupIndex($selectedGroupId);
            data_set($this, 'data.workflow_graph.selected_node_id', $selectedGroupId.'-source');

            return;
        }

        $advancedFilters = collect(data_get($this, 'data.advanced_filters', []))
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values()
            ->all();

        if ($advancedFilters === []) {
            $this->activeFeatureToggleWorkflowCard = null;
            data_set($this, 'data.workflow_graph.selected_group_id', null);
            data_set($this, 'data.workflow_graph.selected_node_id', null);

            return;
        }

        if ($this->activeFeatureToggleWorkflowCard === null || ! array_key_exists($this->activeFeatureToggleWorkflowCard, $advancedFilters)) {
            $this->activeFeatureToggleWorkflowCard = 0;
            data_set($this, 'data.workflow_graph.selected_group_id', $this->featureToggleGroupId(0));
            data_set($this, 'data.workflow_graph.selected_node_id', $this->featureToggleSourceNodeId(0));
        }
    }

    private function pushFeatureToggleRendererPayloads(): void
    {
        $payload = $this->getFeatureToggleWorkflowEditorPayload();

        $this->featureTogglePreviewPayload = $payload;

        $this->dispatch('feature-toggle-editor-payload', livewireId: $this->getId(), payload: $payload);
        $this->dispatch('feature-toggle-preview-payload', livewireId: $this->getId(), payload: $payload);
    }

    private function featureToggleGroupId(int $index): string
    {
        return 'condition-'.($index + 1);
    }

    private function featureToggleSourceNodeId(int $index): string
    {
        return $this->featureToggleGroupId($index).'-source';
    }

    private function extractFeatureToggleGroupId(string $nodeId): ?string
    {
        if (preg_match('/^(condition-\d+)-/', $nodeId, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    private function extractFeatureToggleGroupIndex(string $groupId): int
    {
        $groupNumber = (int) Str::after($groupId, 'condition-');

        return max($groupNumber - 1, 0);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function resolveFeatureToggleSelectedGroupId(array $state): ?string
    {
        $selectedGroupId = data_get($state, 'workflow_graph.selected_group_id');

        if (is_string($selectedGroupId) && $selectedGroupId !== '') {
            return $selectedGroupId;
        }

        $selectedNodeId = data_get($state, 'workflow_graph.selected_node_id');

        if (is_string($selectedNodeId) && $selectedNodeId !== '') {
            return $this->extractFeatureToggleGroupId($selectedNodeId);
        }

        $advancedFilters = collect(data_get($state, 'advanced_filters', []))
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values()
            ->all();

        if ($advancedFilters === []) {
            return null;
        }

        return $this->featureToggleGroupId(0);
    }

    /**
     * @param  array<string, mixed>  $state
     */
    private function resolveFeatureToggleSelectedNodeId(array $state): ?string
    {
        $selectedNodeId = data_get($state, 'workflow_graph.selected_node_id');

        if (is_string($selectedNodeId) && $selectedNodeId !== '') {
            return $selectedNodeId;
        }

        $selectedGroupId = $this->resolveFeatureToggleSelectedGroupId($state);

        return $selectedGroupId !== null ? $selectedGroupId.'-source' : null;
    }

    /**
     * @return array<string, array{x: float, y: float}>
     */
    private function normalizeFeatureToggleWorkflowGroupPositions(mixed $positions): array
    {
        return collect(is_array($positions) ? $positions : [])
            ->mapWithKeys(function (mixed $position, mixed $groupId): array {
                if (! is_array($position) || ! is_string($groupId) || $groupId === '') {
                    return [];
                }

                return [
                    $groupId => [
                        'x' => (float) ($position['x'] ?? 0),
                        'y' => (float) ($position['y'] ?? 0),
                    ],
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function featureToggleConditionSourceOptions(): array
    {
        return [
            ['value' => 'role', 'label' => 'Role', 'scope' => 'users'],
            ['value' => 'status', 'label' => 'Status', 'scope' => 'users'],
            ['value' => 'persona_type', 'label' => 'Persona Type', 'scope' => 'users'],
            ['value' => 'is_staff', 'label' => 'Staff / Non-staff', 'scope' => 'users'],
            ['value' => 'email_verified_at', 'label' => 'Email Verified', 'scope' => 'users'],
            ['value' => 'phone_verified_at', 'label' => 'Phone Verified', 'scope' => 'users'],
            ['value' => 'latest_subscription_status', 'label' => 'Latest Subscription Status', 'scope' => 'subscriptions'],
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function featureToggleOperatorOptions(): array
    {
        return [
            ['value' => 'eq', 'label' => '='],
            ['value' => 'neq', 'label' => 'אינו שווה'],
            ['value' => 'in', 'label' => 'בתוך'],
            ['value' => 'not_in', 'label' => 'לא בתוך'],
            ['value' => 'contains', 'label' => 'מכיל'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function mapFeatureToggleUserOption(User $user): array
    {
        return [
            'id' => (string) $user->getKey(),
            'name' => (string) ($user->name ?? 'ללא שם'),
            'email' => (string) ($user->email ?? ''),
            'role' => $user->role?->value !== null ? __('backoffice.roles.'.$user->role->value) : 'ללא רול',
            'status' => $user->status?->value !== null ? __('backoffice.statuses.'.$user->status->value) : 'ללא סטטוס',
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     * @return array<int, array<string, mixed>>
     */
    private function collectFeatureToggleAudienceValidationIssues(array $state): array
    {
        $issues = [];
        $advancedFilters = collect($state['advanced_filters'] ?? [])
            ->filter(fn (mixed $filter): bool => is_array($filter))
            ->values();

        if ($advancedFilters->count() > 5) {
            $issues[] = [
                'id' => 'conditions-limit',
                'title' => 'יש יותר מדי תנאים',
                'message' => 'ה-workflow הזה מוגבל לעד חמישה תנאים.',
                'step' => 'קהל יעד',
                'path' => 'data.advanced_filters',
                'nodeId' => 'end-node',
            ];
        }

        foreach ($advancedFilters as $index => $filter) {
            $group = $index + 1;
            $field = trim((string) ($filter['field'] ?? ''));
            $logic = trim((string) ($filter['logic'] ?? ''));
            $operator = trim((string) ($filter['operator'] ?? ''));
            $value = $filter['value'] ?? null;

            if ($field === '') {
                $issues[] = [
                    'id' => 'condition-'.$group.'-source-missing',
                    'title' => 'חסר מקור בתנאי '.$group,
                    'message' => 'צריך לבחור source node לפני שממשיכים.',
                    'step' => 'קהל יעד',
                    'path' => 'data.advanced_filters.'.$index.'.field',
                    'nodeId' => 'condition-'.$group.'-source',
                ];
            }

            if ($logic === '' || ! in_array(Str::upper($logic), ['AND', 'OR', 'NOT', 'NOR', 'XOR'], true)) {
                $issues[] = [
                    'id' => 'condition-'.$group.'-logic-missing',
                    'title' => 'חסרה לוגיקה בתנאי '.$group,
                    'message' => 'צריך לבחור איך התנאי מתחבר למסלול הקיים.',
                    'step' => 'קהל יעד',
                    'path' => 'data.advanced_filters.'.$index.'.logic',
                    'nodeId' => 'condition-'.$group.'-logic',
                ];
            }

            if ($operator === '') {
                $issues[] = [
                    'id' => 'condition-'.$group.'-operator-missing',
                    'title' => 'חסר אופרטור בתנאי '.$group,
                    'message' => 'צריך לבחור סוג בדיקה לפני שממשיכים.',
                    'step' => 'קהל יעד',
                    'path' => 'data.advanced_filters.'.$index.'.operator',
                    'nodeId' => 'condition-'.$group.'-value',
                ];
            }

            if (blank($value)) {
                $issues[] = [
                    'id' => 'condition-'.$group.'-value-missing',
                    'title' => 'חסר ערך בתנאי '.$group,
                    'message' => 'צריך להזין ערך להשוואה או לבחור אותו.',
                    'step' => 'קהל יעד',
                    'path' => 'data.advanced_filters.'.$index.'.value',
                    'nodeId' => 'condition-'.$group.'-value',
                ];
            }
        }

        return $issues;
    }

    /**
     * @param  array<int, array<string, mixed>>  $issues
     */
    private function openFeatureToggleValidationModal(array $issues): void
    {
        $this->featureToggleValidationIssues = $issues;
        $this->featureToggleValidationModalOpen = true;
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyFeatureToggleAudiencePreview(?string $error = null): array
    {
        return [
            'eligible_count' => 0,
            'matched_count' => 0,
            'matched_percentage' => 0.0,
            'breakdown' => [
                'business' => 0,
                'delivery' => 0,
                'staff' => 0,
            ],
            'eligible_breakdown' => [
                'business' => 0,
                'delivery' => 0,
                'staff' => 0,
            ],
            'csv_matched_users_count' => 0,
            'explicit_user_ids' => [],
            'csv_emails' => [],
            'is_global' => false,
            'filters' => [],
            'error' => $error,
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
    private function extractCsvEmails(mixed $csvFile, array $existingCsvEmails): array
    {
        if ($csvFile instanceof TemporaryUploadedFile || $csvFile instanceof UploadedFile || is_string($csvFile)) {
            return app(ImportFeatureToggleCsvAction::class)($csvFile);
        }

        if (is_array($csvFile) && $csvFile !== []) {
            $first = $csvFile[0] ?? null;

            if ($first instanceof TemporaryUploadedFile || $first instanceof UploadedFile || is_string($first)) {
                return app(ImportFeatureToggleCsvAction::class)($first);
            }
        }

        return $existingCsvEmails;
    }

    /**
     * @param  array<string, mixed>  $conditions
     * @return array<int, string>
     */
    private function inferAudiencePresets(array $conditions): array
    {
        $presets = $this->normalizeStringList($conditions['audience_presets'] ?? []);

        if ($presets !== []) {
            return $presets;
        }

        $legacyPersonaTypes = $this->normalizeStringList($conditions['persona_types'] ?? []);

        if ($legacyPersonaTypes === []) {
            return [];
        }

        $inferredPresets = [];

        if (in_array('business', $legacyPersonaTypes, true)) {
            $inferredPresets[] = FeatureAudiencePreset::BusinessUsers->value;
        }

        if (in_array('delivery', $legacyPersonaTypes, true)) {
            $inferredPresets[] = FeatureAudiencePreset::DeliveryUsers->value;
        }

        return $inferredPresets;
    }

    private function normalizeFeatureKey(string $key): string
    {
        return Str::upper(trim($key));
    }
}
