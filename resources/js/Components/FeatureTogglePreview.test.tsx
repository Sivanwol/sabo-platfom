import type { ReactNode } from 'react';
import { render, screen } from '@testing-library/react';
import { describe, expect, it, vi } from 'vitest';

vi.mock('recharts', async (importOriginal) => {
    const actual = await importOriginal<typeof import('recharts')>();

    return {
        ...actual,
        ResponsiveContainer: ({ children }: { children: ReactNode }) => <div data-testid="responsive-container">{children}</div>,
    };
});

import FeatureTogglePreview, { buildChartSegments } from '@/Components/FeatureTogglePreview';
import type { FeatureTogglePreviewPayload } from '@/types/featureTogglePreview';

const payload: FeatureTogglePreviewPayload = {
    key: 'TEST_V1',
    description: 'תיאור לדוגמה',
    status: 'ready',
    error: null,
    audience: {
        eligibleCount: 12,
        matchedCount: 8,
        matchedPercentage: 66.67,
        isGlobal: false,
        segments: [
            { key: 'business', label: 'עסקי', count: 4 },
            { key: 'delivery', label: 'שליח', count: 2 },
            { key: 'staff', label: 'צוות', count: 2 },
            { key: 'unmatched', label: 'לא תואמים', count: 4 },
        ],
        breakdownRows: [
            { label: 'עסקי', value: '4 / 6' },
            { label: 'שליח', value: '2 / 3' },
            { label: 'צוות', value: '2 / 3' },
            { label: 'מצב גלובלי', value: 'לא' },
        ],
    },
    metrics: [
        { label: 'קבוצות בסיס', value: '1' },
        { label: 'משתמשים מפורשים', value: '2' },
        { label: 'CSV', value: '1 / 1' },
    ],
    graph: {
        status: 'ready',
        headline: 'Workflow עם 2 תנאים מתוך 5',
        summary: 'כל המשתמשים העסקיים · 2 משתמשים מפורשים · 1 כתובות מ-CSV · 2 תנאי access',
        hint: 'Zoom: גלגלת או +/- | Fit: F | Reset: 0',
        conditionCount: 2,
        maxConditionCount: 5,
        nodeCount: 5,
        startNodeId: 'start-node',
        endNodeId: 'end-node',
        viewport: { x: 0, y: 0, zoom: 1 },
        selectedGroupId: 'condition-1',
        groupPositions: {
            'condition-1': { x: 360, y: 162 },
        },
        nodes: [
            {
                id: 'start-node',
                type: 'start',
                tone: 'start',
                title: 'Start',
                subtitle: 'תחילת המסע',
                description: '',
                badges: [],
                summary: [],
                x: 120,
                y: 170,
            },
            {
                id: 'condition-1-source',
                type: 'condition_source',
                tone: 'source',
                title: 'Source',
                subtitle: 'Role',
                description: '',
                badges: [],
                summary: [],
                x: 394,
                y: 188,
                filterIndex: 0,
                groupId: 'condition-1',
            },
            {
                id: 'condition-1-operator',
                type: 'condition_operator',
                tone: 'operator',
                title: 'Operator',
                subtitle: 'AND',
                description: '',
                badges: [],
                summary: [],
                x: 668,
                y: 188,
                filterIndex: 0,
                groupId: 'condition-1',
                connector: 'AND',
            },
            {
                id: 'condition-1-value',
                type: 'condition_value',
                tone: 'value',
                title: 'Value',
                subtitle: '= admin',
                description: '',
                badges: [],
                summary: [],
                x: 886,
                y: 188,
                filterIndex: 0,
                groupId: 'condition-1',
            },
            {
                id: 'end-node',
                type: 'end',
                tone: 'end',
                title: 'End',
                subtitle: 'סוף המסע',
                description: '',
                badges: [],
                summary: [],
                x: 1352,
                y: 170,
            },
        ],
        edges: [
            { id: 'start-node-condition-1', from: 'start-node', to: 'condition-1', tone: 'chain' },
            { id: 'condition-1-source-condition-1-operator', from: 'condition-1-source', to: 'condition-1-operator', tone: 'chain' },
            { id: 'condition-1-operator-condition-1-value', from: 'condition-1-operator', to: 'condition-1-value', tone: 'chain' },
            { id: 'condition-1-end-node', from: 'condition-1', to: 'end-node', tone: 'chain' },
        ],
        validationIssues: [],
    },
    details: {
        rules: [
            { label: 'קבוצות בסיס', value: 'כל המשתמשים העסקיים' },
            { label: 'משתמשים מפורשים', value: '2 נבחרו ידנית' },
            { label: 'מסננים מתקדמים', value: 'כולל 2 תנאים' },
        ],
    },
};

describe('FeatureTogglePreview', () => {
    it('maps chart segments to visible colors and counts', () => {
        expect(buildChartSegments(payload)).toEqual([
            expect.objectContaining({ key: 'business', count: 4, fill: 'var(--sabo-brand-primary)' }),
            expect.objectContaining({ key: 'delivery', count: 2, fill: 'var(--sabo-status-success, #4fa37b)' }),
            expect.objectContaining({ key: 'staff', count: 2, fill: 'var(--sabo-status-info, #5ea8ff)' }),
            expect.objectContaining({ key: 'unmatched', count: 4, fill: 'var(--sabo-text-muted)' }),
        ]);
    });

    it('renders the graph-first review layout', () => {
        render(<FeatureTogglePreview payload={payload} />);

        expect(screen.getByText('TEST_V1')).toBeVisible();
        expect(screen.getByText('Workflow עם 2 תנאים מתוך 5')).toBeVisible();
        expect(screen.getAllByText('Start').length).toBeGreaterThan(0);
        expect(screen.getAllByText('End').length).toBeGreaterThan(0);
        expect(screen.queryByText('Base Audience')).toBeNull();
        expect(screen.getByText('Zoom: גלגלת או +/- | Fit: F | Reset: 0')).toBeVisible();
        expect(screen.getByText('מסננים מתקדמים')).toBeVisible();
        expect(screen.getByTestId('responsive-container')).toBeInTheDocument();
    });

    it('renders the empty description fallback', () => {
        render(<FeatureTogglePreview payload={{ ...payload, description: null }} variant="modal" />);

        expect(screen.getByText('עדיין לא נוסף תיאור פנימי לפיצ׳ר הזה.')).toBeVisible();
    });

    it('renders the inline error state without hiding the graph', () => {
        render(<FeatureTogglePreview payload={{ ...payload, status: 'error', error: 'חישוב הקהל האחרון נכשל' }} />);

        expect(screen.getByText('חישוב הקהל האחרון נכשל')).toBeVisible();
        expect(screen.getAllByText('End').length).toBeGreaterThan(0);
    });

    it('falls back to supported node tones when a legacy workflow payload is received', () => {
        const legacyPayload = {
            ...payload,
            graph: {
                ...payload.graph,
                nodes: payload.graph.nodes.map((node) => {
                    if (node.id !== 'condition-1-source') {
                        return node;
                    }

                    return {
                        ...node,
                        type: 'base_audience',
                        tone: undefined,
                    };
                }),
            },
        } as unknown as FeatureTogglePreviewPayload;

        render(<FeatureTogglePreview payload={legacyPayload} />);

        expect(screen.getAllByText('Start').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Role').length).toBeGreaterThan(0);
    });
});
