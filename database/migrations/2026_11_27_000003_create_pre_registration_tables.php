<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pre_reg_campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('description')->nullable();
            $table->string('banner_url', 500)->nullable();
            $table->string('logo_url', 500)->nullable();
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable()->index();
            $table->timestamp('launch_at')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('status', 24)->default('draft')->index(); // draft, scheduled, active, ended, archived
            $table->boolean('is_public')->default(false)->index();
            $table->string('registration_mode', 32)->default('pre_reg_only'); // pre_reg_only, create_account
            $table->boolean('individual_enabled')->default(true);
            $table->boolean('guild_enabled')->default(true);
            $table->boolean('referral_enabled')->default(true);
            $table->boolean('milestone_enabled')->default(true);
            $table->boolean('early_bird_enabled')->default(true);
            $table->boolean('guild_rewards_enabled')->default(true);
            $table->boolean('restrict_guild_leave')->default(false);
            $table->string('recalculation_policy', 32)->default('keep_unlocked'); // keep_unlocked, recalculate_eligible
            $table->json('field_config')->nullable();
            $table->json('section_config')->nullable();
            $table->json('referral_reward_config')->nullable();
            $table->json('notification_config')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('pre_reg_registrations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->unsignedInteger('sequence_number');
            $table->string('registration_code', 40)->unique();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('account_id')->nullable()->index();
            $table->string('username', 60);
            $table->string('email', 150);
            $table->string('password_hash', 255)->nullable();
            $table->string('game_password_hash', 255)->nullable();
            $table->string('gender', 1)->default('M');
            $table->string('full_name', 120)->nullable();
            $table->string('country', 80)->nullable();
            $table->string('discord_username', 80)->nullable();
            $table->string('referral_code', 32)->unique();
            $table->unsignedBigInteger('referred_by_registration_id')->nullable()->index();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, converted, cancelled
            $table->boolean('is_eligible')->default(true)->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['campaign_id', 'sequence_number'], 'pre_reg_campaign_seq_unique');
            $table->unique(['campaign_id', 'username'], 'pre_reg_campaign_user_unique');
            $table->unique(['campaign_id', 'email'], 'pre_reg_campaign_email_unique');
        });

        Schema::create('pre_reg_milestones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('title', 150);
            $table->unsignedInteger('target_count');
            $table->text('description')->nullable();
            $table->string('reward_image_url', 500)->nullable();
            $table->json('rewards')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true)->index();
            $table->timestamps();

            $table->index(['campaign_id', 'target_count']);
        });

        Schema::create('pre_reg_milestone_unlocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->foreignId('milestone_id')->constrained('pre_reg_milestones')->cascadeOnDelete();
            $table->unsignedInteger('eligible_count_at_unlock')->default(0);
            $table->timestamp('unlocked_at');
            $table->timestamps();

            $table->unique('milestone_id', 'pre_reg_milestone_unlock_unique');
        });

        Schema::create('pre_reg_early_bird_tiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedInteger('max_slots');
            $table->text('description')->nullable();
            $table->string('reward_image_url', 500)->nullable();
            $table->json('rewards')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_enabled')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('pre_reg_early_bird_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->foreignId('tier_id')->constrained('pre_reg_early_bird_tiers')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('pre_reg_registrations')->cascadeOnDelete();
            $table->unsignedInteger('slot_number');
            $table->string('status', 24)->default('qualified')->index(); // qualified, revoked
            $table->timestamp('claimed_at');
            $table->timestamps();

            $table->unique(['tier_id', 'registration_id'], 'pre_reg_eb_tier_reg_unique');
            $table->unique(['tier_id', 'slot_number'], 'pre_reg_eb_tier_slot_unique');
        });

        Schema::create('pre_reg_guilds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('name_normalized', 80);
            $table->string('emblem_url', 500)->nullable();
            $table->text('description')->nullable();
            $table->string('guild_type', 40)->default('Hybrid');
            $table->unsignedInteger('expected_members')->default(10);
            $table->string('country', 80)->nullable();
            $table->string('primary_language', 60)->default('English');
            $table->string('recruitment_status', 24)->default('open'); // open, selective, closed
            $table->boolean('public_recruitment')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->json('playstyles')->nullable();
            $table->unsignedBigInteger('leader_registration_id')->nullable()->index();
            $table->unsignedBigInteger('leader_account_id')->nullable()->index();
            $table->string('leader_name', 80);
            $table->string('contact_email', 150);
            $table->string('discord_username', 80)->nullable();
            $table->string('discord_invite_url', 300)->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, disbanded
            $table->text('internal_notes')->nullable();
            $table->string('recruitment_code', 32)->unique();
            $table->softDeletes();
            $table->timestamps();

            $table->unique(['campaign_id', 'name_normalized'], 'pre_reg_guild_name_unique');
        });

        Schema::create('pre_reg_guild_memberships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->foreignId('guild_id')->constrained('pre_reg_guilds')->cascadeOnDelete();
            $table->foreignId('registration_id')->constrained('pre_reg_registrations')->cascadeOnDelete();
            $table->string('role', 24)->default('member'); // leader, officer, member
            $table->string('status', 24)->default('pending')->index(); // pending, approved, rejected, left
            $table->text('application_note')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->unsignedBigInteger('responded_by')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->index(['guild_id', 'status']);
            $table->index(['campaign_id', 'registration_id', 'status'], 'pre_reg_gm_camp_reg_status');
        });

        Schema::create('pre_reg_guild_rewards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->unsignedInteger('min_linked_members')->default(5);
            $table->unsignedInteger('min_verified_members')->default(1);
            $table->string('delivery_mode', 24)->default('leader'); // leader, members
            $table->boolean('require_recruitment')->default(false);
            $table->timestamp('registered_before')->nullable();
            $table->json('rewards')->nullable();
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
        });

        Schema::create('pre_reg_referrals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->foreignId('referrer_registration_id')->constrained('pre_reg_registrations')->cascadeOnDelete();
            $table->foreignId('referred_registration_id')->constrained('pre_reg_registrations')->cascadeOnDelete();
            $table->string('status', 24)->default('pending')->index(); // pending, qualified, invalid
            $table->boolean('is_eligible')->default(true);
            $table->timestamp('qualified_at')->nullable();
            $table->timestamps();

            $table->unique(['campaign_id', 'referred_registration_id'], 'pre_reg_ref_referred_unique');
            $table->index(['campaign_id', 'referrer_registration_id'], 'pre_reg_ref_referrer_idx');
        });

        Schema::create('pre_reg_reward_distributions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('source_type', 32)->index(); // individual, milestone, early_bird, referral, guild_leader, guild_member
            $table->unsignedBigInteger('source_config_id')->nullable();
            $table->unsignedBigInteger('registration_id')->nullable()->index();
            $table->unsignedBigInteger('guild_id')->nullable()->index();
            $table->unsignedBigInteger('account_id')->nullable()->index();
            $table->string('reward_type', 24); // cash_points, zeny, item, custom
            $table->string('reward_name', 150);
            $table->unsignedInteger('item_id')->nullable();
            $table->unsignedInteger('reward_quantity')->default(1);
            $table->string('status', 24)->default('pending_eligibility')->index(); // pending_eligibility, eligible, processing, delivered, failed, cancelled
            $table->string('idempotency_key', 190)->unique();
            $table->string('delivery_reference', 150)->nullable();
            $table->unsignedInteger('attempt_count')->default(0);
            $table->text('failure_reason')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('pre_reg_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->constrained('pre_reg_campaigns')->cascadeOnDelete();
            $table->string('question', 255);
            $table->text('answer');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('pre_reg_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campaign_id')->nullable()->constrained('pre_reg_campaigns')->nullOnDelete();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->string('event_type', 60)->index();
            $table->string('subject_type', 60)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->text('description');
            $table->json('payload')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pre_reg_activity_logs');
        Schema::dropIfExists('pre_reg_faqs');
        Schema::dropIfExists('pre_reg_reward_distributions');
        Schema::dropIfExists('pre_reg_referrals');
        Schema::dropIfExists('pre_reg_guild_rewards');
        Schema::dropIfExists('pre_reg_guild_memberships');
        Schema::dropIfExists('pre_reg_guilds');
        Schema::dropIfExists('pre_reg_early_bird_claims');
        Schema::dropIfExists('pre_reg_early_bird_tiers');
        Schema::dropIfExists('pre_reg_milestone_unlocks');
        Schema::dropIfExists('pre_reg_milestones');
        Schema::dropIfExists('pre_reg_registrations');
        Schema::dropIfExists('pre_reg_campaigns');
    }
};
