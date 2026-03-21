<?php

namespace App\Actions\Users;

use App\Enums\BanType;
use App\Enums\RestrictionIdentifierType;
use App\Enums\RestrictionType;
use App\Models\AccessRestrictionCase;
use App\Models\AccessRestrictionIdentifier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UpsertAccessRestrictionCaseAction
{
    public function __construct(private readonly RefreshAccessRestrictionsCacheAction $refreshAccessRestrictionsCacheAction, private readonly RecalculateUserRestrictionStateAction $recalculateUserRestrictionStateAction) {}

    /**
     * @param  array<int, string>  $emails
     * @param  array<int, string>  $phones
     * @param  array<int, string>  $ips
     */
    public function execute(
        ?AccessRestrictionCase $restrictionCase,
        ?User $targetUser,
        User $actorUser,
        RestrictionType $restrictionType,
        string $reason,
        array $emails = [],
        array $phones = [],
        array $ips = [],
        ?BanType $banType = null,
        ?\DateTimeInterface $startsAt = null,
        ?\DateTimeInterface $endsAt = null,
    ): AccessRestrictionCase {
        $normalizedEmails = $this->normalizeEmails($emails);
        $normalizedPhones = $this->normalizePhones($phones);
        $normalizedIps = $this->normalizeIps($ips);

        $this->guardIdentifierTypeCount(
            emails: $normalizedEmails,
            phones: $normalizedPhones,
            ips: $normalizedIps,
        );

        $restrictionCase = DB::transaction(function () use ($restrictionCase, $targetUser, $actorUser, $restrictionType, $reason, $normalizedEmails, $normalizedPhones, $normalizedIps, $banType, $startsAt, $endsAt): AccessRestrictionCase {
            $restrictionCase ??= new AccessRestrictionCase;

            $restrictionCase->fill([
                'user_id' => $targetUser?->getKey(),
                'restriction_type' => $restrictionType,
                'ban_type' => $restrictionType === RestrictionType::Ban ? $banType : null,
                'reason' => $reason,
                'starts_at' => $startsAt ?? now(),
                'ends_at' => $endsAt,
                'created_by_user_id' => $restrictionCase->exists ? $restrictionCase->created_by_user_id : $actorUser->getKey(),
                'revoked_at' => null,
                'revoked_by_user_id' => null,
            ])->save();

            $restrictionCase->identifiers()->delete();

            $this->createIdentifiers($restrictionCase, RestrictionIdentifierType::Email, $normalizedEmails);
            $this->createIdentifiers($restrictionCase, RestrictionIdentifierType::Phone, $normalizedPhones);
            $this->createIdentifiers($restrictionCase, RestrictionIdentifierType::Ip, $normalizedIps);

            if ($targetUser !== null) {
                $this->recalculateUserRestrictionStateAction->execute($targetUser);
            }

            return $restrictionCase->refresh()->load(['user', 'identifiers']);
        });

        $this->refreshAccessRestrictionsCacheAction->execute();

        return $restrictionCase;
    }

    /**
     * @param  array<int, string>  $emails
     * @param  array<int, string>  $phones
     * @param  array<int, string>  $ips
     */
    private function guardIdentifierTypeCount(array $emails, array $phones, array $ips): void
    {
        $filledTypes = collect([$emails, $phones, $ips])
            ->filter(fn (array $values): bool => $values !== [])
            ->count();

        if ($filledTypes < 2) {
            throw ValidationException::withMessages([
                'identifiers' => [__('backoffice.restrictions.validation.minimum_identifier_types')],
            ]);
        }
    }

    /**
     * @param  array<int, array{normalized: string, display: string}>  $values
     */
    private function createIdentifiers(AccessRestrictionCase $restrictionCase, RestrictionIdentifierType $identifierType, array $values): void
    {
        foreach ($values as $value) {
            AccessRestrictionIdentifier::query()->create([
                'case_id' => $restrictionCase->getKey(),
                'identifier_type' => $identifierType,
                'normalized_value' => $value['normalized'],
                'display_value' => $value['display'],
            ]);
        }
    }

    /**
     * @param  array<int, string>  $emails
     * @return array<int, array{normalized: string, display: string}>
     */
    private function normalizeEmails(array $emails): array
    {
        return collect($emails)
            ->map(fn (string $email): array => [
                'normalized' => str($email)->lower()->trim()->value(),
                'display' => str($email)->trim()->value(),
            ])
            ->filter(fn (array $email): bool => filter_var($email['normalized'], FILTER_VALIDATE_EMAIL) !== false)
            ->unique('normalized')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $phones
     * @return array<int, array{normalized: string, display: string}>
     */
    private function normalizePhones(array $phones): array
    {
        return collect($phones)
            ->map(function (string $phone): ?array {
                $normalized = preg_replace('/\D+/', '', $phone);

                if (blank($normalized)) {
                    return null;
                }

                return [
                    'normalized' => $normalized,
                    'display' => str($phone)->trim()->value(),
                ];
            })
            ->filter()
            ->unique('normalized')
            ->values()
            ->all();
    }

    /**
     * @param  array<int, string>  $ips
     * @return array<int, array{normalized: string, display: string}>
     */
    private function normalizeIps(array $ips): array
    {
        return collect($ips)
            ->map(fn (string $ip): array => [
                'normalized' => str($ip)->trim()->lower()->value(),
                'display' => str($ip)->trim()->value(),
            ])
            ->filter(fn (array $ip): bool => filter_var($ip['normalized'], FILTER_VALIDATE_IP) !== false)
            ->unique('normalized')
            ->values()
            ->all();
    }
}
