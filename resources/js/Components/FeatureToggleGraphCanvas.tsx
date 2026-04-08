import { useEffect, useRef, useState } from 'react';

import type {
    FeatureToggleGraphEdge,
    FeatureToggleGraphNode,
    FeatureTogglePreviewPayload,
} from '@/types/featureTogglePreview';

const TONE_STYLES: Record<FeatureToggleGraphNode['tone'], { border: string; background: string; glow: string }> = {
    base: {
        border: 'var(--sabo-brand-primary)',
        background: 'color-mix(in srgb, var(--sabo-brand-primary) 14%, var(--sabo-surface-panel) 86%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-brand-primary) 24%, transparent)',
    },
    manual: {
        border: 'var(--sabo-status-info, #5ea8ff)',
        background: 'color-mix(in srgb, var(--sabo-status-info, #5ea8ff) 12%, var(--sabo-surface-panel) 88%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-status-info, #5ea8ff) 20%, transparent)',
    },
    source: {
        border: 'var(--sabo-text-secondary)',
        background: 'color-mix(in srgb, var(--sabo-surface-panel-strong) 72%, var(--sabo-brand-secondary) 28%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-text-secondary) 18%, transparent)',
    },
    logic: {
        border: 'var(--sabo-brand-primary-strong)',
        background: 'color-mix(in srgb, var(--sabo-brand-primary-soft) 36%, var(--sabo-surface-panel) 64%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-brand-primary-strong) 26%, transparent)',
    },
    value: {
        border: 'var(--sabo-status-success, #4fa37b)',
        background: 'color-mix(in srgb, var(--sabo-status-success, #4fa37b) 12%, var(--sabo-surface-panel) 88%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-status-success, #4fa37b) 20%, transparent)',
    },
    result: {
        border: 'var(--sabo-brand-primary)',
        background: 'color-mix(in srgb, var(--sabo-brand-primary) 18%, var(--sabo-surface-panel-strong) 82%)',
        glow: '0 0 0 1px color-mix(in srgb, var(--sabo-brand-primary) 26%, transparent)',
    },
};

const LOGIC_STYLES: Record<string, { border: string; background: string }> = {
    AND: { border: 'var(--sabo-brand-primary)', background: 'color-mix(in srgb, var(--sabo-brand-primary) 20%, transparent)' },
    OR: { border: 'var(--sabo-status-info, #5ea8ff)', background: 'color-mix(in srgb, var(--sabo-status-info, #5ea8ff) 18%, transparent)' },
    NOT: { border: '#d46c6c', background: 'rgba(212,108,108,0.14)' },
    NOR: { border: '#8c7a9a', background: 'rgba(140,122,154,0.15)' },
    XOR: { border: '#63b2a9', background: 'rgba(99,178,169,0.16)' },
};

const EDGE_STYLES: Record<FeatureToggleGraphEdge['tone'], string> = {
    base: 'var(--sabo-brand-primary)',
    manual: 'var(--sabo-status-info, #5ea8ff)',
    source: 'var(--sabo-text-secondary)',
    logic: 'var(--sabo-brand-primary-strong)',
    value: 'var(--sabo-status-success, #4fa37b)',
};

interface FeatureToggleGraphCanvasProps {
    payload: FeatureTogglePreviewPayload;
    selectedNodeId: string;
    onSelectNode?: (nodeId: string) => void;
    onViewportChange?: (viewport: { x: number; y: number; zoom: number }) => void;
    onAddCondition?: () => void;
    readOnly?: boolean;
    height?: number;
}

function getNodeSize(node: FeatureToggleGraphNode): { width: number; height: number } {
    if (node.type === 'condition_logic') {
        return { width: 148, height: 110 };
    }

    if (node.type === 'result') {
        return { width: 232, height: 124 };
    }

    return { width: 214, height: 118 };
}

function buildEdgePath(fromNode: FeatureToggleGraphNode, toNode: FeatureToggleGraphNode): string {
    const fromSize = getNodeSize(fromNode);
    const toSize = getNodeSize(toNode);
    const startX = fromNode.x + fromSize.width;
    const startY = fromNode.y + (fromSize.height / 2);
    const endX = toNode.x;
    const endY = toNode.y + (toSize.height / 2);
    const curve = Math.max((endX - startX) / 2, 60);

    return `M ${startX} ${startY} C ${startX + curve} ${startY}, ${endX - curve} ${endY}, ${endX} ${endY}`;
}

