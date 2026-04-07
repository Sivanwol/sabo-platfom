<?php

namespace App\Models;

use App\Actions\Users\ResolveUserAccessRestrictionsAction;
use App\Enums\PersonaType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Notifications\PublicResetPasswordNotification;
use App\Notifications\PublicVerifyEmailNotification;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Lab404\Impersonate\Models\Impersonate;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use Authorizable;

    use HasApiTokens;
    use HasFactory;
    use HasRoles;
    use HasUuids;
    use Impersonate;
    use MustVerifyEmailTrait;
    use Notifiable;

    protected $fillable = [
        'email',
        'normalized_email',
        'name',
        'phone_number',
        'normalized_phone_number',
        'locale',
        'role',
        'status',
        'is_frozen',
        'banned',
        'blocked_from_login',
        'deleted_at',
        'deleted_by_user_id',
        'anonymized_at',
        'email_verified_at',
        'phone_verified_at',
        'frozen_at',
        'frozen_until',
        'frozen_reason',
        'frozen_by_user_id',
        'last_unfrozen_at',
        'last_unfrozen_by_user_id',
        'gdpr_delete_requested_at',
        'gdpr_delete_execute_at',
        'gdpr_delete_requested_by_user_id',
        'persona_type',
        'password',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'status' => UserStatus::class,
            'persona_type' => PersonaType::class,
            'is_frozen' => 'boolean',
            'banned' => 'boolean',
            'blocked_from_login' => 'boolean',
            'deleted_at' => 'datetime',
            'anonymized_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'frozen_at' => 'datetime',
            'frozen_until' => 'datetime',
            'last_unfrozen_at' => 'datetime',
            'gdpr_delete_requested_at' => 'datetime',
            'gdpr_delete_execute_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'backoffice'
            && $this->role?->isBackoffice() === true
            && ! app(ResolveUserAccessRestrictionsAction::class)->execute(user: $this);
    }

    public function profile(): HasOne
    {
        return $this->hasOne(UserProfile::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(RegistrationInvitation::class, 'email', 'email');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function businessProfile(): HasOne
    {
        return $this->hasOne(UserBusiness::class, 'userId');
    }

    public function deliveryProfile(): HasOne
    {
        return $this->hasOne(UserDelivery::class, 'userId');
    }

    public function getLatestSubscriptionRecord(): ?UserSubscription
    {
        if ($this->relationLoaded('subscriptions')) {
            /** @var Collection<int, UserSubscription> $subscriptions */
            $subscriptions = $this->getRelation('subscriptions');

            return $subscriptions
                ->sortByDesc('created_at')
                ->first();
        }

        return $this->subscriptions()
            ->latest('created_at')
            ->first();
    }

    public function featureToggleTargets(): HasMany
    {
        return $this->hasMany(FeatureToggleTarget::class);
    }

    public function messageRoomMemberships(): HasMany
    {
        return $this->hasMany(MessageRoomMembership::class, 'user_id');
    }

    public function sentMessages(): HasMany
    {
        return $this->hasMany(MessageMessage::class, 'sender_user_id');
    }

    public function messageReadStates(): HasMany
    {
        return $this->hasMany(MessageReadState::class, 'user_id');
    }

    public function messageCampaigns(): HasMany
    {
        return $this->hasMany(MessageCampaign::class, 'created_by_user_id');
    }

    public function messageCampaignDeliveries(): HasMany
    {
        return $this->hasMany(MessageCampaignDelivery::class, 'user_id');
    }

    public function messageModerationEvents(): HasMany
    {
        return $this->hasMany(MessageModerationEvent::class, 'affected_user_id');
    }

    public function apiKeys(): HasMany
    {
        return $this->hasMany(ApiKey::class);
    }

    public function accessBans(): HasMany
    {
        return $this->hasMany(AccessBan::class);
    }

    public function restrictionCases(): HasMany
    {
        return $this->hasMany(AccessRestrictionCase::class);
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(EntityAuditLog::class, 'actor_user_id');
    }

    public function isStaff(): bool
    {
        return $this->role?->isBackoffice() === true;
    }

    public function canImpersonate(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function canBeImpersonated(): bool
    {
        return true;
    }

    public function shouldImpersonate(): bool
    {
        return $this->role?->isBackoffice() === true;
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new PublicVerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new PublicResetPasswordNotification((string) $token));
    }
}
