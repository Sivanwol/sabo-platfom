<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('feature_toggles', function (Blueprint $table) {
            $table->boolean('pending_sync')->default(true)->after('conditions');
            $table->timestamp('last_synced_at')->nullable()->after('pending_sync');
        });
    }

    public function down(): void
    {
        Schema::table('feature_toggles', function (Blueprint $table) {
            $table->dropColumn([
                'pending_sync',
                'last_synced_at',
            ]);
        });
    }
};
