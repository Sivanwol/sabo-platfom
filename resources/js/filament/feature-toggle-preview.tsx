import { createRoot, type Root } from 'react-dom/client';

import FeatureTogglePreview from '@/Components/FeatureTogglePreview';
import FeatureToggleWorkflowEditor from '@/Components/FeatureToggleWorkflowEditor';
import type { FeatureTogglePreviewPayload, FeatureTogglePreviewVariant } from '@/types/featureTogglePreview';

interface MountedRenderer {
    kind: 'preview' | 'editor';
    root: Root;
}

interface FeatureToggleRenderResult {
    ok: boolean;
    buildSignature: string;
    error: string | null;
}

interface FeatureToggleRendererApi {
    buildSignature: string;
    mountPreview: (mountPoint: HTMLElement, payload: FeatureTogglePreviewPayload, variant?: FeatureTogglePreviewVariant) => FeatureToggleRenderResult;
    updatePreview: (mountPoint: HTMLElement, payload: FeatureTogglePreviewPayload, variant?: FeatureTogglePreviewVariant) => FeatureToggleRenderResult;
    mountWorkflowEditor: (mountPoint: HTMLElement, payload: FeatureTogglePreviewPayload, livewireId: string) => FeatureToggleRenderResult;
    updateWorkflowEditor: (mountPoint: HTMLElement, payload: FeatureTogglePreviewPayload, livewireId: string) => FeatureToggleRenderResult;
    unmount: (mountPoint: HTMLElement) => void;
}

declare global {
    interface Window {
        SaboFeatureToggleRenderer?: FeatureToggleRendererApi;
    }
}

const mountedRenderers = new Map<HTMLElement, MountedRenderer>();

function resolveFeatureToggleBuildSignature(): string {
    const matchingScript = Array.from(document.scripts).find((script) => script.src.includes('feature-toggle-preview'));

    if (! matchingScript?.src) {
        return 'feature-toggle-preview:unknown';
    }

    const assetName = matchingScript.src.split('/').pop();

    return assetName ?? 'feature-toggle-preview:unknown';
}

function cleanupUnmountedRenderers(): void {
    for (const [mountPoint, renderer] of mountedRenderers.entries()) {
        if (! document.body.contains(mountPoint)) {
            renderer.root.unmount();
            mountedRenderers.delete(mountPoint);
        }
    }
}

function ensureRoot(mountPoint: HTMLElement, kind: MountedRenderer['kind']): Root {
    cleanupUnmountedRenderers();

    const existingRenderer = mountedRenderers.get(mountPoint);

    if (existingRenderer?.kind === kind) {
        return existingRenderer.root;
    }

    if (existingRenderer) {
        existingRenderer.root.unmount();
        mountedRenderers.delete(mountPoint);
    }

    const root = createRoot(mountPoint);

    mountedRenderers.set(mountPoint, {
        kind,
        root,
    });

    return root;
}

function normalizeFeatureToggleRenderError(error: unknown, fallbackMessage: string): string {
    if (error instanceof Error && error.message !== '') {
        return error.message;
    }

    return fallbackMessage;
}

function renderPreview(
    mountPoint: HTMLElement,
    payload: FeatureTogglePreviewPayload,
    variant: FeatureTogglePreviewVariant = 'wizard',
): FeatureToggleRenderResult {
    try {
        const root = ensureRoot(mountPoint, 'preview');

        root.render(<FeatureTogglePreview payload={payload} variant={variant} />);

        return {
            ok: true,
            buildSignature: featureToggleRenderer.buildSignature,
            error: null,
        };
    } catch (error) {
        console.error('Failed to render feature toggle preview', error);

        return {
            ok: false,
            buildSignature: featureToggleRenderer.buildSignature,
            error: normalizeFeatureToggleRenderError(error, 'לא הצלחנו לטעון את תצוגת ה־workflow.'),
        };
    }
}

function renderWorkflowEditor(
    mountPoint: HTMLElement,
    payload: FeatureTogglePreviewPayload,
    livewireId: string,
): FeatureToggleRenderResult {
    try {
        const root = ensureRoot(mountPoint, 'editor');

        root.render(<FeatureToggleWorkflowEditor livewireId={livewireId} payload={payload} />);

        return {
            ok: true,
            buildSignature: featureToggleRenderer.buildSignature,
            error: null,
        };
    } catch (error) {
        console.error('Failed to render feature toggle workflow editor', error);

        return {
            ok: false,
            buildSignature: featureToggleRenderer.buildSignature,
            error: normalizeFeatureToggleRenderError(error, 'לא הצלחנו לטעון את עורך ה־workflow.'),
        };
    }
}

export function mountFeatureTogglePreview(
    mountPoint: HTMLElement,
    payload: FeatureTogglePreviewPayload,
    variant: FeatureTogglePreviewVariant = 'wizard',
): FeatureToggleRenderResult {
    return renderPreview(mountPoint, payload, variant);
}

export function mountFeatureToggleWorkflowEditor(
    mountPoint: HTMLElement,
    payload: FeatureTogglePreviewPayload,
    livewireId: string,
): FeatureToggleRenderResult {
    return renderWorkflowEditor(mountPoint, payload, livewireId);
}

export const featureToggleRenderer: FeatureToggleRendererApi = {
    buildSignature: resolveFeatureToggleBuildSignature(),
    mountPreview: renderPreview,
    updatePreview: renderPreview,
    mountWorkflowEditor: renderWorkflowEditor,
    updateWorkflowEditor: renderWorkflowEditor,
    unmount: (mountPoint: HTMLElement): void => {
        const existingRenderer = mountedRenderers.get(mountPoint);

        if (! existingRenderer) {
            return;
        }

        existingRenderer.root.unmount();
        mountedRenderers.delete(mountPoint);
    },
};

window.SaboFeatureToggleRenderer = featureToggleRenderer;
window.dispatchEvent(new CustomEvent('feature-toggle-renderer-ready', {
    detail: {
        buildSignature: featureToggleRenderer.buildSignature,
    },
}));
