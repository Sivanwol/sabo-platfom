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
        nodeCount: 10,
        viewport: { x: 0, y: 0, zoom: 1 },
        selectedNodeId: 'result-node',
        nodes: [
            {
                id: 'base-audience',
                type: 'base_audience',
                tone: 'base',
                title: 'Base Audience',
                subtitle: 'כל המשתמשים העסקיים',
                description: 'מכאן מתחיל קהל הבסיס.',
                badges: ['1 קבוצות'],
                summary: ['כל המשתמשים העסקיים'],
                x: 40,
                y: 170,
            },
            {
                id: 'explicit-users',
                type: 'explicit_users',
                tone: 'manual',
                title: 'Explicit Users',
                subtitle: '2 משתמשים',
                description: 'משתמשים שנכנסים ידנית לקהל.',
                badges: ['מקור ידני'],
                summary: ['2 משתמשים מפורשים'],
                x: 280,
                y: 48,
            },
            {
                id: 'csv-emails',
                type: 'csv_emails',
                tone: 'manual',
                title: 'CSV Emails',
                subtitle: '1 כתובות',
                description: 'כתובות שמצטרפות לקהל מתוך CSV.',
                badges: ['מקור CSV'],
                summary: ['1 כתובות שמורות'],
                x: 280,
                y: 296,
            },
            {
                id: 'condition-1-source',
                type: 'condition_source',
                tone: 'source',
                title: 'תנאי 1 · מקור',
                subtitle: 'Role',
                description: 'מהו המקור שממנו לוקחים את הנתון להשוואה.',
                badges: ['Source'],
                summary: ['entity: users', 'field: Role'],
                x: 620,
                y: 72,
                filterIndex: 0,
                group: 1,
            },
            {
                id: 'condition-1-logic',
                type: 'condition_logic',
                tone: 'logic',
                logic: 'AND',
                title: 'תנאי 1 · לוגיקה',
                subtitle: 'AND',
                description: 'איך התנאי הזה מתחבר למסלול הקיים.',
                badges: ['וגם'],
                summary: ['וגם Role = admin'],
                x: 790,
                y: 220,
                filterIndex: 0,
                group: 1,
            },
            {
                id: 'condition-1-value',
                type: 'condition_value',
                tone: 'value',
                title: 'תנאי 1 · בדיקה',
                subtitle: '= admin',
                description: 'מול איזה ערך ואיזה סוג בדיקה רצים בפועל.',
                badges: ['='],
                summary: ['value: admin'],
                x: 960,
                y: 72,
                filterIndex: 0,
                group: 1,
            },
            {
                id: 'result-node',
                type: 'result',
                tone: 'result',
                title: 'Result',
                subtitle: '8 / 12',
                description: 'כאן רואים את גודל הקהל הסופי אחרי כל מקורות הכניסה והבדיקות.',
                badges: ['66.67%'],
                summary: ['8 משתמשים יקבלו את הפיצ׳ר כרגע.', 'מבוסס תנאי גישה'],
                x: 1660,
                y: 170,
            },
        ],
        edges: [
            { id: 'base-anchor', from: 'base-audience', to: 'condition-1-source', label: 'קהל בסיס', tone: 'base' },
            { id: 'explicit-anchor', from: 'explicit-users', to: 'condition-1-source', label: 'תוספת ידנית', tone: 'manual' },
            { id: 'csv-anchor', from: 'csv-emails', to: 'condition-1-source', label: 'תוספת CSV', tone: 'manual' },
            { id: 'condition-1-source-logic', from: 'condition-1-source', to: 'condition-1-logic', label: 'מה בודקים', tone: 'source' },
            { id: 'condition-1-logic-value', from: 'condition-1-logic', to: 'condition-1-value', label: 'AND', tone: 'logic' },
            { id: 'condition-1-value-next', from: 'condition-1-value', to: 'result-node', label: 'תוצאה', tone: 'value' },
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
        expect(screen.getAllByText('Base Audience').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Explicit Users').length).toBeGreaterThan(0);
        expect(screen.getAllByText('CSV Emails').length).toBeGreaterThan(0);
        expect(screen.getAllByText('Result').length).toBeGreaterThan(0);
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
        expect(screen.getAllByText('Result').length).toBeGreaterThan(0);
    });
});
