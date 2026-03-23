<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('User', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email')->unique();
            $table->string('normalizedEmail')->unique();
            $table->string('name')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('locale')->nullable();
            $table->string('role')->default('user');
            $table->string('status')->default('active');
            $table->boolean('isFrozen')->default(false);
            $table->boolean('banned')->default(false);
            $table->timestamp('deletedAt')->nullable();
            $table->string('deletedByUserId')->nullable();
            $table->timestamp('anonymizedAt')->nullable();
            $table->timestamp('emailVerifiedAt')->nullable();
            $table->timestamp('frozenAt')->nullable();
            $table->timestamp('frozenUntil')->nullable();
            $table->string('frozenReason')->nullable();
            $table->string('frozenByUserId')->nullable();
            $table->timestamp('lastUnfrozenAt')->nullable();
            $table->string('lastUnfrozenByUserId')->nullable();
            $table->timestamp('gdprDeleteRequestedAt')->nullable();
            $table->timestamp('gdprDeleteExecuteAt')->nullable();
            $table->string('gdprDeleteRequestedByUserId')->nullable();
            $table->string('personaType')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->nullable();

            $table->index('email');
            $table->index('status');
            $table->index('role');
            $table->index('personaType');
        });

        Schema::create('UserProfile', function (Blueprint $table) {
            $table->uuid('userId')->primary();
            $table->string('firstName')->nullable();
            $table->string('lastName')->nullable();
            $table->string('countryCode')->nullable();
            $table->uuid('cityId')->nullable();
            $table->string('city')->nullable();

            $table->index('countryCode');
            $table->index('cityId');
        });

        Schema::create('UserSession', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userId');
            $table->string('tokenHash')->unique();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('expiresAt');

            $table->index('userId');
        });

        Schema::create('UserBusiness', function (Blueprint $table) {
            $table->uuid('userId')->primary();
            $table->string('businessName')->nullable();
            $table->string('phoneNumber')->nullable();
            $table->string('countryCode')->nullable();
            $table->uuid('cityId')->nullable();
            $table->string('city')->nullable();

            $table->index('countryCode');
            $table->index('cityId');
        });

        Schema::create('UserBusinessSupplements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->string('name');
            $table->boolean('isActive')->default(true);
        });

        Schema::create('UserBusinessDeliveryPackageTypes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->uuid('packageTypeId');
        });

        Schema::create('UserBusinessWorkingHours', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->unsignedTinyInteger('dayOfWeek');
            $table->unsignedInteger('startMinuteUtc');
            $table->unsignedInteger('endMinuteUtc');

            $table->index('userBusinessId');
        });

        Schema::create('UserBusinessWeightLimits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->string('limit');
            $table->text('notes')->nullable();
        });

        Schema::create('UserBusinessLicenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->string('licenseType');
            $table->string('licenseNumber');
        });

        Schema::create('BusinessType', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->unique();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->nullable();
        });

        Schema::create('UserBusinessTypes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->uuid('businessTypeId');

            $table->unique(['userBusinessId', 'businessTypeId']);
        });

        Schema::create('UserBusinessVehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->uuid('vehicleId');
        });

        Schema::create('UserBusinessRegions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userBusinessId');
            $table->uuid('regionId');

            $table->index('regionId');
        });

        Schema::create('UserDelivery', function (Blueprint $table) {
            $table->uuid('userId')->primary();
            $table->string('phoneNumber')->nullable();
            $table->string('countryCode')->nullable();
            $table->uuid('cityId')->nullable();
            $table->string('city')->nullable();
        });

        Schema::create('UserDeliveryWeightLimits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userDeliveryId');
            $table->string('limit');
        });

        Schema::create('UserDeliveryLicenses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userDeliveryId');
            $table->string('licenseType');
            $table->string('licenseNumber');
        });

        Schema::create('UserDeliveryTypes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userDeliveryId');
            $table->string('deliveryType');
        });

        Schema::create('UserDeliveryVehicles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userDeliveryId');
            $table->uuid('vehicleId');
            $table->string('canDeliverType');
        });

        Schema::create('UserDeliveryRegions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userDeliveryId');
            $table->uuid('regionId');

            $table->index('regionId');
        });

        Schema::create('IsraeliCity', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('nameHe');
            $table->string('nameEn');
            $table->string('translationKey')->nullable();

            $table->index('nameHe');
            $table->index('nameEn');
        });

        Schema::create('SupportLanguage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('labelHe');
            $table->string('labelEn');
        });

        Schema::create('Vehicle', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('nameHe');
            $table->string('nameEn');
            $table->string('deliveryAbleType');
        });

        Schema::create('DeliveryPackageType', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('nameHe');
            $table->string('nameEn');
            $table->unsignedInteger('maxWeightKg');
        });

        Schema::create('Notification', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('visibility');
            $table->uuid('userId')->nullable();
            $table->string('title');
            $table->text('body');
            $table->timestamp('sentAt')->nullable();
            $table->timestamp('createdAt')->useCurrent();

            $table->index('visibility');
            $table->index('userId');
        });

        Schema::create('ContactThread', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email');
            $table->string('normalizedEmail');
            $table->string('status')->default('open');
            $table->string('channel');
            $table->boolean('isSpam')->default(false);
            $table->timestamp('lastMessageAt')->useCurrent();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->nullable();

            $table->index('normalizedEmail');
        });

        Schema::create('ContactMessage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('threadId');
            $table->string('direction');
            $table->string('status')->default('queued');
            $table->text('message');
            $table->string('from');
            $table->timestamp('sentAt')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('createdAt')->useCurrent();

            $table->index('threadId');
            $table->index('status');
        });

        Schema::create('EntityAuditLog', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('actorUserId')->nullable();
            $table->string('actionKey');
            $table->string('title');
            $table->string('entityType')->nullable();
            $table->uuid('entityId')->nullable();
            $table->json('changeSummary')->nullable();
            $table->timestamp('createdAt')->useCurrent();

            $table->index('actionKey');
            $table->index(['entityType', 'entityId']);
            $table->index('createdAt');
        });

        Schema::create('StoredFile', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('ownerId')->nullable();
            $table->string('key')->unique();
            $table->string('mimeType');
            $table->unsignedBigInteger('size');
            $table->string('status');
            $table->timestamp('createdAt')->useCurrent();
        });

        Schema::create('RegistrationInvitation', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email');
            $table->string('normalizedEmail');
            $table->string('invitedName')->nullable();
            $table->string('invitedPhoneNumber')->nullable();
            $table->string('personaType')->nullable();
            $table->string('status')->default('pending');
            $table->json('personaDraft')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->nullable();

            $table->index('normalizedEmail');
            $table->index('status');
            $table->index('personaType');
        });

        Schema::create('UserSubscription', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('userId');
            $table->string('status');
            $table->string('planType')->nullable();
            $table->timestamp('createdAt')->useCurrent();
            $table->timestamp('updatedAt')->nullable();

            $table->index('userId');
            $table->index('status');
        });

        Schema::create('SystemSettings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('maintenanceMode')->default(false);
            $table->text('maintenanceMessagesHe')->nullable();
            $table->text('maintenanceMessagesEn')->nullable();
            $table->text('systemMessageHe')->nullable();
            $table->text('systemMessageEn')->nullable();
            $table->string('platformName');
            $table->text('platformDescriptionHe')->nullable();
            $table->text('platformDescriptionEn')->nullable();
            $table->string('contactEmail')->nullable();
            $table->string('contactPhone')->nullable();
            $table->string('salesEmail')->nullable();
            $table->integer('gdprDeleteDelayDays')->default(30);
            $table->integer('contactsArchiveDeleteAfterDays')->default(365);
            $table->uuid('updatedById')->nullable();
            $table->timestamp('updatedAt')->nullable();
        });

        Schema::create('FeatureToggle', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->boolean('enabled')->default(false);
            $table->text('description')->nullable();
            $table->json('conditions')->nullable();
            $table->timestamp('updatedAt')->nullable();
        });

        Schema::create('FeatureToggleExplicitUser', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('toggleId');
            $table->uuid('userId');
            $table->boolean('enabled')->default(false);

            $table->unique(['toggleId', 'userId']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('FeatureToggleExplicitUser');
        Schema::dropIfExists('FeatureToggle');
        Schema::dropIfExists('SystemSettings');
        Schema::dropIfExists('UserSubscription');
        Schema::dropIfExists('RegistrationInvitation');
        Schema::dropIfExists('StoredFile');
        Schema::dropIfExists('EntityAuditLog');
        Schema::dropIfExists('ContactMessage');
        Schema::dropIfExists('ContactThread');
        Schema::dropIfExists('Notification');
        Schema::dropIfExists('DeliveryPackageType');
        Schema::dropIfExists('Vehicle');
        Schema::dropIfExists('SupportLanguage');
        Schema::dropIfExists('IsraeliCity');
        Schema::dropIfExists('UserDeliveryRegions');
        Schema::dropIfExists('UserDeliveryVehicles');
        Schema::dropIfExists('UserDeliveryTypes');
        Schema::dropIfExists('UserDeliveryLicenses');
        Schema::dropIfExists('UserDeliveryWeightLimits');
        Schema::dropIfExists('UserDelivery');
        Schema::dropIfExists('UserBusinessRegions');
        Schema::dropIfExists('UserBusinessVehicles');
        Schema::dropIfExists('UserBusinessTypes');
        Schema::dropIfExists('BusinessType');
        Schema::dropIfExists('UserBusinessLicenses');
        Schema::dropIfExists('UserBusinessWeightLimits');
        Schema::dropIfExists('UserBusinessWorkingHours');
        Schema::dropIfExists('UserBusinessDeliveryPackageTypes');
        Schema::dropIfExists('UserBusinessSupplements');
        Schema::dropIfExists('UserBusiness');
        Schema::dropIfExists('UserSession');
        Schema::dropIfExists('UserProfile');
        Schema::dropIfExists('User');
    }
};
