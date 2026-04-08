import { Cell, Pie, PieChart, ResponsiveContainer, Tooltip } from 'recharts';

import FeatureToggleGraphCanvas from '@/Components/FeatureToggleGraphCanvas';
import type {
    FeatureTogglePreviewPayload,
    FeatureTogglePreviewSegment,
    FeatureTogglePreviewVariant,
} from '@/types/featureTogglePreview';

const SEGMENT_COLORS: Record<FeatureTogglePreviewSegment['key'], string> = {
    business: 'var(--sabo-brand-primary)',
    delivery: 'var(--sabo-status-success, #4fa37b)',
    staff: 'var(--sabo-status-info, #5ea8ff)',
    unmatched: 'var(--sabo-text-muted)',
};

export function buildChartSegments(payload: FeatureTogglePreviewPayload): Array<FeatureTogglePreviewSegment & { fill: string }> {
    return payload.audience.segments.map((segment) => ({
        ...segment,
        fill: SEGMENT_COLORS[segment.key],
    }));
}

interface FeatureTogglePreviewProps {
    payload: FeatureTogglePreviewPayload;
    variant?: FeatureTogglePreviewVariant;
}

export default function FeatureTogglePreview({
    payload,
    variant = 'wizard',
}: FeatureTogglePreviewProps) {
    const segments = buildChartSegments(payload);
    const description = payload.description?.trim() || 'עדיין לא נוסף תיאור פנימי לפיצ׳ר הזה.';
    const isCompact = variant === 'modal';

    return (
        <div className={`grid gap-5 ${isCompact ? 'xl:grid-cols-[minmax(0,1.2fr)_18rem]' : 'xl:grid-cols-[minmax(0,1.45fr)_19rem]'}`} dir="rtl">
            <section className="space-y-4 rounded-[1.5rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel)] p-5 shadow-[var(--sabo-shadow-soft)]">
                <div className="rounded-[1.35rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel-strong)] px-5 py-5">
                    <div className="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                        <div>
                            <div className="text-[0.68rem] uppercase tracking-[0.3em] text-[color:var(--sabo-brand-primary)]">Feature Key</div>
                            <div
                                className="mt-2 font-mono text-[1.75rem] font-semibold tracking-[0.05em] text-[color:var(--sabo-text-strong)]"
                                dir="ltr"
                            >
                                {payload.key || 'ללא מפתח'}
                            </div>
                        </div>

                        <div className="rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-2 text-xs font-medium text-[color:var(--sabo-text-secondary)]">
                            {payload.graph.headline}
                        </div>
                    </div>

                    <div className="mt-4 border-t border-[color:var(--sabo-border-soft)] pt-4 text-sm leading-7 text-[color:var(--sabo-text-primary)]">
                        {description}
                    </div>

                    {payload.error ? (
                        <div className="mt-4 rounded-[1.05rem] border border-rose-400/20 bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
                            {payload.error}
                        </div>
                    ) : null}
                </div>

                <FeatureToggleGraphCanvas
                    height={isCompact ? 420 : 480}
                    payload={payload}
                    readOnly
                    selectedNodeId={payload.graph.selectedNodeId || payload.graph.nodes[0]?.id || ''}
                />

                <div className="grid gap-3 lg:grid-cols-[minmax(0,1fr)_18rem]">
                    <div className="rounded-[1.35rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-4">
                        <div className="text-[0.68rem] uppercase tracking-[0.28em] text-[color:var(--sabo-brand-primary)]">כללים חיים</div>
                        <div className="mt-4 space-y-3">
                            {payload.details.rules.map((rule) => (
                                <div
                                    className="rounded-[1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-4 py-3"
                                    key={rule.label}
                                >
                                    <div className="text-[0.72rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">{rule.label}</div>
                                    <div className="mt-2 text-sm leading-7 text-[color:var(--sabo-text-primary)]">{rule.value}</div>
                                </div>
                            ))}
                        </div>
                    </div>

                    <div className="rounded-[1.35rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] p-4">
                        <div className="relative mx-auto h-40 w-full max-w-[12rem]">
                            <ResponsiveContainer width="100%" height="100%">
                                <PieChart>
                                    <Pie
                                        data={segments}
                                        cx="50%"
                                        cy="50%"
                                        dataKey="count"
                                        innerRadius={42}
                                        outerRadius={62}
                                        paddingAngle={3}
                                        stroke="rgba(255,255,255,0.08)"
                                        strokeWidth={2}
                                    >
                                        {segments.map((segment) => (
                                            <Cell key={segment.key} fill={segment.fill} />
                                        ))}
                                    </Pie>
                                    <Tooltip
                                        formatter={(value, _name, item) => [`${value ?? 0}`, String(item.payload.label ?? '')]}
                                        contentStyle={{
                                            background: 'var(--sabo-surface-panel-strong)',
                                            border: '1px solid var(--sabo-border-default)',
                                            borderRadius: '14px',
                                            color: 'var(--sabo-text-primary)',
                                        }}
                                        itemStyle={{ color: 'var(--sabo-text-primary)' }}
                                        labelStyle={{ color: 'var(--sabo-text-secondary)' }}
                                    />
                                </PieChart>
                            </ResponsiveContainer>

                            <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div className="rounded-full border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-panel)] px-5 py-3 text-center shadow-[var(--sabo-shadow-soft)]">
                                    <div className="text-[0.6rem] uppercase tracking-[0.28em] text-[color:var(--sabo-text-muted)]">match</div>
                                    <div className="mt-1 text-xl font-semibold text-[color:var(--sabo-text-strong)]">
                                        {payload.audience.matchedCount}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="mt-3 space-y-2">
                            {segments.map((segment) => (
                                <div className="flex items-center justify-between gap-3 text-xs" key={segment.key}>
                                    <div className="flex items-center gap-2 text-[color:var(--sabo-text-primary)]">
                                        <span
                                            aria-hidden="true"
                                            className="h-2.5 w-2.5 rounded-full"
                                            style={{ backgroundColor: segment.fill }}
                                        />
                                        <span>{segment.label}</span>
                                    </div>
                                    <span className="text-[color:var(--sabo-text-muted)]">{segment.count}</span>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <aside className="space-y-3 rounded-[1.5rem] border border-[color:var(--sabo-border-default)] bg-[color:var(--sabo-surface-panel-strong)] p-4 shadow-[var(--sabo-shadow-soft)]">
                <div className="grid gap-2">
                    <div className="rounded-[1.2rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3">
                        <div className="text-[0.68rem] text-[color:var(--sabo-text-muted)]">סך זכאים</div>
                        <div className="mt-1 text-2xl font-semibold text-[color:var(--sabo-text-strong)]">
                            {payload.audience.eligibleCount.toLocaleString()}
                        </div>
                    </div>
                    <div className="rounded-[1.2rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-3">
                        <div className="text-[0.68rem] text-[color:var(--sabo-text-muted)]">משתמשים שיקבלו את הפיצ׳ר</div>
                        <div className="mt-1 text-2xl font-semibold text-[color:var(--sabo-text-strong)]">
                            {payload.audience.matchedCount.toLocaleString()}
                        </div>
                        <div className="mt-1 text-xs font-medium text-[color:var(--sabo-brand-primary)]">
                            {payload.audience.matchedPercentage.toFixed(2)}%
                        </div>
                    </div>
                </div>

                {payload.metrics.map((metric) => (
                    <div
                        className="rounded-[1.1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-4"
                        key={metric.label}
                    >
                        <div className="text-[0.72rem] uppercase tracking-[0.2em] text-[color:var(--sabo-text-muted)]">{metric.label}</div>
                        <div className="mt-2 text-lg font-semibold text-[color:var(--sabo-text-strong)]">{metric.value}</div>
                    </div>
                ))}

                <div className="rounded-[1.1rem] border border-[color:var(--sabo-border-soft)] bg-[color:var(--sabo-surface-soft)] px-4 py-4 text-sm leading-7 text-[color:var(--sabo-text-secondary)]">
                    {payload.graph.hint}
                </div>
            </aside>
        </div>
    );
}
