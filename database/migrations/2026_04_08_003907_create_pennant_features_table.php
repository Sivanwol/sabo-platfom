<?php

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Pennant\Migrations\PennantMigration;

return new class extends PennantMigration
{
    public function up(): void
    {
        if (! Schema::hasTable('features')) {
            Schema::create('features', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('scope');
                $table->text('value');
                $table->timestamps();

                $table->unique(['name', 'scope']);
            });
        }

        if (Schema::hasTable('feature_toggles')) {
            DB::table('feature_toggles')
                ->select(['id', 'key'])
                ->orderBy('id')
                ->get()
                ->each(function (object $toggle): void {
                    $normalizedKey = strtoupper((string) $toggle->key);

                    if ($normalizedKey === $toggle->key) {
                        return;
                    }

                    DB::table('feature_toggles')
                        ->where('id', $toggle->id)
                        ->update(['key' => $normalizedKey]);
                });
        }

        if (Schema::hasTable('features')) {
            DB::table('features')
                ->select(['id', 'name'])
                ->orderBy('id')
                ->get()
                ->each(function (object $feature): void {
                    $normalizedKey = strtoupper((string) $feature->name);

                    if ($normalizedKey === $feature->name) {
                        return;
                    }

                    DB::table('features')
                        ->where('id', $feature->id)
                        ->update(['name' => $normalizedKey]);
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('features');
    }
};
