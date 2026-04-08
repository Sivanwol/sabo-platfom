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

function renderOptionPill(option: FeatureToggleEditorOption, selected: boolean): string {
    return `${selected ? 'border-[color:var(--sabo-brand-primary)] bg-[color:var(--sabo-brand-primary-soft)] text-[color:var(--sabo-brand-primary-strong)]' : 'border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] text-[color:var(--sabo-text-secondary)]'} rounded-full border px-3 py-2 text-xs font-semibold transition`;
}

function findFilter(payload: FeatureTogglePreviewPayload, node: FeatureToggleGraphNode | null): Record<string, unknown> {
    if (! node || node.filterIndex === undefined) {
        return {};
    }

    return (payload.editor?.filters[node.filterIndex] as Record<string, unknown> | undefined) ?? {};
}

export default function FeatureToggleWorkflowEditor({
    payload,
    livewireId,
}: FeatureToggleWorkflowEditorProps) {
    const selectedNode = useMemo(
        () => payload.graph.nodes.find((node) => node.id === (payload.editor?.selectedNodeId ?? payload.graph.selectedNodeId))
            ?? payload.graph.nodes[0]
            ?? null,
        [payload.editor?.selectedNodeId, payload.graph.nodes, payload.graph.selectedNodeId],
    );

    const selectedFilter = findFilter(payload, selectedNode);
    const selectedGroup = selectedNode?.group ?? null;

    return (
        <div className="space-y-4" dir="rtl">
            <FeatureToggleGraphCanvas
                height={560}
                onAddCondition={() => dispatchFeatureToggleEditorCall(livewireId, 'addFeatureToggleConditionGroup')}
                onSelectNode={(nodeId) => dispatchFeatureToggleEditorSet(livewireId, 'data.workflow_graph.selected_node_id', nodeId)}
                onViewportChange={(viewport) => dispatchFeatureToggleEditorSet(livewireId, 'data.workflow_graph.viewport', viewport)}
                payload={payload}
                selectedNodeId={selectedNode?.id ?? ''}
            />

            {selectedNode && payload.editor && selectedGroup !== null ? (
                <section className="rounded-[1.4rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel)] p-4 shadow-[var(--sabo-shadow-soft)]">
                    <div className="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <div className="text-[0.68rem] uppercase tracking-[0.24em] text-[color:var(--sabo-brand-primary)]">
                                תנאי {selectedGroup}
                            </div>
                            <div className="mt-2 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                                מקור, לוגיקה וערך נערכים כאן. הקנבס נשאר נקי ומציג רק את החיבורים.
                            </div>
                        </div>

                        {selectedNode.filterIndex !== undefined ? (
                            <button
                                type="button"
                                onClick={() => dispatchFeatureToggleEditorCall(livewireId, 'removeFeatureToggleWorkflowCard', [selectedNode.filterIndex])}
                                className="rounded-full border border-rose-300/30 px-4 py-2 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/10"
                            >
                                מחק תנאי
                            </button>
                        ) : null}
                    </div>

                    <div className="mt-4 grid gap-3 xl:grid-cols-[minmax(13rem,0.9fr)_minmax(18rem,1.2fr)_minmax(20rem,1.3fr)]">
                        <div className="rounded-[1.1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-4">
                            <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Source</div>
                            <select
                                className="mt-3 w-full rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                                onChange={(event) => {
                                    const option = payload.editor?.conditionSourceOptions.find((sourceOption) => sourceOption.value === event.target.value);

                                    dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedNode.filterIndex}.field`, event.target.value);
                                    dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedNode.filterIndex}.scope`, option?.scope ?? 'users');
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

                        <div className="rounded-[1.1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-4">
                            <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Logic</div>
                            <div className="mt-3 flex flex-wrap gap-2">
                                {payload.editor.logicOptions.map((option) => (
                                    <button
                                        type="button"
                                        key={option.value}
                                        onClick={() => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedNode.filterIndex}.logic`, option.value)}
                                        className={renderOptionPill(option, String(selectedFilter.logic ?? 'AND') === option.value)}
                                        title={option.description}
                                    >
                                        {option.label}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="rounded-[1.1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-4">
                            <div className="text-[0.68rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">Value</div>
                            <div className="mt-3 grid gap-3 lg:grid-cols-[minmax(12rem,0.7fr)_minmax(0,1fr)]">
                                <select
                                    className="w-full rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                                    onChange={(event) => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedNode.filterIndex}.operator`, event.target.value)}
                                    value={String(selectedFilter.operator ?? 'eq')}
                                >
                                    {payload.editor.operatorOptions.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>

                                <input
                                    className="w-full rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-3 text-sm text-[color:var(--sabo-text-strong)]"
                                    onChange={(event) => dispatchFeatureToggleEditorSet(livewireId, `data.advanced_filters.${selectedNode.filterIndex}.value`, event.target.value)}
                                    placeholder="למשל admin או active"
                                    type="text"
                                    value={String(selectedFilter.value ?? '')}
                                />
                            </div>
                        </div>
                    </div>
                </section>
            ) : null}

            {payload.graph.validationIssues.length > 0 ? (
                <div className="rounded-[1.2rem] border border-rose-300/25 bg-rose-500/10 px-4 py-4 text-sm leading-7 text-rose-200">
                    יש כרגע {payload.graph.validationIssues.length} בעיות פתוחות ב־workflow. בלחיצה על Next תופיע רשימה מסודרת עם קפיצה לבעיה הרלוונטית.
                </div>
            ) : null}
        </div>
    );
}