function getCanvasBounds(nodes: FeatureToggleGraphNode[]): { minX: number; minY: number; maxX: number; maxY: number } {
    const minX = Math.min(...nodes.map((node) => node.x));
    const minY = Math.min(...nodes.map((node) => node.y));
    const maxX = Math.max(...nodes.map((node) => node.x + getNodeSize(node).width));
    const maxY = Math.max(...nodes.map((node) => node.y + getNodeSize(node).height));

    return { minX, minY, maxX, maxY };
}

function getGroupBounds(nodes: FeatureToggleGraphNode[]): { minX: number; minY: number; maxX: number; maxY: number } {
    const bounds = getCanvasBounds(nodes);

    return {
        minX: bounds.minX - 28,
        minY: bounds.minY - 34,
        maxX: bounds.maxX + 28,
        maxY: bounds.maxY + 28,
    };
}

export default function FeatureToggleGraphCanvas({
    payload,
    selectedNodeId,
    onSelectNode,
    onViewportChange,
    onAddCondition,
    readOnly = false,
    height = 520,
}: FeatureToggleGraphCanvasProps) {
    const containerRef = useRef<HTMLDivElement | null>(null);
    const [viewport, setViewport] = useState(payload.graph.viewport);
    const [showHelp, setShowHelp] = useState(false);
    const [dragOrigin, setDragOrigin] = useState<{ x: number; y: number; viewportX: number; viewportY: number } | null>(null);
    const conditionGroups = Array.from(
        payload.graph.nodes.reduce((groups, node) => {
            if (node.group === undefined) {
                return groups;
            }

            const currentGroup = groups.get(node.group) ?? [];
            currentGroup.push(node);
            groups.set(node.group, currentGroup);

            return groups;
        }, new Map<number, FeatureToggleGraphNode[]>()),
    );

    useEffect(() => {
        setViewport(payload.graph.viewport);
    }, [payload.graph.viewport.x, payload.graph.viewport.y, payload.graph.viewport.zoom]);

    const updateViewport = (nextViewport: { x: number; y: number; zoom: number }) => {
        setViewport(nextViewport);
        onViewportChange?.(nextViewport);
    };

    const fitView = () => {
        const container = containerRef.current;

        if (! container || payload.graph.nodes.length === 0) {
            return;
        }

        const bounds = getCanvasBounds(payload.graph.nodes);
        const width = bounds.maxX - bounds.minX;
        const graphHeight = bounds.maxY - bounds.minY;
        const zoom = Math.max(0.48, Math.min(1.1, Math.min((container.clientWidth - 48) / width, (container.clientHeight - 48) / graphHeight)));

        updateViewport({
            zoom,
            x: ((container.clientWidth - (width * zoom)) / 2) - (bounds.minX * zoom),
            y: ((container.clientHeight - (graphHeight * zoom)) / 2) - (bounds.minY * zoom),
        });
    };

    const resetView = () => {
        updateViewport({ x: 0, y: 0, zoom: 1 });
    };

    const zoomBy = (delta: number) => {
        const nextZoom = Math.max(0.45, Math.min(1.6, viewport.zoom + delta));

        updateViewport({
            ...viewport,
            zoom: nextZoom,
        });
    };

    return (
        <section className="space-y-4">
            <div className="flex flex-wrap items-center justify-between gap-3 rounded-[1.2rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3">
                <div className="flex flex-wrap items-center gap-2">
                    <div className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]">
                        {payload.graph.conditionCount} / {payload.graph.maxConditionCount} תנאים
                    </div>
                    {! readOnly ? (
                        <button
                            type="button"
                            onClick={onAddCondition}
                            disabled={! payload.editor?.canAddCondition}
                            className="rounded-full bg-[color:var(--sabo-brand-primary)] px-4 py-2 text-xs font-semibold text-[color:var(--sabo-text-on-brand)] transition disabled:cursor-not-allowed disabled:opacity-40"
                            title="מוסיף תנאי חדש ל־canvas"
                        >
                            הוסף תנאי
                        </button>
                    ) : null}
                    <button
                        type="button"
                        onClick={() => zoomBy(0.1)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="Zoom in"
                    >
                        +
                    </button>
                    <button
                        type="button"
                        onClick={() => zoomBy(-0.1)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="Zoom out"
                    >
                        -
                    </button>
                    <button
                        type="button"
                        onClick={fitView}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="Fit view"
                    >
                        Fit
                    </button>
                    <button
                        type="button"
                        onClick={resetView}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="Reset view"
                    >
                        Reset
                    </button>
                    <button
                        type="button"
                        onClick={() => setShowHelp((current) => ! current)}
                        className="rounded-full border border-[color:var(--sabo-border-soft)] px-3 py-2 text-xs font-semibold text-[color:var(--sabo-text-secondary)]"
                        title="עזרה על zoom וניווט"
                    >
                        ?
                    </button>
                </div>
            </div>

            {showHelp ? (
                <div className="rounded-[1.15rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                    <div className="font-semibold text-[color:var(--sabo-text-strong)]">עזרה קצרה</div>
                    <div>גלגלת עכבר או כפתורי +/− לזום.</div>
                    <div>גרירה על הרקע מזיזה את הקנבס.</div>
                    <div>קיצורי מקלדת: `+`, `-`, `0`, `f`.</div>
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
                        resetView();
                    }

                    if (event.key.toLowerCase() === 'f') {
                        event.preventDefault();
                        fitView();
                    }
                }}
                onWheel={(event) => {
                    event.preventDefault();
                    zoomBy(event.deltaY > 0 ? -0.08 : 0.08);
                }}
                onMouseDown={(event) => {
                    if (event.target !== event.currentTarget) {
                        return;
                    }

                    setDragOrigin({
                        x: event.clientX,
                        y: event.clientY,
                        viewportX: viewport.x,
                        viewportY: viewport.y,
                    });
                }}
                onMouseMove={(event) => {
                    if (! dragOrigin) {
                        return;
                    }

                    updateViewport({
                        ...viewport,
                        x: dragOrigin.viewportX + (event.clientX - dragOrigin.x),
                        y: dragOrigin.viewportY + (event.clientY - dragOrigin.y),
                    });
                }}
                onMouseUp={() => setDragOrigin(null)}
                onMouseLeave={() => setDragOrigin(null)}
                className="relative overflow-hidden rounded-[1.6rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel-strong)]"
                style={{ height }}
            >
                <div
                    className="absolute inset-0"
                    style={{
                        backgroundImage:
                            'linear-gradient(to right, color-mix(in srgb, var(--sabo-border-soft) 60%, transparent) 1px, transparent 1px), linear-gradient(to bottom, color-mix(in srgb, var(--sabo-border-soft) 60%, transparent) 1px, transparent 1px)',
                        backgroundSize: '48px 48px',
                        opacity: 0.35,
                    }}
                />

                <div
                    className="absolute inset-0 origin-top-left"
                    style={{
                        transform: `translate(${viewport.x}px, ${viewport.y}px) scale(${viewport.zoom})`,
                    }}
                >
                    {payload.graph.nodes.length === 0 ? (
                        <div className="absolute inset-0 flex min-h-full items-center justify-center">
                            <div
                                className="w-full max-w-md rounded-[1.6rem] border border-dashed border-[color:var(--sabo-border-soft)] px-6 py-8 text-center shadow-[var(--sabo-shadow-soft)]"
                                style={{
                                    background: 'color-mix(in srgb, var(--sabo-surface-panel) 82%, transparent)',
                                }}
                            >
                                <div className="text-[0.72rem] uppercase tracking-[0.28em] text-[color:var(--sabo-brand-primary)]">Workflow</div>
                                <div className="mt-3 text-lg font-semibold text-[color:var(--sabo-text-strong)]">
                                    הקנבס ריק כרגע
                                </div>
                                <div className="mt-2 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                                    הוסף תנאי ראשון כדי ליצור קבוצה אחת של Source, Logic ו־Value.
                                </div>
                            </div>
                        </div>
                    ) : null}

                    {conditionGroups.map(([group, nodes]) => {
                        const bounds = getGroupBounds(nodes);

                        return (
                            <div
                                key={`condition-group-${group}`}
                                className="absolute rounded-[1.6rem] border border-[color:var(--sabo-border-soft)]"
                                style={{
                                    transform: `translate(${bounds.minX}px, ${bounds.minY}px)`,
                                    width: bounds.maxX - bounds.minX,
                                    height: bounds.maxY - bounds.minY,
                                    background: 'color-mix(in srgb, var(--sabo-surface-panel) 58%, transparent)',
                                }}
                            >
                                <div className="absolute right-4 top-4 rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel-strong)] px-3 py-1 text-[0.68rem] font-semibold tracking-[0.16em] text-[color:var(--sabo-text-secondary)]">
                                    תנאי {group}
                                </div>
                            </div>
                        );
                    })}

                    <svg className="pointer-events-none absolute left-0 top-0 h-[900px] w-[3200px] overflow-visible">
                        {payload.graph.edges.map((edge) => {
                            const fromNode = payload.graph.nodes.find((node) => node.id === edge.from);
                            const toNode = payload.graph.nodes.find((node) => node.id === edge.to);

                            if (! fromNode || ! toNode) {
                                return null;
                            }

                            const stroke = EDGE_STYLES[edge.tone];
                            const path = buildEdgePath(fromNode, toNode);
                            const fromSize = getNodeSize(fromNode);
                            const toSize = getNodeSize(toNode);
                            const labelX = ((fromNode.x + fromSize.width) + toNode.x) / 2;
                            const labelY = ((fromNode.y + (fromSize.height / 2)) + (toNode.y + (toSize.height / 2))) / 2 - 12;

                            return (
                                <g key={edge.id}>
                                    <path d={path} fill="none" stroke={stroke} strokeDasharray={edge.tone === 'manual' ? '7 8' : undefined} strokeWidth="2.25" />
                                    <rect x={labelX - 36} y={labelY - 13} width="72" height="24" rx="12" fill="var(--sabo-surface-panel-strong)" opacity="0.92" />
                                    <text
                                        x={labelX}
                                        y={labelY + 4}
                                        fill="var(--sabo-text-secondary)"
                                        fontSize="11"
                                        fontWeight="600"
                                        textAnchor="middle"
                                    >
                                        {edge.label}
                                    </text>
                                </g>
                            );
                        })}
                    </svg>

                    {payload.graph.nodes.map((node) => {
                        const { width, height: nodeHeight } = getNodeSize(node);
                        const toneStyle = TONE_STYLES[node.tone];
                        const isSelected = selectedNodeId === node.id;
                        const logicStyle = node.logic ? LOGIC_STYLES[node.logic] ?? LOGIC_STYLES.AND : null;

                        return (
                            <button
                                key={node.id}
                                type="button"
                                onClick={(event) => {
                                    event.stopPropagation();
                                    onSelectNode?.(node.id);
                                }}
                                className="absolute rounded-[1.3rem] border px-4 py-4 text-right transition"
                                style={{
                                    width,
                                    minHeight: nodeHeight,
                                    transform: `translate(${node.x}px, ${node.y}px)`,
                                    borderColor: logicStyle?.border ?? toneStyle.border,
                                    background: logicStyle?.background ?? toneStyle.background,
                                    boxShadow: isSelected
                                        ? `0 0 0 2px ${logicStyle?.border ?? toneStyle.border}, var(--sabo-shadow-raised)`
                                        : toneStyle.glow,
                                }}
                                title={node.description}
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <div className="text-[0.68rem] uppercase tracking-[0.24em] text-[color:var(--sabo-text-muted)]">
                                            {node.type.replaceAll('_', ' ')}
                                        </div>
                                        <div className="mt-2 text-base font-semibold text-[color:var(--sabo-text-strong)]">{node.title}</div>
                                        <div className="mt-2 text-sm font-medium text-[color:var(--sabo-text-secondary)]">{node.subtitle}</div>
                                    </div>

                                    {node.badges[0] ? (
                                        <div className="rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-1 text-[0.65rem] font-semibold tracking-[0.16em] text-[color:var(--sabo-text-secondary)]">
                                            {node.badges[0]}
                                        </div>
                                    ) : null}
                                </div>

                                <div className="mt-4 rounded-[0.95rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-3 py-2 text-xs leading-5 text-[color:var(--sabo-text-primary)]">
                                    {node.subtitle}
                                </div>
                            </button>
                        );
                    })}
                </div>
            </div>
        </section>
    );
}
