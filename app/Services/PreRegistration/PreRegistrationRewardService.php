<?php

namespace App\Services\PreRegistration;

use App\Models\ActivityLog;
use App\Models\PreRegistration;
use App\Models\PreRegistrationActivityLog;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationEarlyBirdClaim;
use App\Models\PreRegistrationEarlyBirdTier;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildReward;
use App\Models\PreRegistrationMilestone;
use App\Models\PreRegistrationMilestoneUnlock;
use App\Models\PreRegistrationReferral;
use App\Models\PreRegistrationRewardDistribution;
use App\Services\CashPoints\CashPointsService;
use App\Services\Escrow\EscrowInboxService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PreRegistrationRewardService
{
    public function __construct(
        protected CashPointsService $cashPoints,
        protected EscrowInboxService $escrowInbox,
        protected PreRegistrationNotificationService $notifications
    ) {}

    /**
     * Evaluate milestones, early bird tiers, and referral eligibility after a registration change.
     */
    public function evaluateCampaignProgress(PreRegistrationCampaign $campaign): void
    {
        if ($campaign->milestone_enabled) {
            $this->evaluateMilestones($campaign);
        }

        if ($campaign->early_bird_enabled) {
            $this->evaluateEarlyBirdTiers($campaign);
        }
    }

    /**
     * Idempotently unlock milestones when eligible individual registration count reaches target.
     */
    public function evaluateMilestones(PreRegistrationCampaign $campaign): void
    {
        $eligibleCount = $campaign->eligibleRegistrations()->count();

        $milestones = $campaign->milestones()
            ->where('is_enabled', true)
            ->orderBy('target_count')
            ->get();

        foreach ($milestones as $milestone) {
            if ($eligibleCount < $milestone->target_count) {
                continue;
            }

            DB::transaction(function () use ($campaign, $milestone, $eligibleCount) {
                $locked = PreRegistrationMilestone::where('id', $milestone->id)->lockForUpdate()->first();
                if (!$locked || !$locked->is_enabled) {
                    return;
                }

                $existingUnlock = PreRegistrationMilestoneUnlock::where('milestone_id', $locked->id)->first();
                if (!$existingUnlock) {
                    PreRegistrationMilestoneUnlock::create([
                        'campaign_id' => $campaign->id,
                        'milestone_id' => $locked->id,
                        'eligible_count_at_unlock' => $eligibleCount,
                        'unlocked_at' => now(),
                    ]);

                    PreRegistrationActivityLog::create([
                        'campaign_id' => $campaign->id,
                        'event_type' => 'milestone.unlocked',
                        'subject_type' => 'milestone',
                        'subject_id' => $locked->id,
                        'description' => "Milestone '{$locked->title}' unlocked at {$eligibleCount}/{$locked->target_count} eligible registrations.",
                        'payload' => ['target' => $locked->target_count, 'eligible_count' => $eligibleCount],
                    ]);

                    $this->notifications->notify(
                        $campaign,
                        'milestone_unlocked',
                        'Milestone Unlocked!',
                        "{$locked->title} ({$locked->target_count} registrations) has been unlocked!",
                        "milestone_unlock_{$campaign->id}_{$locked->id}"
                    );
                }

                // Queue eligible reward distributions for all currently eligible registrations
                $this->queueMilestoneDistributions($campaign, $locked);
            });
        }
    }

    protected function queueMilestoneDistributions(PreRegistrationCampaign $campaign, PreRegistrationMilestone $milestone): void
    {
        $rewards = $milestone->rewards ?? [];
        if (empty($rewards)) {
            return;
        }

        $registrations = $campaign->eligibleRegistrations()->get();
        foreach ($registrations as $reg) {
            foreach ($rewards as $idx => $reward) {
                $this->createDistributionRecord(
                    campaign: $campaign,
                    sourceType: 'milestone',
                    sourceConfigId: $milestone->id,
                    registration: $reg,
                    guildId: null,
                    reward: $reward,
                    idempotencyKey: "milestone:{$campaign->id}:{$milestone->id}:reg:{$reg->id}:r:{$idx}"
                );
            }
        }
    }

    /**
     * Allocate Early Bird slots in deterministic sequence_number order using row locking.
     */
    public function evaluateEarlyBirdTiers(PreRegistrationCampaign $campaign): void
    {
        $tiers = $campaign->earlyBirdTiers()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->orderBy('max_slots')
            ->get();

        foreach ($tiers as $tier) {
            DB::transaction(function () use ($campaign, $tier) {
                $lockedTier = PreRegistrationEarlyBirdTier::where('id', $tier->id)->lockForUpdate()->first();
                if (!$lockedTier || !$lockedTier->is_enabled) {
                    return;
                }

                // Handle policy when an earlier registration was rejected/cancelled
                $existingClaims = PreRegistrationEarlyBirdClaim::where('tier_id', $lockedTier->id)
                    ->with('registration')
                    ->lockForUpdate()
                    ->get();

                foreach ($existingClaims as $claim) {
                    $reg = $claim->registration;
                    if (!$reg || !$reg->isCountedAsEligible()) {
                        if ($claim->status === 'qualified' && $campaign->recalculation_policy === 'recalculate_eligible') {
                            $claim->update(['status' => 'revoked']);
                            PreRegistrationRewardDistribution::where('campaign_id', $campaign->id)
                                ->where('source_type', 'early_bird')
                                ->where('source_config_id', $lockedTier->id)
                                ->where('registration_id', $claim->registration_id)
                                ->whereIn('status', ['pending_eligibility', 'eligible'])
                                ->update(['status' => 'cancelled']);
                        }
                    }
                }

                $qualifiedCount = PreRegistrationEarlyBirdClaim::where('tier_id', $lockedTier->id)
                    ->where('status', 'qualified')
                    ->count();

                $remaining = max(0, $lockedTier->max_slots - $qualifiedCount);
                if ($remaining <= 0) {
                    return;
                }

                $alreadyClaimedRegIds = PreRegistrationEarlyBirdClaim::where('tier_id', $lockedTier->id)
                    ->pluck('registration_id')
                    ->all();

                $candidates = $campaign->eligibleRegistrations()
                    ->when(!empty($alreadyClaimedRegIds), fn($q) => $q->whereNotIn('id', $alreadyClaimedRegIds))
                    ->orderBy('sequence_number')
                    ->limit($remaining)
                    ->get();

                $nextSlot = (int) (PreRegistrationEarlyBirdClaim::where('tier_id', $lockedTier->id)->max('slot_number') ?? 0);

                foreach ($candidates as $reg) {
                    $nextSlot++;
                    PreRegistrationEarlyBirdClaim::create([
                        'campaign_id' => $campaign->id,
                        'tier_id' => $lockedTier->id,
                        'registration_id' => $reg->id,
                        'slot_number' => $nextSlot,
                        'status' => 'qualified',
                        'claimed_at' => now(),
                    ]);

                    foreach (($lockedTier->rewards ?? []) as $idx => $reward) {
                        $this->createDistributionRecord(
                            campaign: $campaign,
                            sourceType: 'early_bird',
                            sourceConfigId: $lockedTier->id,
                            registration: $reg,
                            guildId: null,
                            reward: $reward,
                            idempotencyKey: "early_bird:{$campaign->id}:{$lockedTier->id}:reg:{$reg->id}:r:{$idx}"
                        );
                    }

                    $this->notifications->notify(
                        $campaign,
                        'early_bird_qualified',
                        'Early Bird Reward Qualified!',
                        "Registration {$reg->registration_code} qualified for {$lockedTier->name} (Slot #{$nextSlot}).",
                        "eb_qual_{$lockedTier->id}_{$reg->id}",
                        null,
                        $reg->account_id
                    );
                }
            });
        }
    }

    /**
     * Evaluate referral rewards for qualified referrals in a campaign.
     */
    public function evaluateReferralRewards(PreRegistrationCampaign $campaign): void
    {
        if (!$campaign->referral_enabled) {
            return;
        }

        $rewards = $campaign->referral_reward_config['rewards'] ?? [];
        if (empty($rewards)) {
            return;
        }

        $referrals = PreRegistrationReferral::where('campaign_id', $campaign->id)
            ->where('is_eligible', true)
            ->with(['referrer', 'referred'])
            ->get();

        foreach ($referrals as $ref) {
            if (!$ref->referrer || !$ref->referred) {
                continue;
            }
            if (!$ref->referrer->isCountedAsEligible() || !$ref->referred->isCountedAsEligible()) {
                continue;
            }
            if ($ref->status === 'pending') {
                $ref->update(['status' => 'qualified', 'qualified_at' => now()]);
            }

            foreach ($rewards as $idx => $reward) {
                $this->createDistributionRecord(
                    campaign: $campaign,
                    sourceType: 'referral',
                    sourceConfigId: $ref->id,
                    registration: $ref->referrer,
                    guildId: null,
                    reward: $reward,
                    idempotencyKey: "referral:{$campaign->id}:ref:{$ref->id}:r:{$idx}"
                );
            }
        }
    }

    /**
     * Evaluate guild reward eligibility based ONLY on verified linked individual registrations.
     */
    public function evaluateGuildRewards(PreRegistrationCampaign $campaign): void
    {
        if (!$campaign->guild_rewards_enabled) {
            return;
        }

        $configs = $campaign->guildRewards()->where('is_enabled', true)->get();
        if ($configs->isEmpty()) {
            return;
        }

        $guilds = $campaign->guilds()
            ->where('status', 'approved')
            ->with(['leaderRegistration', 'approvedMemberships.registration'])
            ->get();

        foreach ($guilds as $guild) {
            $approvedMembers = $guild->approvedMemberships->filter(
                fn($m) => $m->registration && $m->registration->isCountedAsEligible()
            );
            $linkedCount = $approvedMembers->count();
            $verifiedCount = $approvedMembers->filter(
                fn($m) => in_array($m->registration->status, ['approved', 'converted'], true)
            )->count();

            foreach ($configs as $cfg) {
                if ($linkedCount < $cfg->min_linked_members || $verifiedCount < $cfg->min_verified_members) {
                    continue;
                }
                if ($cfg->require_recruitment && !$guild->public_recruitment) {
                    continue;
                }
                if ($cfg->registered_before && $guild->created_at->gt($cfg->registered_before)) {
                    continue;
                }

                $rewards = $cfg->rewards ?? [];
                if (empty($rewards)) {
                    continue;
                }

                if ($cfg->delivery_mode === 'leader') {
                    $leaderReg = $guild->leaderRegistration;
                    if (!$leaderReg || !$leaderReg->isCountedAsEligible()) {
                        continue;
                    }
                    foreach ($rewards as $idx => $reward) {
                        $this->createDistributionRecord(
                            campaign: $campaign,
                            sourceType: 'guild_leader',
                            sourceConfigId: $cfg->id,
                            registration: $leaderReg,
                            guildId: $guild->id,
                            reward: $reward,
                            idempotencyKey: "guild_leader:{$campaign->id}:cfg:{$cfg->id}:guild:{$guild->id}:r:{$idx}"
                        );
                    }
                } else {
                    foreach ($approvedMembers as $membership) {
                        foreach ($rewards as $idx => $reward) {
                            $this->createDistributionRecord(
                                campaign: $campaign,
                                sourceType: 'guild_member',
                                sourceConfigId: $cfg->id,
                                registration: $membership->registration,
                                guildId: $guild->id,
                                reward: $reward,
                                idempotencyKey: "guild_member:{$campaign->id}:cfg:{$cfg->id}:guild:{$guild->id}:reg:{$membership->registration_id}:r:{$idx}"
                            );
                        }
                    }
                }
            }
        }
    }

    /**
     * Create an idempotent reward distribution record.
     */
    public function createDistributionRecord(
        PreRegistrationCampaign $campaign,
        string $sourceType,
        ?int $sourceConfigId,
        ?PreRegistration $registration,
        ?int $guildId,
        array $reward,
        string $idempotencyKey
    ): PreRegistrationRewardDistribution {
        $existing = PreRegistrationRewardDistribution::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $accountId = $registration?->account_id;
        $isAccountReady = $accountId && $registration && in_array($registration->status, ['approved', 'converted'], true);

        return PreRegistrationRewardDistribution::create([
            'campaign_id' => $campaign->id,
            'source_type' => $sourceType,
            'source_config_id' => $sourceConfigId,
            'registration_id' => $registration?->id,
            'guild_id' => $guildId,
            'account_id' => $accountId,
            'reward_type' => $reward['type'] ?? 'cash_points',
            'reward_name' => $reward['name'] ?? ($reward['description'] ?? 'Campaign Reward'),
            'item_id' => !empty($reward['item_id']) ? (int) $reward['item_id'] : null,
            'reward_quantity' => max(1, (int) ($reward['quantity'] ?? 1)),
            'status' => $isAccountReady ? 'eligible' : 'pending_eligibility',
            'idempotency_key' => $idempotencyKey,
            'metadata' => [
                'description' => $reward['description'] ?? null,
                'image_url' => $reward['image_url'] ?? null,
            ],
        ]);
    }

    /**
     * Sync pending_eligibility distributions when a registration is approved or converted to an rAthena account.
     */
    public function syncRegistrationEligibility(PreRegistration $registration): void
    {
        $update = ['account_id' => $registration->account_id];
        if ($registration->account_id && in_array($registration->status, ['approved', 'converted'], true)) {
            PreRegistrationRewardDistribution::where('registration_id', $registration->id)
                ->where('status', 'pending_eligibility')
                ->update(array_merge($update, ['status' => 'eligible']));
        } elseif (!$registration->isCountedAsEligible()) {
            PreRegistrationRewardDistribution::where('registration_id', $registration->id)
                ->whereIn('status', ['pending_eligibility', 'eligible', 'failed'])
                ->update(['status' => 'cancelled']);
        }
    }

    /**
     * Deliver a single distribution record idempotently using CashPointsService / EscrowInboxService.
     */
    public function deliverDistribution(PreRegistrationRewardDistribution $distribution): PreRegistrationRewardDistribution
    {
        return DB::transaction(function () use ($distribution) {
            $dist = PreRegistrationRewardDistribution::where('id', $distribution->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($dist->status === 'delivered') {
                return $dist;
            }

            if (!in_array($dist->status, ['eligible', 'failed'], true)) {
                throw new \RuntimeException("Distribution #{$dist->id} is in status '{$dist->status}' and cannot be delivered.");
            }

            $registration = $dist->registration;
            $accountId = $dist->account_id ?: $registration?->account_id;

            if (!$accountId && $dist->reward_type !== 'custom') {
                $dist->update([
                    'attempt_count' => $dist->attempt_count + 1,
                    'status' => 'failed',
                    'failure_reason' => 'No rAthena game account linked yet. Convert or link account first.',
                ]);
                return $dist->fresh();
            }

            $dist->update([
                'status' => 'processing',
                'attempt_count' => $dist->attempt_count + 1,
                'account_id' => $accountId,
            ]);

            try {
                $ref = 'PREREG-' . strtoupper(Str::random(10));
                $campaign = $dist->campaign;

                if ($dist->reward_type === 'cash_points') {
                    $this->cashPoints->credit(
                        (int) $accountId,
                        (int) $dist->reward_quantity,
                        "Pre-Reg {$dist->source_type}: {$dist->reward_name}",
                        $ref
                    );
                } elseif ($dist->reward_type === 'zeny') {
                    $this->escrowInbox->depositItem((int) $accountId, [
                        'source_type' => 'pre_registration',
                        'source_id' => $dist->id,
                        'reward_type' => 'zeny',
                        'zeny_amount' => (int) $dist->reward_quantity,
                        'title' => "Pre-Registration Reward: {$dist->reward_name}",
                        'message' => "Campaign: {$campaign->name} ({$dist->source_type})",
                    ]);
                } elseif ($dist->reward_type === 'item') {
                    if (!$dist->item_id) {
                        throw new \RuntimeException('Missing Ragnarok Item ID for item reward.');
                    }
                    $this->escrowInbox->depositItem((int) $accountId, [
                        'source_type' => 'pre_registration',
                        'source_id' => $dist->id,
                        'reward_type' => 'item',
                        'item_id' => (int) $dist->item_id,
                        'item_name' => $dist->reward_name,
                        'quantity' => (int) $dist->reward_quantity,
                        'title' => "Pre-Registration Reward: {$dist->reward_name}",
                        'message' => "Campaign: {$campaign->name} ({$dist->source_type})",
                    ]);
                }

                $dist->update([
                    'status' => 'delivered',
                    'delivery_reference' => $ref,
                    'failure_reason' => null,
                    'delivered_at' => now(),
                ]);

                PreRegistrationActivityLog::create([
                    'campaign_id' => $dist->campaign_id,
                    'event_type' => 'reward.delivered',
                    'subject_type' => 'distribution',
                    'subject_id' => $dist->id,
                    'description' => "Delivered {$dist->reward_quantity}x {$dist->reward_name} ({$dist->reward_type}) to Account #{$accountId}. Ref: {$ref}",
                    'payload' => ['idempotency_key' => $dist->idempotency_key, 'reference' => $ref],
                ]);

                ActivityLog::log('prereg.reward_delivered', "Delivered {$dist->reward_name} to Account #{$accountId} ({$ref})", $accountId);

                if ($campaign) {
                    $this->notifications->notify(
                        $campaign,
                        'reward_delivered',
                        'Pre-Registration Reward Delivered',
                        "{$dist->reward_name} has been delivered to your account.",
                        "reward_deliv_{$dist->id}",
                        null,
                        $accountId
                    );
                }
            } catch (\Throwable $e) {
                $dist->update([
                    'status' => 'failed',
                    'failure_reason' => $e->getMessage(),
                ]);

                PreRegistrationActivityLog::create([
                    'campaign_id' => $dist->campaign_id,
                    'event_type' => 'reward.failed',
                    'subject_type' => 'distribution',
                    'subject_id' => $dist->id,
                    'description' => "Failed delivering {$dist->reward_name}: {$e->getMessage()}",
                ]);
            }

            return $dist->fresh();
        });
    }

    /**
     * Process all eligible (and optionally failed) distributions for a campaign.
     */
    public function processCampaignDistributions(PreRegistrationCampaign $campaign, bool $retryFailed = false): array
    {
        $this->evaluateCampaignProgress($campaign);
        $this->evaluateReferralRewards($campaign);
        $this->evaluateGuildRewards($campaign);

        $statuses = $retryFailed ? ['eligible', 'failed'] : ['eligible'];
        $records = PreRegistrationRewardDistribution::where('campaign_id', $campaign->id)
            ->whereIn('status', $statuses)
            ->get();

        $delivered = 0;
        $failed = 0;

        foreach ($records as $record) {
            $res = $this->deliverDistribution($record);
            if ($res->status === 'delivered') {
                $delivered++;
            } elseif ($res->status === 'failed') {
                $failed++;
            }
        }

        return ['delivered' => $delivered, 'failed' => $failed, 'processed' => $records->count()];
    }
}
