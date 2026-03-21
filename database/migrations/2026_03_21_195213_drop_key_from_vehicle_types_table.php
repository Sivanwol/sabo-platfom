<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->dropColumn('key');
            $table->unique('name_he');
        });
    }

    public function down(): void
    {
        Schema::table('vehicle_types', function (Blueprint $table) {
            $table->dropUnique(['name_he']);
            $table->string('key')->nullable()->after('sort_order');
            $table->unique('key');
        });
    }
};
