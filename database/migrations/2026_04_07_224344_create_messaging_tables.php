<?php

use App\Enums\MessageCampaignDeliveryStatus;
use App\Enums\MessageKind;
use App\Enums\MessagePollType;
use App\Enums\MessageRoomType;
use App\Enums\MessageRoomVisibilityScope;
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
        Schema::create('message_rooms', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type')->default(MessageRoomType::Direct->value);
            $table->string('visibility_scope')->default(MessageRoomVisibilityScope::SameRoleShared->value);
            $table->boolean('allow_replies')->default(true);
            $table->foreignUuid('initiated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject')->nullable();
            $table->string('opening_message_excerpt', 100)->nullable();
            $table->string('source')->default('platform');
            $table->jsonb('metadata')->nullable();
            $table->jsonb('segment_definition')->nullable();
            $table->jsonb('segment_snapshot')->nullable();
            $table->timestamp('latest_message_at')->nullable();
            $table->timestamps();

            $table->index(['type', 'latest_message_at']);
            $table->index(['visibility_scope', 'created_at']);
        });

        Schema::create('message_room_memberships', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('room_id')->constrained('message_rooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->boolean('is_staff')->default(false);
            $table->boolean('can_reply')->default(true);
            $table->boolean('is_initiator')->default(false);
            $table->timestamp('joined_at')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'user_id']);
            $table->index(['user_id', 'is_staff']);
        });

        Schema::create('message_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('room_id')->constrained('message_rooms')->cascadeOnDelete();
            $table->foreignUuid('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind')->default(MessageKind::Plain->value);
            $table->string('source')->default('platform');
            $table->longText('body')->nullable();
            $table->boolean('is_redacted')->default(false);
            $table->jsonb('metadata')->nullable();
            $table->jsonb('moderation_summary')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'created_at']);
            $table->index(['sender_user_id', 'created_at']);
            $table->index(['kind', 'created_at']);
        });

        Schema::create('message_read_states', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('room_id')->constrained('message_rooms')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('last_read_message_id')->nullable()->constrained('message_messages')->nullOnDelete();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->timestamps();

            $table->unique(['room_id', 'user_id']);
            $table->index(['user_id', 'read_at']);
        });

        Schema::create('message_polls', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('room_id')->constrained('message_rooms')->cascadeOnDelete();
            $table->foreignUuid('message_id')->constrained('message_messages')->cascadeOnDelete();
            $table->string('type')->default(MessagePollType::SingleChoice->value);
            $table->string('question');
            $table->jsonb('settings')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->timestamps();

            $table->index(['room_id', 'created_at']);
        });

        Schema::create('message_poll_options', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('poll_id')->constrained('message_polls')->cascadeOnDelete();
            $table->string('label');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['poll_id', 'sort_order']);
        });

        Schema::create('message_poll_votes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('poll_id')->constrained('message_polls')->cascadeOnDelete();
            $table->foreignUuid('option_id')->constrained('message_poll_options')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['poll_id', 'option_id', 'user_id']);
            $table->index(['poll_id', 'user_id']);
        });

        Schema::create('message_campaigns', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('audience_type');
            $table->string('room_type')->default(MessageRoomType::Direct->value);
            $table->string('message_kind')->default(MessageKind::Plain->value);
            $table->foreignUuid('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name')->nullable();
            $table->string('subject')->nullable();
            $table->longText('message_body')->nullable();
            $table->jsonb('message_metadata')->nullable();
            $table->jsonb('segment_definition')->nullable();
            $table->jsonb('segment_snapshot')->nullable();
            $table->unsignedInteger('total_eligible_users')->default(0);
            $table->unsignedInteger('matched_users')->default(0);
            $table->boolean('requires_secret_confirmation')->default(false);
            $table->timestamp('launched_at')->nullable();
            $table->timestamps();

            $table->index(['audience_type', 'created_at']);
            $table->index(['launched_at']);
        });

        Schema::create('message_campaign_deliveries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('campaign_id')->constrained('message_campaigns')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('room_id')->nullable()->constrained('message_rooms')->nullOnDelete();
            $table->string('status')->default(MessageCampaignDeliveryStatus::Pending->value);
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->jsonb('metadata')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'user_id']);
            $table->index(['status', 'delivered_at']);
        });

        Schema::create('message_moderation_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('room_id')->nullable()->constrained('message_rooms')->nullOnDelete();
            $table->foreignUuid('message_id')->nullable()->constrained('message_messages')->nullOnDelete();
            $table->foreignUuid('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('affected_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('match_type');
            $table->string('matched_value_preview')->nullable();
            $table->string('matched_value_hash')->nullable();
            $table->unsignedInteger('occurrences')->default(1);
            $table->string('escalation_action')->nullable();
            $table->timestamp('happened_at');
            $table->jsonb('context')->nullable();
            $table->timestamps();

            $table->index(['affected_user_id', 'happened_at']);
            $table->index(['match_type', 'happened_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_moderation_events');
        Schema::dropIfExists('message_campaign_deliveries');
        Schema::dropIfExists('message_campaigns');
        Schema::dropIfExists('message_poll_votes');
        Schema::dropIfExists('message_poll_options');
        Schema::dropIfExists('message_polls');
        Schema::dropIfExists('message_read_states');
        Schema::dropIfExists('message_messages');
        Schema::dropIfExists('message_room_memberships');
        Schema::dropIfExists('message_rooms');
    }
};
