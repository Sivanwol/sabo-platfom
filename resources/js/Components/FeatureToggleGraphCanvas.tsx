import { type MouseEvent as ReactMouseEvent, type ReactNode, useEffect, useMemo, useRef, useState } from 'react';

import type {
    FeatureToggleGraphEdge,
    FeatureToggleGraphNode,
    FeatureTogglePreviewPayload,
} from '@/types/featureTogglePreview';

const TONE_STYLES: Record<'start' | 'end' | 'source' | 'operator' | 'value', { border: string; background: string; text: string }> = {
    start: {
        border: 'var(--sabo-workflow-node-start-border)',
        background: 'var(--sabo-workflow-node-start-bg)',
        text: 'var(--sabo-workflow-node-start-text)',
    },
    end: {
        border: 'var(--sabo-workflow-node-end-border)',
        background: 'var(--sabo-workflow-node-end-bg)',
        text: 'var(--sabo-workflow-node-end-text)',
    },
    source: {
        border: 'var(--sabo-workflow-node-source-border)',
        background: 'var(--sabo-workflow-node-source-bg)',
        text: 'var(--sabo-workflow-node-source-text)',
    },
    operator: {
        border: 'var(--sabo-workflow-node-operator-border)',
        background: 'var(--sabo-workflow-node-operator-bg)',
        text: 'var(--sabo-workflow-node-operator-text)',
    },
    value: {
        border: 'var(--sabo-workflow-node-value-border)',
        background: 'var(--sabo-workflow-node-value-bg)',
        text: 'var(--sabo-workflow-node-value-text)',
    },
};

const START_END_WIDTH = 164;
const START_END_HEIGHT = 88;
const SOURCE_WIDTH = 244;
const OPERATOR_WIDTH = 188;
const VALUE_WIDTH = 244;
const NODE_HEIGHT = 132;
const GROUP_PADDING_X = 34;
const GROUP_PADDING_Y = 26;
const GROUP_NODE_GAP = 30;
const GROUP_WIDTH = (GROUP_PADDING_X * 2) + SOURCE_WIDTH + GROUP_NODE_GAP + OPERATOR_WIDTH + GROUP_NODE_GAP + VALUE_WIDTH;
const GROUP_HEIGHT = (GROUP_PADDING_Y * 2) + NODE_HEIGHT;
const POPOVER_WIDTH = 420;

interface GroupPosition {
    x: number;
    y: number;
}

interface GroupBounds {
    minX: number;
    minY: number;
    maxX: number;
    maxY: number;
    width: number;
    height: number;
    centerY: number;
}

interface FeatureToggleGraphCanvasProps {
    payload: FeatureTogglePreviewPayload;
    selectedGroupId: string | null;
    onSelectGroup?: (groupId: string | null) => void;
    onViewportChange?: (viewport: { x: number; y: number; zoom: number }) => void;
    onGroupPositionChange?: (groupId: string, position: GroupPosition) => void;
    onAddCondition?: () => void;
    popoverGroupId?: string | null;
    popoverContent?: ReactNode;
    onClosePopover?: () => void;
    readOnly?: boolean;
    height?: number;
}

interface DragGroupState {
    groupId: string;
    startClientX: number;
    startClientY: number;
    originPosition: GroupPosition;
    didMove: boolean;
}

interface AnchorPoint {
    x: number;
    y: number;
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(Math.max(value, min), max);
}

function resolveNodeToneStyle(node: FeatureToggleGraphNode): { border: string; background: string; text: string } {
    const rawTone = (node as { tone?: string }).tone;

    if (typeof rawTone === 'string' && rawTone in TONE_STYLES) {
        return TONE_STYLES[rawTone as keyof typeof TONE_STYLES];
    }

    const rawType = (node as { type?: string }).type;

    if (rawType === 'start') {
        return TONE_STYLES.start;
    }

    if (rawType === 'end' || rawType === 'result') {
        return TONE_STYLES.end;
    }

    if (rawType === 'condition_operator' || rawType === 'condition_logic') {
        return TONE_STYLES.operator;
    }

    if (rawType === 'condition_value') {
        return TONE_STYLES.value;
    }

    return TONE_STYLES.source;
}

