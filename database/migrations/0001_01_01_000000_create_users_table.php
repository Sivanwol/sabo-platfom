<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('email')->nullable()->unique();
            $table->string('normalized_email')->nullable()->unique();
            $table->string('name')->nullable();
            $table->string('phone_number')->nullable()->unique();
            $table->string('normalized_phone_number')->nullable()->unique();
            $table->string('locale')->default('he');
            $table->string('role')->default('user');
            $table->string('status')->default('active');
            $table->boolean('is_frozen')->default(false);
            $table->boolean('banned')->default(false);
            $table->boolean('blocked_from_login')->default(false);
            $table->string('persona_type')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('frozen_at')->nullable();
            $table->timestamp('frozen_until')->nullable();
            $table->string('frozen_reason')->nullable();
            $table->uuid('frozen_by_user_id')->nullable();
            $table->timestamp('last_unfrozen_at')->nullable();
            $table->uuid('last_unfrozen_by_user_id')->nullable();
            $table->timestamp('gdpr_delete_requested_at')->nullable();
            $table->timestamp('gdpr_delete_execute_at')->nullable();
            $table->uuid('gdpr_delete_requested_by_user_id')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->uuid('deleted_by_user_id')->nullable();
            $table->timestamp('anonymized_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index('role');
            $table->index('status');
            $table->index('persona_type');
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
