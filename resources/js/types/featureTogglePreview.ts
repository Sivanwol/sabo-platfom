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
    | 'base_audience'
    | 'explicit_users'
    | 'csv_emails'
    | 'condition_source'
    | 'condition_logic'
    | 'condition_value'
    | 'result';

export type FeatureToggleGraphNodeTone = 'base' | 'manual' | 'source' | 'logic' | 'value' | 'result';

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
    group?: number;
    filterIndex?: number;
    logic?: string;
}

export interface FeatureToggleGraphEdge {
    id: string;
    from: string;
    to: string;
    label: string;
    tone: 'base' | 'manual' | 'source' | 'logic' | 'value';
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
        viewport: {
            x: number;
            y: number;
            zoom: number;
        };
        selectedNodeId: string;
        nodes: FeatureToggleGraphNode[];
        edges: FeatureToggleGraphEdge[];
        validationIssues: FeatureToggleGraphValidationIssue[];
    };
    details: {
        rules: FeatureTogglePreviewStat[];
    };
    editor?: {
        readOnly: boolean;
        selectedNodeId: string;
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
