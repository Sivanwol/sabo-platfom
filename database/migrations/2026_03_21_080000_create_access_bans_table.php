<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_bans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('ban_type')->index();
            $table->string('reason');
            $table->string('normalized_email')->nullable()->index();
            $table->string('normalized_phone_number')->nullable()->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable()->index();
            $table->uuid('created_by_user_id')->nullable()->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->uuid('revoked_by_user_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_bans');
    }
};
