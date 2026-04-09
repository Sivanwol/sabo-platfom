export interface FeatureTogglePreviewSegment {
    key: 'business' | 'delivery' | 'staff' | 'unmatched';
    label: string;
    count: number;
}

export interface FeatureTogglePreviewStat {
    label: string;
    value: string;
}

export type FeatureToggleGraphNodeType =
    | 'start'
    | 'end'
    | 'condition_source'
    | 'condition_operator'
    | 'condition_value';

export type FeatureToggleGraphNodeTone = 'start' | 'end' | 'source' | 'operator' | 'value';

export interface FeatureToggleGraphNode {
    id: string;
    type: FeatureToggleGraphNodeType;
    tone: FeatureToggleGraphNodeTone;
    title: string;
    subtitle: string;
    description: string;
    badges: string[];
    summary: string[];
    x: number;
    y: number;
    groupId?: string;
    filterIndex?: number;
    connector?: string;
}

export interface FeatureToggleGraphEdge {
    id: string;
    from: string;
    to: string;
    tone: 'chain';
}

export interface FeatureToggleGraphValidationIssue {
    id: string;
    title: string;
    message: string;
    step: string;
    path: string;
    nodeId?: string | null;
}

export interface FeatureToggleEditorOption {
    value: string;
    label: string;
    description?: string;
    scope?: string;
}

export interface FeatureToggleEditorUser {
    id: string;
    name: string;
    email: string;
    role: string;
    status: string;
}

export interface FeatureTogglePreviewPayload {
    key: string;
    description: string | null;
    status: 'idle' | 'loading' | 'ready' | 'error';
    error: string | null;
    audience: {
        eligibleCount: number;
        matchedCount: number;
        matchedPercentage: number;
        isGlobal: boolean;
        segments: FeatureTogglePreviewSegment[];
        breakdownRows: FeatureTogglePreviewStat[];
    };
    metrics: FeatureTogglePreviewStat[];
    graph: {
        status: 'idle' | 'loading' | 'ready' | 'error';
        headline: string;
        summary: string;
        hint: string;
        conditionCount: number;
        maxConditionCount: number;
        nodeCount: number;
        startNodeId: string;
        endNodeId: string;
        viewport: {
            x: number;
            y: number;
            zoom: number;
        };
        selectedGroupId: string | null;
        groupPositions: Record<string, {
            x: number;
            y: number;
        }>;
        nodes: FeatureToggleGraphNode[];
        edges: FeatureToggleGraphEdge[];
        validationIssues: FeatureToggleGraphValidationIssue[];
    };
    details: {
        rules: FeatureTogglePreviewStat[];
    };
    editor?: {
        readOnly: boolean;
        selectedGroupId: string | null;
        canAddCondition: boolean;
        selectedAudiencePresets: string[];
        audiencePresetOptions: FeatureToggleEditorOption[];
        conditionSourceOptions: FeatureToggleEditorOption[];
        logicOptions: FeatureToggleEditorOption[];
        operatorOptions: FeatureToggleEditorOption[];
        selectedUsers: FeatureToggleEditorUser[];
        userSearchResults: FeatureToggleEditorUser[];
        selectedUserSearch: string;
        csvSummary: {
            storedCount: number;
            helper: string;
        };
        filters: Array<Record<string, unknown>>;
    };
}

export type FeatureTogglePreviewVariant = 'wizard' | 'modal';