function getNodeSize(node: FeatureToggleGraphNode): { width: number; height: number } {
    const rawType = (node as { type?: string }).type;

    if (rawType === 'start' || rawType === 'end' || rawType === 'result') {
        return { width: START_END_WIDTH, height: START_END_HEIGHT };
    }

    if (rawType === 'condition_operator' || rawType === 'condition_logic') {
        return { width: OPERATOR_WIDTH, height: NODE_HEIGHT };
    }

    if (rawType === 'condition_value') {
        return { width: VALUE_WIDTH, height: NODE_HEIGHT };
    }

    return { width: SOURCE_WIDTH, height: NODE_HEIGHT };
}

function buildEdgePath(start: AnchorPoint, end: AnchorPoint): string {
    const distance = Math.max(end.x - start.x, 1);
    const curve = clamp(distance * 0.32, 56, 140);

    return `M ${start.x} ${start.y} C ${start.x + curve} ${start.y}, ${end.x - curve} ${end.y}, ${end.x} ${end.y}`;
}

function getConditionIndex(groupId: string): string {
    const match = groupId.match(/condition-(\d+)/);

    return match?.[1] ?? groupId;
}

export default function FeatureToggleGraphCanvas({
    payload,
    selectedGroupId,
    onSelectGroup,
    onViewportChange,
    onGroupPositionChange,
    onAddCondition,
    popoverGroupId = null,
    popoverContent = null,
    onClosePopover,
    readOnly = false,
    height = 540,
}: FeatureToggleGraphCanvasProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const hasAutoCenteredRef = useRef(false);
    const previousConditionCountRef = useRef(payload.graph.conditionCount);
    const [viewport, setViewport] = useState(payload.graph.viewport);
    const [showHelp, setShowHelp] = useState(false);
    const [panOrigin, setPanOrigin] = useState<{ x: number; y: number; viewportX: number; viewportY: number } | null>(null);
    const [draggedGroup, setDraggedGroup] = useState<DragGroupState | null>(null);
    const [groupPositions, setGroupPositions] = useState<Record<string, GroupPosition>>(payload.graph.groupPositions);

    useEffect(() => {
        setViewport(payload.graph.viewport);
    }, [payload.graph.viewport.x, payload.graph.viewport.y, payload.graph.viewport.zoom]);

    useEffect(() => {
        setGroupPositions(payload.graph.groupPositions);
    }, [payload.graph.groupPositions, payload.graph.conditionCount]);

    const conditionGroups = useMemo(() => {
        return Array.from(
            payload.graph.nodes.reduce((groups, node) => {
                if (! node.groupId) {
                    return groups;
                }

                const existingNodes = groups.get(node.groupId) ?? [];
                existingNodes.push(node);
                groups.set(node.groupId, existingNodes);

                return groups;
            }, new Map<string, FeatureToggleGraphNode[]>()),
        ).sort(([firstGroupId], [secondGroupId]) => firstGroupId.localeCompare(secondGroupId, undefined, { numeric: true }));
    }, [payload.graph.nodes]);

    const translatedNodes = useMemo(() => {
        return payload.graph.nodes.map((node) => {
            if (! node.groupId) {
                return node;
            }

            const payloadPosition = payload.graph.groupPositions[node.groupId];
            const localPosition = groupPositions[node.groupId] ?? payloadPosition;

            if (! payloadPosition || ! localPosition) {
                return node;
            }

            return {
                ...node,
                x: node.x + (localPosition.x - payloadPosition.x),
                y: node.y + (localPosition.y - payloadPosition.y),
            };
        });
    }, [groupPositions, payload.graph.groupPositions, payload.graph.nodes]);

    const nodesById = useMemo(() => {
        return new Map(translatedNodes.map((node) => [node.id, node]));
    }, [translatedNodes]);

    const groupBoundsById = useMemo(() => {
        return conditionGroups.reduce((bounds, [groupId, nodes]) => {
            const sourceNode = nodes.find((node) => node.type === 'condition_source') ?? nodes[0];
            const payloadPosition = payload.graph.groupPositions[groupId];
            const localPosition = groupPositions[groupId] ?? payloadPosition ?? {
                x: sourceNode?.x ?? 0,
                y: (sourceNode?.y ?? 0) - GROUP_PADDING_Y,
            };

            bounds[groupId] = {
                minX: localPosition.x,
                minY: localPosition.y,
                maxX: localPosition.x + GROUP_WIDTH,
                maxY: localPosition.y + GROUP_HEIGHT,
                width: GROUP_WIDTH,
                height: GROUP_HEIGHT,
                centerY: localPosition.y + (GROUP_HEIGHT / 2),
            };

            return bounds;
        }, {} as Record<string, GroupBounds>);
    }, [conditionGroups, groupPositions, payload.graph.groupPositions]);

    const layoutBounds = useMemo(() => {
        const startNode = nodesById.get(payload.graph.startNodeId);
        const endNode = nodesById.get(payload.graph.endNodeId);

        const bounds = {
            minX: startNode?.x ?? 0,
            maxX: (endNode?.x ?? 0) + START_END_WIDTH,
            minY: startNode?.y ?? 0,
            maxY: (endNode?.y ?? 0) + START_END_HEIGHT,
        };

        Object.values(groupBoundsById).forEach((groupBounds) => {
            bounds.minX = Math.min(bounds.minX, groupBounds.minX);
            bounds.maxX = Math.max(bounds.maxX, groupBounds.maxX);
            bounds.minY = Math.min(bounds.minY, groupBounds.minY);
            bounds.maxY = Math.max(bounds.maxY, groupBounds.maxY);
        });

        return bounds;
    }, [groupBoundsById, nodesById, payload.graph.endNodeId, payload.graph.startNodeId]);

    const applyViewport = (nextViewport: { x: number; y: number; zoom: number }): void => {
        setViewport(nextViewport);
        onViewportChange?.(nextViewport);
    };

    const autoCenterChain = (animate = false): void => {
        const container = containerRef.current;

        if (! container) {
            return;
        }

        const width = Math.max(layoutBounds.maxX - layoutBounds.minX, 1);
        const graphHeight = Math.max(layoutBounds.maxY - layoutBounds.minY, 1);
        const zoom = clamp(
            Math.min((container.clientWidth - 120) / width, (container.clientHeight - 92) / graphHeight),
            0.56,
            1.04,
        );
        const nextViewport = {
            x: ((container.clientWidth - (width * zoom)) / 2) - (layoutBounds.minX * zoom),
            y: ((container.clientHeight - (graphHeight * zoom)) / 2) - (layoutBounds.minY * zoom),
            zoom,
        };

        applyViewport(nextViewport);

        if (animate) {
            container.animate([
                { opacity: 0.9 },
                { opacity: 1 },
            ], {
                duration: 180,
                easing: 'ease-out',
            });
        }
    };

    useEffect(() => {
        if (! hasAutoCenteredRef.current) {
            hasAutoCenteredRef.current = true;
            window.requestAnimationFrame(() => autoCenterChain());
            previousConditionCountRef.current = payload.graph.conditionCount;

            return;
        }

        if (previousConditionCountRef.current !== payload.graph.conditionCount) {
            previousConditionCountRef.current = payload.graph.conditionCount;
            window.requestAnimationFrame(() => autoCenterChain(true));
        }
    }, [layoutBounds.maxX, layoutBounds.maxY, layoutBounds.minX, layoutBounds.minY, payload.graph.conditionCount]);

    useEffect(() => {
        const container = containerRef.current;

        if (! container) {
            return;
        }

        const handleWheel = (event: WheelEvent) => {
            event.preventDefault();
            event.stopPropagation();

            const delta = event.deltaY > 0 ? -0.08 : 0.08;

            applyViewport({
                ...viewport,
                zoom: clamp(viewport.zoom + delta, 0.5, 1.6),
            });
        };

        container.addEventListener('wheel', handleWheel, { passive: false });

        return () => {
            container.removeEventListener('wheel', handleWheel);
        };
    }, [onViewportChange, viewport]);

    const popoverBounds = useMemo(() => {
        if (! popoverGroupId) {
            return null;
        }

        return groupBoundsById[popoverGroupId] ?? null;
    }, [groupBoundsById, popoverGroupId]);

    const popoverPosition = useMemo(() => {
        if (! popoverBounds) {
            return null;
        }

        const containerWidth = containerRef.current?.clientWidth ?? 1280;
        const left = clamp(
            viewport.x + ((popoverBounds.minX + (popoverBounds.width / 2)) * viewport.zoom),
            (POPOVER_WIDTH / 2) + 24,
            containerWidth - (POPOVER_WIDTH / 2) - 24,
        );
        const top = viewport.y + ((popoverBounds.maxY + 20) * viewport.zoom);

        return { left, top };
    }, [popoverBounds, viewport]);

    const resolveEdgeAnchor = (anchorId: string, direction: 'from' | 'to'): AnchorPoint | null => {
        const directNode = nodesById.get(anchorId);

        if (directNode) {
            const { width, height: nodeHeight } = getNodeSize(directNode);

            return {
                x: direction === 'from' ? directNode.x + width : directNode.x,
                y: directNode.y + (nodeHeight / 2),
            };
        }

        const groupBounds = groupBoundsById[anchorId];

        if (! groupBounds) {
            return null;
        }

        return {
            x: direction === 'from' ? groupBounds.maxX : groupBounds.minX,
            y: groupBounds.centerY,
        };
    };

    const zoomBy = (delta: number): void => {
        applyViewport({
            ...viewport,
            zoom: clamp(viewport.zoom + delta, 0.5, 1.6),
        });
    };

    const beginGroupInteraction = (event: ReactMouseEvent, groupId: string): void => {
        event.stopPropagation();

        if (readOnly) {
            onSelectGroup?.(groupId);

            return;
        }

        const originPosition = groupPositions[groupId] ?? payload.graph.groupPositions[groupId];

        if (! originPosition) {
            onSelectGroup?.(groupId);

            return;
        }

        setDraggedGroup({
            groupId,
            startClientX: event.clientX,
            startClientY: event.clientY,
            originPosition,
            didMove: false,
        });
    };

    const finishGroupInteraction = (): void => {
        if (! draggedGroup) {
            return;
        }

        const currentPosition = groupPositions[draggedGroup.groupId] ?? draggedGroup.originPosition;

        if (draggedGroup.didMove) {
            onGroupPositionChange?.(draggedGroup.groupId, currentPosition);
        } else {
            onSelectGroup?.(draggedGroup.groupId);
        }

        setDraggedGroup(null);
    };

    return (
        <section className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-[1.2rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3">
                <div className="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        onClick={() => setShowHelp((current) => ! current)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="עזרה על zoom וניווט"
                    >
                        ?
                    </button>
                    <button
                        type="button"
                        onClick={() => autoCenterChain()}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                    >
                        Reset
                    </button>
                    <button
                        type="button"
                        onClick={() => autoCenterChain()}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                    >
                        Fit
                    </button>
                    <button
                        type="button"
                        onClick={() => zoomBy(-0.1)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                    >
                        -
                    </button>
                    <button
                        type="button"
                        onClick={() => zoomBy(0.1)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                    >
                        +
                    </button>
                    {! readOnly ? (
                        <button
                            type="button"
                            onClick={onAddCondition}
                            disabled={! payload.editor?.canAddCondition}
                            className="rounded-full bg-[color:var(--sabo-brand-primary)] px-4 py-2 text-xs font-semibold text-[color:var(--sabo-text-on-brand)] transition disabled:cursor-not-allowed disabled:opacity-40"
                        >
                            הוסף תנאי
                        </button>
                    ) : null}
                    <div className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]">
                        {payload.graph.conditionCount}/{payload.graph.maxConditionCount} תנאים
                    </div>
                </div>

                <div className="text-[0.68rem] uppercase tracking-[0.24em] text-[color:var(--sabo-text-muted)]">
                    Canvas
                </div>
            </div>

            {showHelp ? (
                <div className="rounded-[1.15rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                    גלגלת או `+ / -` לזום, `F` ל־Fit, `0` ל־Reset. אפשר לגרור רק את קבוצת התנאי כיחידה אחת.
                </div>
            ) : null}

            <div
                ref={containerRef}
                tabIndex={0}
                onKeyDown={(event) => {
                    if (event.key === '+' || event.key === '=') {
                        event.preventDefault();
                        zoomBy(0.1);
                    }

                    if (event.key === '-') {
                        event.preventDefault();
                        zoomBy(-0.1);
                    }

                    if (event.key === '0') {
                        event.preventDefault();
                        autoCenterChain();
                    }

                    if (event.key.toLowerCase() === 'f') {
                        event.preventDefault();
                        autoCenterChain();
                    }
                }}
                onMouseDown={(event) => {
                    const target = event.target as HTMLElement | null;

                    if (target?.closest('[data-workflow-interactive="true"]')) {
                        return;
                    }

                    onSelectGroup?.(null);
                    setPanOrigin({
                        x: event.clientX,
                        y: event.clientY,
                        viewportX: viewport.x,
                        viewportY: viewport.y,
                    });
                }}
                onMouseMove={(event) => {
                    if (draggedGroup) {
                        const deltaX = (event.clientX - draggedGroup.startClientX) / viewport.zoom;
                        const deltaY = (event.clientY - draggedGroup.startClientY) / viewport.zoom;
                        const nextPosition = {
                            x: draggedGroup.originPosition.x + deltaX,
                            y: draggedGroup.originPosition.y + deltaY,
                        };

                        setGroupPositions((current) => ({
                            ...current,
                            [draggedGroup.groupId]: nextPosition,
                        }));
                        setDraggedGroup((current) => current === null
                            ? null
                            : {
                                ...current,
                                didMove: current.didMove || Math.abs(deltaX) > 3 || Math.abs(deltaY) > 3,
                            });

                        return;
                    }

                    if (! panOrigin) {
                        return;
                    }

                    applyViewport({
                        ...viewport,
                        x: panOrigin.viewportX + (event.clientX - panOrigin.x),
                        y: panOrigin.viewportY + (event.clientY - panOrigin.y),
                    });
                }}
                onMouseUp={() => {
                    setPanOrigin(null);
                    finishGroupInteraction();
                }}
                onMouseLeave={() => {
                    setPanOrigin(null);
                    finishGroupInteraction();
                }}
                className="relative overflow-hidden rounded-[1.6rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel-strong)] focus:outline-none"
                style={{ height, touchAction: 'none' }}
            >
                <div
                    className="pointer-events-none absolute inset-0"
                    style={{
                        backgroundImage:
                            'linear-gradient(to right, var(--sabo-workflow-canvas-grid) 1px, transparent 1px), linear-gradient(to bottom, var(--sabo-workflow-canvas-grid) 1px, transparent 1px)',
                        backgroundSize: '48px 48px',
                    }}
                />

                <div
                    className="absolute inset-0 origin-top-left"
                    style={{
                        transform: `translate(${viewport.x}px, ${viewport.y}px) scale(${viewport.zoom})`,
                    }}
                >
                    <svg className="pointer-events-none absolute left-0 top-0 h-[960px] w-[4800px] overflow-visible">
                        <defs>
                            <marker
                                id="feature-toggle-canvas-arrow"
                                markerHeight="8"
                                markerWidth="8"
                                orient="auto-start-reverse"
                                refX="7"
                                refY="4"
                                viewBox="0 0 8 8"
                            >
                                <path d="M 0 0 L 8 4 L 0 8 z" fill="var(--sabo-workflow-arrow)" />
                            </marker>
                        </defs>

                        {payload.graph.edges.map((edge: FeatureToggleGraphEdge) => {
                            const start = resolveEdgeAnchor(edge.from, 'from');
                            const end = resolveEdgeAnchor(edge.to, 'to');

                            if (! start || ! end) {
                                return null;
                            }

                            return (
                                <path
                                    key={edge.id}
                                    d={buildEdgePath(start, end)}
                                    fill="none"
                                    markerEnd="url(#feature-toggle-canvas-arrow)"
                                    stroke="var(--sabo-workflow-arrow)"
                                    strokeWidth="2.8"
                                />
                            );
                        })}
                    </svg>

                    {Object.entries(groupBoundsById).map(([groupId, bounds]) => {
                        const isSelected = selectedGroupId === groupId;

                        return (
                            <button
                                type="button"
                                key={groupId}
                                onMouseDown={(event) => beginGroupInteraction(event, groupId)}
                                onClick={() => onSelectGroup?.(groupId)}
                                data-workflow-interactive="true"
                                className="absolute block rounded-[1.9rem] border bg-transparent text-right transition"
                                style={{
                                    transform: `translate(${bounds.minX}px, ${bounds.minY}px)`,
                                    width: bounds.width,
                                    height: bounds.height,
                                    borderColor: isSelected
                                        ? 'var(--sabo-workflow-group-selected-border)'
                                        : 'var(--sabo-workflow-group-border)',
                                    background: isSelected
                                        ? 'var(--sabo-workflow-group-selected-bg)'
                                        : 'var(--sabo-workflow-group-bg)',
                                    boxShadow: isSelected
                                        ? 'var(--sabo-workflow-group-selected-shadow)'
                                        : 'var(--sabo-workflow-group-shadow)',
                                    cursor: readOnly ? 'default' : 'grab',
                                    zIndex: isSelected ? 2 : 1,
                                }}
                            >
                                <span className="absolute right-5 top-5 rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-1 text-[0.68rem] font-semibold tracking-[0.16em] text-[color:var(--sabo-text-secondary)]">
                                    תנאי {getConditionIndex(groupId)}
                                </span>
                            </button>
                        );
                    })}

                    {translatedNodes.map((node) => {
                        const { width, height: nodeHeight } = getNodeSize(node);
                        const toneStyle = resolveNodeToneStyle(node);
                        const isSelected = node.groupId !== undefined && node.groupId === selectedGroupId;

                        return (
                            <button
                                type="button"
                                key={node.id}
                                onMouseDown={node.groupId ? (event) => beginGroupInteraction(event, node.groupId as string) : undefined}
                                onClick={node.groupId ? () => onSelectGroup?.(node.groupId ?? null) : undefined}
                                data-workflow-interactive={node.groupId ? 'true' : undefined}
                                className="absolute rounded-[1.38rem] border px-6 py-5 text-right transition"
                                style={{
                                    width,
                                    minHeight: nodeHeight,
                                    transform: `translate(${node.x}px, ${node.y}px)`,
                                    borderColor: toneStyle.border,
                                    background: toneStyle.background,
                                    color: toneStyle.text,
                                    boxShadow: isSelected
                                        ? `0 0 0 2px ${toneStyle.border}`
                                        : '0 0 0 1px var(--sabo-border-soft)',
                                    cursor: node.groupId && ! readOnly ? 'grab' : 'default',
                                    zIndex: isSelected ? 3 : 2,
                                }}
                            >
                                <span className="block text-[0.64rem] uppercase tracking-[0.3em] text-[color:var(--sabo-text-muted)]">
                                    {node.title}
                                </span>
                                <span className="mt-4 block text-base font-semibold leading-7 text-[color:var(--sabo-text-strong)]">
                                    {node.subtitle}
                                </span>
                            </button>
                        );
                    })}
                </div>

                {popoverGroupId && popoverContent && popoverPosition ? (
                    <div
                        className="absolute z-20"
                        style={{
                            left: popoverPosition.left,
                            top: popoverPosition.top,
                            transform: 'translateX(-50%)',
                        }}
                    >
                        <div
                            data-workflow-interactive="true"
                            className="relative rounded-[1.35rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel)] p-4 shadow-[var(--sabo-shadow-raised)]"
                            style={{ width: `min(92vw, ${POPOVER_WIDTH}px)` }}
                        >
                            <button
                                type="button"
                                onClick={onClosePopover}
                                className="absolute left-3 top-3 rounded-full border border-[color:var(--sabo-border-soft)] px-2.5 py-1 text-[0.68rem] font-semibold text-[color:var(--sabo-text-secondary)]"
                            >
                                סגור
                            </button>
                            {popoverContent}
                        </div>
                    </div>
                ) : null}
            </div>
        </section>
    );
}
