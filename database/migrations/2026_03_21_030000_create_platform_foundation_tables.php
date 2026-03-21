<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->uuid('user_id')->primary();
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('country_code')->nullable();
            $table->uuid('city_id')->nullable();
            $table->string('city')->nullable();
            $table->timestamps();
        });

        Schema::create('registration_invitations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email');
            $table->string('normalized_email')->index();
            $table->string('invited_name')->nullable();
            $table->string('invited_phone_number')->nullable();
            $table->string('persona_type')->nullable()->index();
            $table->string('status')->default('pending')->index();
            $table->json('persona_draft')->nullable();
            $table->string('token')->unique();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('status')->index();
            $table->string('plan_type')->nullable();
            $table->string('gateway')->default('payplus');
            $table->string('gateway_reference')->nullable()->index();
            $table->timestamp('renews_at')->nullable();
            $table->timestamp('paused_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('entity_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('actor_user_id')->nullable()->index();
            $table->string('action_key')->index();
            $table->string('title');
            $table->string('entity_type')->nullable();
            $table->uuid('entity_id')->nullable();
            $table->json('change_summary')->nullable();
            $table->timestamps();
        });

        Schema::create('feature_toggles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key')->unique();
            $table->boolean('enabled')->default(false);
            $table->string('description')->nullable();
            $table->json('conditions')->nullable();
            $table->timestamps();
        });

        Schema::create('feature_toggle_targets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('feature_toggle_id')->index();
            $table->string('scope')->index();
            $table->string('value')->index();
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('priority')->default(100);
            $table->timestamps();
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('label');
            $table->string('token_hash', 64)->unique();
            $table->json('abilities')->nullable();
            $table->string('status')->default('active');
            $table->string('last_used_ip')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('maintenance_mode')->default(false);
            $table->text('maintenance_messages_he')->nullable();
            $table->text('maintenance_messages_en')->nullable();
            $table->text('system_message_he')->nullable();
            $table->text('system_message_en')->nullable();
            $table->string('platform_name');
            $table->text('platform_description_he')->nullable();
            $table->text('platform_description_en')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('contact_phone')->nullable();
            $table->string('sales_email')->nullable();
            $table->integer('gdpr_delete_delay_days')->default(30);
            $table->integer('contacts_archive_delete_after_days')->default(365);
            $table->uuid('updated_by_id')->nullable();
            $table->timestamps();
        });

        Schema::create('stored_files', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('owner_id')->nullable()->index();
            $table->string('key')->unique();
            $table->string('mime_type');
            $table->unsignedBigInteger('size');
            $table->string('status');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stored_files');
        Schema::dropIfExists('system_settings');
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('feature_toggle_targets');
        Schema::dropIfExists('feature_toggles');
        Schema::dropIfExists('entity_audit_logs');
        Schema::dropIfExists('user_subscriptions');
        Schema::dropIfExists('registration_invitations');
        Schema::dropIfExists('user_profiles');
    }
};
