import { useMemo } from 'react';

import FeatureToggleGraphCanvas from '@/Components/FeatureToggleGraphCanvas';
import type {
    FeatureToggleEditorOption,
    FeatureToggleGraphNode,
    FeatureTogglePreviewPayload,
} from '@/types/featureTogglePreview';

interface FeatureToggleWorkflowEditorProps {
    payload: FeatureTogglePreviewPayload;
    livewireId: string;
}

function dispatchFeatureToggleEditorSet(livewireId: string, path: string, value: unknown): void {
    window.dispatchEvent(new CustomEvent('feature-toggle-editor-set', {
        detail: {
            livewireId,
            path,
            value,
        },
    }));
}

function dispatchFeatureToggleEditorCall(livewireId: string, method: string, params: unknown[] = []): void {
    window.dispatchEvent(new CustomEvent('feature-toggle-editor-call', {
        detail: {
            livewireId,
            method,
            params,
        },
    }));
}

function renderLogicPill(option: FeatureToggleEditorOption, selected: boolean): string {
    return `${selected ? 'border-[color:var(--sabo-brand-primary)] bg-[color:var(--sabo-brand-primary-soft)] text-[color:var(--sabo-brand-primary-strong)]' : 'border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] text-[color:var(--sabo-text-secondary)]'} rounded-full border px-3 py-2 text-xs font-semibold transition`;
}

function resolveSelectedNode(payload: FeatureTogglePreviewPayload, selectedGroupId: string | null): FeatureToggleGraphNode | null {
    if (! selectedGroupId) {
        return null;
    }

    return payload.graph.nodes.find((node) => node.groupId === selectedGroupId) ?? null;
}

function findFilter(payload: FeatureTogglePreviewPayload, selectedGroupId: string | null): Record<string, unknown> {
    const selectedNode = resolveSelectedNode(payload, selectedGroupId);

    if (! selectedNode || selectedNode.filterIndex === undefined) {
        return {};
    }

    return (payload.editor?.filters[selectedNode.filterIndex] as Record<string, unknown> | undefined) ?? {};
}

function getSelectedFilterIndex(payload: FeatureTogglePreviewPayload, selectedGroupId: string | null): number | null {
    const selectedNode = resolveSelectedNode(payload, selectedGroupId);

    return selectedNode?.filterIndex ?? null;
}

function getConditionLabel(groupId: string | null): string {
    if (! groupId) {
        return 'תנאי';
    }

    const match = groupId.match(/condition-(\d+)/);

    return match ? `תנאי ${match[1]}` : 'תנאי';
}

export default function FeatureToggleWorkflowEditor({
    payload,
    livewireId,
}: FeatureToggleWorkflowEditorProps) {
    const selectedGroupId = payload.editor?.selectedGroupId ?? payload.graph.selectedGroupId ?? null;
    const selectedFilter = useMemo(
        () => findFilter(payload, selectedGroupId),
        [payload, selectedGroupId],
    );
    const selectedFilterIndex = useMemo(
        () => getSelectedFilterIndex(payload, selectedGroupId),
        [payload, selectedGroupId],
    );

    const popoverContent = selectedGroupId !== null && selectedFilterIndex !== null && payload.editor ? (
        <div className="space-y-4" dir="rtl">
            <div className="pr-12">
                <div className="text-[0.68rem] uppercase tracking-[0.24em] text-[color:var(--sabo-brand-primary)]">
                    {getConditionLabel(selectedGroupId)}
                </div>
                <div className="mt-2 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                    ערוך כאן את המקור, סוג החיבור והערך של הקבוצה שנבחרה.
                </div>
            </div>

            <div className="grid gap-3">
                <div className="rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-3">
                    <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Source</div>
                    <select
                        className="mt-3 w-full rounded-[0.95rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                        onChange={(event) => {
                            const option = payload.editor?.conditionSourceOptions.find((sourceOption) => sourceOption.value === event.target.value);

                            dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedFilterIndex}.field`, event.target.value);
                            dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedFilterIndex}.scope`, option?.scope ?? 'users');
                        }}
                        value={String(selectedFilter.field ?? '')}
                    >
                        {payload.editor.conditionSourceOptions.map((option) => (
                            <option key={option.value} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>
                </div>

                <div className="rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-3">
                    <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Operator</div>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {payload.editor.logicOptions.map((option) => (
                            <button
                                type="button"
                                key={option.value}
                                onClick={() => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedFilterIndex}.logic`, option.value)}
                                className={renderLogicPill(option, String(selectedFilter.logic ?? 'AND') === option.value)}
                                title={option.description}
                            >
                                {option.label}
                            </button>
                        ))}
                    </div>
                </div>

                <div className="rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-3">
                    <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Value</div>
                    <div className="mt-3 grid gap-3 lg:grid-cols-[minmax(12rem,0.74fr)_minmax(0,1fr)]">
                        <select
                            className="w-full rounded-[0.95rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                            onChange={(event) => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedFilterIndex}.operator`, event.target.value)}
                            value={String(selectedFilter.operator ?? 'eq')}
                        >
                            {payload.editor.operatorOptions.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>

                        <input
                            className="w-full rounded-[0.95rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                            onChange={(event) => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedFilterIndex}.value`, event.target.value)}
                            placeholder="למשל admin או active"
                            type="text"
                            value={String(selectedFilter.value ?? '')}
                        />
                    </div>
                </div>
            </div>

            <div className="flex justify-start">
                <button
                    type="button"
                    onClick={() => dispatchFeatureToggleEditorCall(livewireId, 'removeFeatureToggleWorkflowCard', [selectedFilterIndex])}
                    className="rounded-full border border-rose-300/30 px-4 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/10"
                >
                    מחק תנאי
                </button>
            </div>
        </div>
    ) : null;

    return (
        <div className="space-y-4" dir="rtl">
            <FeatureToggleGraphCanvas
                height={560}
                onAddCondition={() => dispatchFeatureToggleEditorCall(livewireId, 'addFeatureToggleConditionGroup')}
                onClosePopover={() => dispatchFeatureToggleEditorSet(livewireId, 'data.workflow_graph.selected_group_id', null)}
                onGroupPositionChange={(groupId, position) => dispatchFeatureToggleEditorSet(livewireId, `data.workflow_graph.group_positions.${groupId}`, position)}
                onSelectGroup={(groupId) => dispatchFeatureToggleEditorSet(livewireId, 'data.workflow_graph.selected_group_id', groupId)}
                onViewportChange={(viewport) => dispatchFeatureToggleEditorSet(livewireId, 'data.workflow_graph.viewport', viewport)}
                payload={payload}
                popoverContent={popoverContent}
                popoverGroupId={selectedGroupId}
                selectedGroupId={selectedGroupId}
            />

            {payload.graph.validationIssues.length > 0 ? (
                <div className="rounded-[1.2rem] border border-rose-300/25 bg-rose-500/10 px-4 py-4 text-sm leading-7 text-rose-200">
                    יש כרגע {payload.graph.validationIssues.length} בעיות פתוחות ב־workflow. בלחיצה על Next תופיע רשימה מסודרת עם קפיצה לבעיה הרלוונטית.
                </div>
            ) : null}
        </div>
    );
}
