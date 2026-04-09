<?php

namespace Tests\Unit\Support\FeatureToggles;

use App\Support\FeatureToggles\BuildFeatureTogglePreviewPayload;
use Tests\TestCase;

class BuildFeatureTogglePreviewPayloadTest extends TestCase
{
    public function test_it_builds_graph_payload_for_form_preview(): void
    {
        $payload = app(BuildFeatureTogglePreviewPayload::class)->fromFormPreview(
            preview: [
                'eligible_count' => 12,
                'matched_count' => 8,
                'matched_percentage' => 66.67,
                'breakdown' => [
                    'business' => 4,
                    'delivery' => 2,
                    'staff' => 2,
                ],
                'eligible_breakdown' => [
                    'business' => 6,
                    'delivery' => 3,
                    'staff' => 3,
                ],
                'csv_matched_users_count' => 1,
                'explicit_user_ids' => ['user-1', 'user-2'],
                'csv_emails' => ['first@example.com'],
                'is_global' => false,
            ],
            state: [
                'key' => 'TEST_V1',
                'description' => 'Preview payload',
                'audience_presets' => ['business_users'],
                'roles' => ['admin'],
                'statuses' => ['active'],
                'selected_user_ids' => ['user-1', 'user-2'],
                'existing_csv_emails' => ['first@example.com'],
                'advanced_filters' => [
                    [
                        'logic' => 'AND',
                        'scope' => 'users',
                        'field' => 'status',
                        'operator' => 'eq',
                        'value' => 'active',
                    ],
                ],
            ],
            status: 'ready',
            error: null,
        );

        self::assertSame('ready', $payload['status']);
        self::assertNull($payload['error']);
        self::assertSame('TEST_V1', $payload['key']);
        self::assertSame('ready', data_get($payload, 'graph.status'));
        self::assertSame(1, data_get($payload, 'graph.conditionCount'));
        self::assertSame(5, data_get($payload, 'graph.maxConditionCount'));
        self::assertCount(5, data_get($payload, 'graph.nodes'));
        self::assertSame('start', data_get($payload, 'graph.nodes.0.type'));
        self::assertSame('condition_source', data_get($payload, 'graph.nodes.1.type'));
        self::assertSame('condition_operator', data_get($payload, 'graph.nodes.2.type'));
        self::assertSame('condition_value', data_get($payload, 'graph.nodes.3.type'));
        self::assertSame('end', data_get($payload, 'graph.nodes.4.type'));
        self::assertSame('AND', data_get($payload, 'graph.nodes.2.connector'));
        self::assertSame('condition-1', data_get($payload, 'graph.selectedGroupId'));
        self::assertCount(4, data_get($payload, 'graph.edges', []));
        self::assertSame('start-node', data_get($payload, 'graph.edges.0.from'));
        self::assertSame('condition-1', data_get($payload, 'graph.edges.0.to'));
        self::assertSame('condition-1', data_get($payload, 'graph.edges.3.from'));
        self::assertSame('end-node', data_get($payload, 'graph.edges.3.to'));
        self::assertSame('סוף המסע', data_get($payload, 'graph.nodes.4.subtitle'));
    }

    public function test_it_keeps_error_state_in_payload_without_dropping_graph_structure(): void
    {
        $payload = app(BuildFeatureTogglePreviewPayload::class)->fromFormPreview(
            preview: [
                'eligible_count' => 0,
                'matched_count' => 0,
                'matched_percentage' => 0.0,
                'breakdown' => [
                    'business' => 0,
                    'delivery' => 0,
                    'staff' => 0,
                ],
                'eligible_breakdown' => [
                    'business' => 0,
                    'delivery' => 0,
                    'staff' => 0,
                ],
            ],
            state: [
                'key' => 'TEST_V1',
                'description' => null,
                'audience_presets' => [],
                'roles' => [],
                'statuses' => [],
                'selected_user_ids' => [],
                'existing_csv_emails' => [],
                'advanced_filters' => [],
            ],
            status: 'error',
            error: 'חישוב הקהל האחרון נכשל',
        );

        self::assertSame('error', $payload['status']);
        self::assertSame('חישוב הקהל האחרון נכשל', $payload['error']);
        self::assertSame('error', data_get($payload, 'graph.status'));
        self::assertCount(2, data_get($payload, 'graph.nodes'));
        self::assertSame('start', data_get($payload, 'graph.nodes.0.type'));
        self::assertSame('end', data_get($payload, 'graph.nodes.1.type'));
        self::assertNull(data_get($payload, 'graph.selectedGroupId'));
        self::assertCount(1, data_get($payload, 'graph.edges'));
        self::assertSame('start-node', data_get($payload, 'graph.edges.0.from'));
        self::assertSame('end-node', data_get($payload, 'graph.edges.0.to'));
        self::assertSame('סוף המסע', data_get($payload, 'graph.nodes.1.subtitle'));
    }
}
