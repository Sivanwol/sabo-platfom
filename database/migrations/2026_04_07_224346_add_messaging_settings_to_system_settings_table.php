<?php

use App\Enums\MessagingRetentionWindow;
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
        Schema::table('system_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('messaging_retention_days')
                ->default(MessagingRetentionWindow::default()->value)
                ->after('contacts_archive_delete_after_days');
            $table->unsignedInteger('messaging_report_reaction_window_minutes')
                ->default(1440)
                ->after('messaging_retention_days');
            $table->jsonb('messaging_report_reaction_rules')
                ->nullable()
                ->after('messaging_report_reaction_window_minutes');
            $table->timestamp('messaging_force_flush_last_run_at')
                ->nullable()
                ->after('messaging_report_reaction_rules');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('system_settings', function (Blueprint $table) {
            $table->dropColumn([
                'messaging_retention_days',
                'messaging_report_reaction_window_minutes',
                'messaging_report_reaction_rules',
                'messaging_force_flush_last_run_at',
            ]);
        });
    }
};
