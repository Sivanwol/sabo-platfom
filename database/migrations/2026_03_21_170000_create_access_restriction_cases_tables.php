<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('access_restriction_cases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('restriction_type')->index();
            $table->string('ban_type')->nullable()->index();
            $table->string('reason');
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable()->index();
            $table->uuid('created_by_user_id')->nullable()->index();
            $table->timestamp('revoked_at')->nullable()->index();
            $table->uuid('revoked_by_user_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('access_restriction_identifiers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('case_id')->index();
            $table->string('identifier_type')->index();
            $table->string('normalized_value')->index();
            $table->string('display_value');
            $table->timestamps();
        });

        if (Schema::hasTable('access_bans')) {
            $legacyBans = DB::table('access_bans')->get();

            foreach ($legacyBans as $legacyBan) {
                $caseId = (string) Str::uuid();

                DB::table('access_restriction_cases')->insert([
                    'id' => $caseId,
                    'user_id' => $legacyBan->user_id,
                    'restriction_type' => 'ban',
                    'ban_type' => $legacyBan->ban_type,
                    'reason' => $legacyBan->reason,
                    'starts_at' => $legacyBan->starts_at,
                    'ends_at' => $legacyBan->ends_at,
                    'created_by_user_id' => $legacyBan->created_by_user_id,
                    'revoked_at' => $legacyBan->revoked_at,
                    'revoked_by_user_id' => $legacyBan->revoked_by_user_id,
                    'created_at' => $legacyBan->created_at,
                    'updated_at' => $legacyBan->updated_at,
                ]);

                $identifierRows = [];

                foreach ([
                    'email' => $legacyBan->normalized_email,
                    'phone' => $legacyBan->normalized_phone_number,
                    'ip' => $legacyBan->ip_address,
                ] as $identifierType => $value) {
                    if (blank($value)) {
                        continue;
                    }

                    $identifierRows[] = [
                        'id' => (string) Str::uuid(),
                        'case_id' => $caseId,
                        'identifier_type' => $identifierType,
                        'normalized_value' => $value,
                        'display_value' => $value,
                        'created_at' => $legacyBan->created_at,
                        'updated_at' => $legacyBan->updated_at,
                    ];
                }

                if ($identifierRows !== []) {
                    DB::table('access_restriction_identifiers')->insert($identifierRows);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('access_restriction_identifiers');
        Schema::dropIfExists('access_restriction_cases');
    }
};
