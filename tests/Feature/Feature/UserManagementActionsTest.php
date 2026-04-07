<?php

namespace Tests\Feature\Feature;

use App\Actions\Users\BanUserAction;
use App\Actions\Users\CreateUserInvitationsAction;
use App\Actions\Users\FreezeUserAction;
use App\Actions\Users\ImportAccessRestrictionCasesAction;
use App\Actions\Users\RefreshAccessRestrictionsCacheAction;
use App\Actions\Users\ResolveUserAccessRestrictionsAction;
use App\Actions\Users\SendUserMessageAction;
use App\Actions\Users\UnfreezeUserAction;
use App\Actions\Users\UpsertAccessRestrictionCaseAction;
use App\Enums\BanType;
use App\Enums\FreezeDuration;
use App\Enums\InvitationStatus;
use App\Enums\RestrictionIdentifierType;
use App\Enums\RestrictionType;
use App\Enums\TablePaginationOption;
use App\Enums\UserStatus;
use App\Filament\Resources\FeatureToggleResource\Pages\ListFeatureToggles;
use App\Filament\Resources\UserResource\Pages\ListUsers;
use App\Livewire\Backoffice\RestrictedUserCasesTable;
use App\Models\AccessRestrictionCase;
use App\Models\AccessRestrictionIdentifier;
use App\Models\RegistrationInvitation;
use App\Models\User;
use App\Models\UserProfile;
use App\Models\UserSubscription;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementActionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('session.domain', null);
    }

    public function test_users_index_shows_the_operational_columns_actions_and_tabs(): void
    {
        $admin = User::factory()->admin()->create();
        $deliveryUser = User::factory()->delivery()->create();
        UserProfile::query()->create([
            'user_id' => $deliveryUser->getKey(),
            'city' => 'Tel Aviv',
        ]);
        $olderSubscription = UserSubscription::query()->create([
            'user_id' => $deliveryUser->getKey(),
            'status' => 'PAUSED',
            'plan_type' => 'delivery_basic',
        ]);
        $olderSubscription->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->saveQuietly();

        $latestSubscription = UserSubscription::query()->create([
            'user_id' => $deliveryUser->getKey(),
            'status' => 'ACTIVE',
            'plan_type' => 'delivery_pro',
        ]);
        $latestSubscription->forceFill([
            'created_at' => now(),
            'updated_at' => now(),
        ])->saveQuietly();

        $response = $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/users');

        $response
            ->assertOk()
            ->assertSee(__('backoffice.users.fields.city'))
            ->assertSee(__('backoffice.users.fields.user_type'))
            ->assertSee(__('backoffice.users.fields.subscription_status'))
            ->assertSee(__('backoffice.users.fields.credits_count'))
            ->assertSee(__('backoffice.users.fields.active_deliveries_count'))
            ->assertSee(__('backoffice.users.fields.active_extensions_count'))
            ->assertSee(__('backoffice.users.actions.ban'))
            ->assertSee(__('backoffice.users.actions.freeze'))
            ->assertSee(__('backoffice.users.actions.view_card'))
            ->assertSee(__('backoffice.users.actions.send_message'))
            ->assertSee(__('backoffice.users.actions.invite'))
            ->assertSee(__('backoffice.users.tabs.active'))
            ->assertSee(__('backoffice.users.tabs.restricted'))
            ->assertSee('Tel Aviv')
            ->assertSee(__('backoffice.users.types.delivery'))
            ->assertSee(__('backoffice.users.subscription_statuses.active'));
    }

    public function test_backoffice_tables_use_standard_pagination_options_and_user_table_identity_columns_are_configured(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin);

        $usersTableComponent = Livewire::test(ListUsers::class);
        $usersTable = $usersTableComponent->instance()->getTable();
        $emailColumn = $usersTable->getColumn('email');
        $cityColumn = $usersTable->getColumn('profile.city');
        $userTypeColumn = $usersTable->getColumn('display_user_type');
        $longEmail = 'averylongemailaddressfortestingtruncation123456789@example.com';
        $columnNames = array_keys($usersTable->getColumns());

        $this->assertSame(TablePaginationOption::values(), $usersTable->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $usersTable->getDefaultPaginationPageOption());
        $this->assertSame(
            ['name', 'email', 'phone_number', 'display_user_type', 'profile.city'],
            array_slice($columnNames, 0, 5),
        );
        $this->assertTrue($usersTable->getColumn('name')->isSortable());
        $this->assertTrue($emailColumn->isSortable());
        $this->assertTrue($usersTable->getColumn('phone_number')->isSortable());
        $this->assertTrue($cityColumn->isSortable());
        $this->assertTrue($userTypeColumn->isSortable());
        $this->assertTrue($usersTable->getColumn('status')->isSortable());
        $this->assertSame(45, $emailColumn->getCharacterLimit());
        $this->assertTrue($emailColumn->isCopyable($longEmail));
        $this->assertSame('heroicon-o-clipboard-document', $emailColumn->getIcon($longEmail));
        $this->assertNull($emailColumn->getTooltip('short@example.com'));
        $this->assertSame($longEmail, $emailColumn->getTooltip($longEmail));
        $this->assertSame([], $cityColumn->getExtraCellAttributes());
        $this->assertSame(
            'sabo-users-sticky-col sabo-users-sticky-col-last',
            $userTypeColumn->getExtraCellAttributes()['class'] ?? null,
        );
        $this->assertArrayHasKey('sendBulkMessage', $usersTable->getFlatBulkActions());
        $this->assertSame(
            __('backoffice.users.actions.send_bulk_message'),
            $usersTable->getFlatBulkActions()['sendBulkMessage']->getLabel(),
        );

        $restrictedCasesTable = Livewire::test(RestrictedUserCasesTable::class)->instance()->getTable();
        $this->assertSame(TablePaginationOption::values(), $restrictedCasesTable->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $restrictedCasesTable->getDefaultPaginationPageOption());

        $featureTogglesTable = Livewire::test(ListFeatureToggles::class)->instance()->getTable();
        $this->assertSame(TablePaginationOption::values(), $featureTogglesTable->getPaginationPageOptions());
        $this->assertSame(TablePaginationOption::defaultValue(), $featureTogglesTable->getDefaultPaginationPageOption());
    }

    public function test_latest_subscription_relation_returns_the_most_recent_record_by_created_at(): void
    {
        $user = User::factory()->delivery()->create();

        $olderSubscription = UserSubscription::query()->create([
            'user_id' => $user->getKey(),
            'status' => 'PAUSED',
            'plan_type' => 'delivery_basic',
        ]);
        $olderSubscription->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->saveQuietly();

        $latestSubscription = UserSubscription::query()->create([
            'user_id' => $user->getKey(),
            'status' => 'ACTIVE',
            'plan_type' => 'delivery_pro',
        ]);
        $latestSubscription->forceFill([
            'created_at' => now(),
            'updated_at' => now(),
        ])->saveQuietly();

        $resolvedUser = User::query()
            ->with(['subscriptions' => fn ($query) => $query->latest('created_at')])
            ->findOrFail($user->getKey());

        $this->assertTrue($resolvedUser->relationLoaded('subscriptions'));
        $this->assertNotNull($resolvedUser->getLatestSubscriptionRecord());
        $this->assertNotSame($olderSubscription->getKey(), $resolvedUser->getLatestSubscriptionRecord()?->getKey());
        $this->assertSame($latestSubscription->getKey(), $resolvedUser->getLatestSubscriptionRecord()?->getKey());
    }

    public function test_user_card_renders_latest_subscription_without_uuid_aggregate_errors(): void
    {
        $admin = User::factory()->admin()->create();
        $deliveryUser = User::factory()->delivery()->create();

        $olderSubscription = UserSubscription::query()->create([
            'user_id' => $deliveryUser->getKey(),
            'status' => 'PAUSED',
            'plan_type' => 'delivery_basic',
        ]);
        $olderSubscription->forceFill([
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ])->saveQuietly();

        $latestSubscription = UserSubscription::query()->create([
            'user_id' => $deliveryUser->getKey(),
            'status' => 'ACTIVE',
            'plan_type' => 'delivery_pro',
        ]);
        $latestSubscription->forceFill([
            'created_at' => now(),
            'updated_at' => now(),
        ])->saveQuietly();

        $this
            ->actingAs($admin)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/users/'.$deliveryUser->getKey())
            ->assertOk()
            ->assertSee(__('backoffice.users.subscription_statuses.active'));
    }

    public function test_support_user_can_view_staff_member_but_cannot_open_the_edit_page(): void
    {
        $support = User::factory()->support()->create();
        $staffMember = User::factory()->admin()->create();

        $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/users/'.$staffMember->getKey())
            ->assertOk()
            ->assertSee($staffMember->name);

        $this
            ->actingAs($support)
            ->withServerVariables(['HTTP_HOST' => (string) config('platform.backoffice.domain')])
            ->get('http://'.config('platform.backoffice.domain').'/users/'.$staffMember->getKey().'/edit')
            ->assertForbidden();
    }

    public function test_send_user_message_action_logs_an_audit_entry(): void
    {
        Mail::fake();

        $actor = User::factory()->admin()->create();
        $target = User::factory()->delivery()->create();

        app(SendUserMessageAction::class)->execute(
            actorUser: $actor,
            targetUser: $target,
            subject: 'Operational update',
            body: 'A simple back-office message.',
        );

        $this->assertDatabaseHas('entity_audit_logs', [
            'actor_user_id' => $actor->getKey(),
            'entity_id' => $target->getKey(),
            'action_key' => 'user.message.sent',
        ]);
    }

    public function test_ban_action_creates_restriction_case_and_caches_lookup(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->business()->create([
            'phone_number' => '050-123-4567',
            'normalized_phone_number' => '0501234567',
        ]);

        $restrictionCase = app(BanUserAction::class)->execute(
            targetUser: $target,
            actorUser: $actor,
            banType: BanType::Temporary,
            reason: 'Fraud review',
            emails: [$target->email],
            phones: [$target->phone_number],
            ips: ['127.0.0.7'],
            endsAt: now()->addYears(3)->addDay(),
        );

        $target->refresh();

        $this->assertSame(UserStatus::Banned, $target->status);
        $this->assertTrue($target->banned);
        $this->assertTrue($target->blocked_from_login);
        $this->assertSame(RestrictionType::Ban, $restrictionCase->restriction_type);
        $this->assertDatabaseHas('access_restriction_cases', [
            'id' => $restrictionCase->getKey(),
            'user_id' => $target->getKey(),
            'reason' => 'Fraud review',
        ]);
        $this->assertDatabaseHas('access_restriction_identifiers', [
            'case_id' => $restrictionCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Email->value,
            'normalized_value' => $target->normalized_email,
        ]);
        $this->assertDatabaseHas('access_restriction_identifiers', [
            'case_id' => $restrictionCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Ip->value,
            'normalized_value' => '127.0.0.7',
        ]);
        $this->assertArrayHasKey(
            $target->normalized_email,
            app(RefreshAccessRestrictionsCacheAction::class)->getSnapshot()['emails'],
        );
    }

    public function test_orphan_restriction_case_blocks_login_resolution_by_identifiers(): void
    {
        $actor = User::factory()->admin()->create();

        app(UpsertAccessRestrictionCaseAction::class)->execute(
            restrictionCase: null,
            targetUser: null,
            actorUser: $actor,
            restrictionType: RestrictionType::Ban,
            reason: 'Orphan block',
            emails: ['blocked@sabo.com'],
            phones: ['0501112233'],
            ips: ['127.0.0.9'],
            banType: BanType::Permanent,
        );

        $this->assertTrue(app(ResolveUserAccessRestrictionsAction::class)->execute(
            email: 'blocked@sabo.com',
            phoneNumber: '050-111-2233',
            ipAddress: '127.0.0.9',
        ));
    }

    public function test_expired_restriction_case_does_not_block_login_resolution(): void
    {
        $expiredCase = AccessRestrictionCase::query()->create([
            'restriction_type' => RestrictionType::Ban,
            'ban_type' => BanType::Temporary,
            'reason' => 'Expired restriction',
            'starts_at' => now()->subYears(4),
            'ends_at' => now()->subDay(),
        ]);

        AccessRestrictionIdentifier::query()->create([
            'case_id' => $expiredCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Email,
            'normalized_value' => 'expired@sabo.com',
            'display_value' => 'expired@sabo.com',
        ]);
        AccessRestrictionIdentifier::query()->create([
            'case_id' => $expiredCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Phone,
            'normalized_value' => '0501112233',
            'display_value' => '0501112233',
        ]);

        Cache::forget(RefreshAccessRestrictionsCacheAction::CACHE_KEY);

        $this->assertFalse(app(ResolveUserAccessRestrictionsAction::class)->execute(
            email: 'expired@sabo.com',
            phoneNumber: '050-111-2233',
        ));
    }

    public function test_freeze_and_unfreeze_actions_update_user_access_state(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->delivery()->create([
            'phone_number' => '052-222-3344',
            'normalized_phone_number' => '0522223344',
        ]);

        app(FreezeUserAction::class)->execute(
            targetUser: $target,
            actorUser: $actor,
            freezeDuration: FreezeDuration::HalfYear,
            reason: 'Subscription dispute',
            emails: [$target->email],
            phones: [$target->phone_number],
        );

        $target->refresh();

        $this->assertSame(UserStatus::Frozen, $target->status);
        $this->assertTrue($target->is_frozen);
        $this->assertTrue($target->blocked_from_login);
        $this->assertNotNull($target->frozen_until);

        app(UnfreezeUserAction::class)->execute(
            targetUser: $target,
            actorUser: $actor,
        );

        $target->refresh();

        $this->assertSame(UserStatus::Active, $target->status);
        $this->assertFalse($target->is_frozen);
        $this->assertFalse($target->blocked_from_login);
        $this->assertNull($target->frozen_until);
    }

    public function test_restriction_case_requires_at_least_two_identifier_types(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('backoffice.restrictions.validation.minimum_identifier_types'));

        $actor = User::factory()->admin()->create();

        app(UpsertAccessRestrictionCaseAction::class)->execute(
            restrictionCase: null,
            targetUser: null,
            actorUser: $actor,
            restrictionType: RestrictionType::Freeze,
            reason: 'Missing identifiers',
            emails: ['single@sabo.com'],
        );
    }

    public function test_restricted_user_cases_table_renders_orphan_case_details(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $restrictionCase = AccessRestrictionCase::query()->create([
            'restriction_type' => RestrictionType::Ban,
            'ban_type' => BanType::Permanent,
            'reason' => 'Known abusive pattern',
            'starts_at' => now()->subMinute(),
        ]);

        AccessRestrictionIdentifier::query()->create([
            'case_id' => $restrictionCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Email,
            'normalized_value' => 'orphan@sabo.com',
            'display_value' => 'orphan@sabo.com',
        ]);
        AccessRestrictionIdentifier::query()->create([
            'case_id' => $restrictionCase->getKey(),
            'identifier_type' => RestrictionIdentifierType::Ip,
            'normalized_value' => '127.0.0.44',
            'display_value' => '127.0.0.44',
        ]);

        Livewire::test(RestrictedUserCasesTable::class)
            ->assertSee('Known abusive pattern')
            ->assertSee('orphan@sabo.com')
            ->assertSee('127.0.0.44');
    }

    public function test_restricted_user_cases_table_shows_frozen_status_and_can_release_frozen_user(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('backoffice'));

        $admin = User::factory()->admin()->create();
        $target = User::factory()->delivery()->create([
            'phone_number' => '052-444-5566',
            'normalized_phone_number' => '0524445566',
        ]);

        $freezeCase = app(FreezeUserAction::class)->execute(
            targetUser: $target,
            actorUser: $admin,
            freezeDuration: FreezeDuration::OneMonth,
            reason: 'Cooling-off period',
            emails: [$target->email],
            phones: [$target->phone_number],
            ips: ['127.0.0.88'],
        );

        $target->refresh();

        $this->assertTrue($target->is_frozen);

        $this->actingAs($admin);

        Livewire::test(RestrictedUserCasesTable::class)
            ->assertSee('Cooling-off period')
            ->assertSee(__('backoffice.statuses.frozen'))
            ->assertSee(__('backoffice.restrictions.actions.release_frozen_user'));

        app(UnfreezeUserAction::class)->execute(
            targetUser: $target,
            actorUser: $admin,
        );

        $target->refresh();

        $this->assertFalse($target->is_frozen);
        $this->assertSame(UserStatus::Active, $target->status);
    }

    public function test_import_action_creates_restriction_case_from_csv(): void
    {
        $actor = User::factory()->admin()->create();
        $path = tempnam(sys_get_temp_dir(), 'restrictions');

        file_put_contents(
            $path,
            implode(PHP_EOL, [
                'user_id,restriction_type,ban_type,reason,starts_at,ends_at,emails,phones,ips',
                ',ban,temporary,Imported case,'.now()->toAtomString().','.now()->addYears(3)->toAtomString().',imported@sabo.com,0509876543,127.0.0.33',
            ]),
        );

        app(ImportAccessRestrictionCasesAction::class)->execute($path, $actor);

        $this->assertDatabaseHas('access_restriction_cases', [
            'reason' => 'Imported case',
            'restriction_type' => RestrictionType::Ban->value,
        ]);
        $this->assertDatabaseHas('access_restriction_identifiers', [
            'identifier_type' => RestrictionIdentifierType::Email->value,
            'normalized_value' => 'imported@sabo.com',
        ]);
    }

    public function test_create_user_invitations_creates_pending_records_for_valid_unique_emails_only(): void
    {
        $actor = User::factory()->admin()->create();
        User::factory()->create(['email' => 'existing@sabo.com', 'normalized_email' => 'existing@sabo.com']);
        RegistrationInvitation::query()->create([
            'email' => 'pending@sabo.com',
            'normalized_email' => 'pending@sabo.com',
            'status' => InvitationStatus::Pending,
            'token' => 'pending-token',
            'expires_at' => now()->addWeek(),
        ]);

        $createdInvitations = app(CreateUserInvitationsAction::class)->execute([
            'existing@sabo.com',
            'pending@sabo.com',
            'new-delivery@sabo.com',
            'new-delivery@sabo.com',
            'new-business@sabo.com',
        ], $actor);

        $this->assertCount(2, $createdInvitations);
        $this->assertDatabaseHas('registration_invitations', [
            'email' => 'new-delivery@sabo.com',
            'status' => InvitationStatus::Pending->value,
        ]);
        $this->assertDatabaseHas('registration_invitations', [
            'email' => 'new-business@sabo.com',
            'status' => InvitationStatus::Pending->value,
        ]);
    }
}
