<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_trail_watches', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('subject_type');
            $table->string('subject_id');
            $table->text('subject_label')->nullable();
            $table->jsonb('events');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'subject_type', 'subject_id'], 'audit_trail_watches_unique_subject_watch');
            $table->index(['subject_type', 'subject_id'], 'audit_trail_watches_subject_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_trail_watches');
    }
};
