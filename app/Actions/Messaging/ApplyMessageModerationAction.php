<?php

namespace App\Actions\Messaging;

use App\Enums\MessageModerationEscalationAction;
use App\Enums\MessageModerationMatchType;
use App\Models\MessageModerationEvent;
use App\Models\SystemSetting;
use App\Models\User;

class ApplyMessageModerationAction
{
    /**
     * @return array{
     *     body: string,
     *     is_redacted: bool,
     *     summary: array<string, mixed>,
     *     hits: array<int, array<string, mixed>>
     * }
     */
    public function execute(string $body, User $actor): array
    {
        $settings = SystemSetting::query()->first();
        $rules = $settings?->messagingReportReactionRules() ?? config('messaging.report_reaction_defaults', []);
        $windowMinutes = (int) ($settings?->messaging_report_reaction_window_minutes ?? 1440);
        $hits = [];

        $sanitizedBody = $this->redactEmails($body, $hits);
        $sanitizedBody = $this->redactCards($sanitizedBody, $hits);
        $sanitizedBody = $this->redactPhones($sanitizedBody, $hits);

        $counts = collect($hits)
            ->countBy('match_type')
            ->all();

        $escalationsByType = [];

        foreach ($counts as $matchType => $count) {
            $rule = $rules[$matchType] ?? null;

            if (! is_array($rule) || ! ($rule['enabled'] ?? false)) {
                continue;
            }

            $recentCount = MessageModerationEvent::query()
                ->where('affected_user_id', $actor->getKey())
                ->where('match_type', $matchType)
                ->where('happened_at', '>=', now()->subMinutes($windowMinutes))
                ->sum('occurrences');

            if (($recentCount + $count) < (int) ($rule['threshold'] ?? PHP_INT_MAX)) {
                continue;
            }

            $resolvedAction = MessageModerationEscalationAction::tryFrom((string) ($rule['action'] ?? ''));

            if ($resolvedAction !== null) {
                $escalationsByType[$matchType] = $resolvedAction->value;
            }
        }

        foreach ($hits as &$hit) {
            $hit['escalation_action'] = $escalationsByType[$hit['match_type']] ?? null;
        }

        unset($hit);

        return [
            'body' => $sanitizedBody,
            'is_redacted' => $hits !== [],
            'summary' => [
                'counts' => $counts,
                'escalations' => $escalationsByType,
            ],
            'hits' => $hits,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $hits
     */
    private function redactEmails(string $body, array &$hits): string
    {
        return (string) preg_replace_callback(
            '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
            function (array $matches) use (&$hits): string {
                $hits[] = $this->buildHit(MessageModerationMatchType::Email, $matches[0]);

                return '[redacted:email]';
            },
            $body,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $hits
     */
    private function redactPhones(string $body, array &$hits): string
    {
        return (string) preg_replace_callback(
            '/(?<!\w)(?:\+?\d[\d\-\s\(\)]{7,}\d)(?!\w)/',
            function (array $matches) use (&$hits): string {
                $hits[] = $this->buildHit(MessageModerationMatchType::Phone, $matches[0]);

                return '[redacted:phone]';
            },
            $body,
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $hits
     */
    private function redactCards(string $body, array &$hits): string
    {
        return (string) preg_replace_callback(
            '/(?<!\d)(?:\d[ -]*?){13,19}(?!\d)/',
            function (array $matches) use (&$hits): string {
                if (! $this->looksLikePaymentCard($matches[0])) {
                    return $matches[0];
                }

                $hits[] = $this->buildHit(MessageModerationMatchType::Card, $matches[0]);

                return '[redacted:card]';
            },
            $body,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function buildHit(MessageModerationMatchType $matchType, string $value): array
    {
        return [
            'match_type' => $matchType->value,
            'matched_value_preview' => (string) str($value)->limit(12, '***'),
            'matched_value_hash' => hash('sha256', $value),
            'occurrences' => 1,
        ];
    }

    private function looksLikePaymentCard(string $value): bool
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';

        if (strlen($digits) < 13 || strlen($digits) > 19) {
            return false;
        }

        $sum = 0;
        $alternate = false;

        for ($index = strlen($digits) - 1; $index >= 0; $index--) {
            $number = (int) $digits[$index];

            if ($alternate) {
                $number *= 2;

                if ($number > 9) {
                    $number -= 9;
                }
            }

            $sum += $number;
            $alternate = ! $alternate;
        }

        return $sum % 10 === 0;
    }
}
