import { act } from 'react';
import { describe, expect, it, vi } from 'vitest';

import type { FeatureTogglePreviewPayload } from '@/types/featureTogglePreview';

const previewComponentLabel = 'preview-mounted';
const editorComponentLabel = 'editor-mounted';

vi.mock('@/Components/FeatureTogglePreview', () => ({
    default: ({ payload }: { payload: FeatureTogglePreviewPayload }) => (
        <div data-testid={previewComponentLabel}>{payload.key}</div>
    ),
}));

vi.mock('@/Components/FeatureToggleWorkflowEditor', () => ({
    default: ({ payload, livewireId }: { payload: FeatureTogglePreviewPayload; livewireId: string }) => (
        <div data-livewire-id={livewireId} data-testid={editorComponentLabel}>
            {payload.key}
        </div>
    ),
}));

import {
    featureToggleRenderer,
    mountFeatureTogglePreview,
    mountFeatureToggleWorkflowEditor,
} from '@/filament/feature-toggle-preview';

const payload: FeatureTogglePreviewPayload = {
    key: 'TEST_V1',
    description: 'Workflow payload',
    status: 'ready',
    error: null,
    audience: {
        eligibleCount: 3,
        matchedCount: 2,
        matchedPercentage: 66.67,
        isGlobal: false,
        segments: [
            { key: 'business', label: 'עסקי', count: 1 },
            { key: 'delivery', label: 'שליח', count: 0 },
            { key: 'staff', label: 'צוות', count: 1 },
            { key: 'unmatched', label: 'לא תואמים', count: 1 },
        ],
        breakdownRows: [],
    },
    metrics: [],
    graph: {
        status: 'ready',
        headline: 'Workflow',
        summary: 'summary',
        hint: 'hint',
        conditionCount: 1,
        maxConditionCount: 5,
        nodeCount: 4,
        startNodeId: 'start-node',
        endNodeId: 'end-node',
        viewport: { x: 0, y: 0, zoom: 1 },
        selectedGroupId: 'condition-1',
        groupPositions: {},
        nodes: [],
        edges: [],
        validationIssues: [],
    },
    details: {
        rules: [],
    },
};

describe('featureToggleRenderer', () => {
    it('exposes the renderer API globally', () => {
        expect(window.SaboFeatureToggleRenderer).toBe(featureToggleRenderer);
    });

    it('mounts and updates the workflow editor directly on the supplied mount point', async () => {
        const mountPoint = document.createElement('div');
        document.body.appendChild(mountPoint);

        await act(async () => {
            const initialResult = mountFeatureToggleWorkflowEditor(mountPoint, payload, 'lw-1');

            expect(initialResult.ok).toBe(true);
        });

        expect(mountPoint.textContent).toContain('TEST_V1');
        expect(mountPoint.querySelector(`[data-testid="${editorComponentLabel}"]`)).not.toBeNull();

        await act(async () => {
            const updateResult = mountFeatureToggleWorkflowEditor(mountPoint, {
                ...payload,
                key: 'UPDATED_V2',
            }, 'lw-1');

            expect(updateResult.ok).toBe(true);
        });

        expect(mountPoint.textContent).toContain('UPDATED_V2');
    });

    it('mounts the review preview directly on the supplied mount point', async () => {
        const mountPoint = document.createElement('div');
        document.body.appendChild(mountPoint);

        await act(async () => {
            const result = mountFeatureTogglePreview(mountPoint, payload, 'wizard');

            expect(result.ok).toBe(true);
        });

        expect(mountPoint.querySelector(`[data-testid="${previewComponentLabel}"]`)).not.toBeNull();
        expect(mountPoint.textContent).toContain('TEST_V1');
    });
});
