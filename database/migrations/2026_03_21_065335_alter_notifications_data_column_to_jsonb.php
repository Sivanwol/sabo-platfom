<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $notificationCount = DB::table('notifications')->count();

            if ($notificationCount > 0) {
                throw new RuntimeException('The notifications table contains rows with an incompatible notifiable_id type. Clear notifications and rerun the migration.');
            }

            DB::statement('DROP INDEX IF EXISTS notifications_notifiable_type_notifiable_id_index');
            DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE jsonb USING data::jsonb');
            DB::statement('ALTER TABLE notifications ALTER COLUMN notifiable_id TYPE uuid USING NULL');
            DB::statement('CREATE INDEX notifications_notifiable_type_notifiable_id_index ON notifications (notifiable_type, notifiable_id)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $notificationCount = DB::table('notifications')->count();

            if ($notificationCount > 0) {
                throw new RuntimeException('The notifications table contains rows with an incompatible notifiable_id type. Clear notifications and rerun the migration rollback.');
            }

            DB::statement('DROP INDEX IF EXISTS notifications_notifiable_type_notifiable_id_index');
            DB::statement('ALTER TABLE notifications ALTER COLUMN data TYPE text USING data::text');
            DB::statement('ALTER TABLE notifications ALTER COLUMN notifiable_id TYPE bigint USING NULL');
            DB::statement('CREATE INDEX notifications_notifiable_type_notifiable_id_index ON notifications (notifiable_type, notifiable_id)');
        }
    }
};
