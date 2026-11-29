<?php

namespace App\Services\PreRegistration;

use App\Models\PreRegistration;
use App\Models\PreRegistrationActivityLog;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildMembership;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PreRegistrationGuildService
{
    public function __construct(
        protected PreRegistrationNotificationService $notifications,
        protected PreRegistrationRewardService $rewards
    ) {}

    public function registerGuild(PreRegistrationCampaign $campaign, array $data, ?PreRegistration $leaderReg = null): PreRegistrationGuild
    {
        if (!$campaign->guild_enabled || !$campaign->isAcceptingRegistrations()) {
            throw new \RuntimeException('Guild pre-registration is currently closed for this campaign.');
        }

        $name = trim($data['name']);
        $normalized = mb_strtolower($name);

        return DB::transaction(function () use ($campaign, $data, $leaderReg, $name, $normalized) {
            $exists = PreRegistrationGuild::where('campaign_id', $campaign->id)
                ->where('name_normalized', $normalized)
                ->exists();

            if ($exists) {
                throw new \RuntimeException("A guild named '{$name}' is already registered in this campaign.");
            }

            if ($leaderReg) {
                $existingMembership = PreRegistrationGuildMembership::where('campaign_id', $campaign->id)
                    ->where('registration_id', $leaderReg->id)
                    ->whereIn('status', ['pending', 'approved'])
                    ->exists();
                if ($existingMembership) {
                    throw new \RuntimeException('You are already affiliated with a guild in this campaign.');
                }
            }

            $guild = PreRegistrationGuild::create([
                'campaign_id' => $campaign->id,
                'name' => $name,
                'name_normalized' => $normalized,
                'emblem_url' => $data['emblem_url'] ?? null,
                'description' => $data['description'] ?? null,
                'guild_type' => $data['guild_type'] ?? 'Hybrid',
                'expected_members' => max(1, (int) ($data['expected_members'] ?? 10)),
                'country' => $data['country'] ?? null,
                'primary_language' => $data['primary_language'] ?? 'English',
                'recruitment_status' => $data['recruitment_status'] ?? 'open',
                'public_recruitment' => (bool) ($data['public_recruitment'] ?? true),
                'playstyles' => $data['playstyles'] ?? [],
                'leader_registration_id' => $leaderReg?->id,
                'leader_account_id' => $leaderReg?->account_id,
                'leader_name' => trim($data['leader_name']),
                'contact_email' => trim($data['contact_email']),
                'discord_username' => $data['discord_username'] ?? null,
                'discord_invite_url' => $data['discord_invite_url'] ?? null,
                'status' => 'pending',
                'recruitment_code' => strtoupper(Str::random(8)),
            ]);

            if ($leaderReg) {
                PreRegistrationGuildMembership::create([
                    'campaign_id' => $campaign->id,
                    'guild_id' => $guild->id,
                    'registration_id' => $leaderReg->id,
                    'role' => 'leader',
                    'status' => 'approved',
                    'requested_at' => now(),
                    'responded_at' => now(),
                ]);
            }

            PreRegistrationActivityLog::create([
                'campaign_id' => $campaign->id,
                'event_type' => 'guild.registered',
                'subject_type' => 'guild',
                'subject_id' => $guild->id,
                'description' => "Guild '{$guild->name}' pre-registered by {$guild->leader_name}.",
                'ip_address' => request()?->ip(),
            ]);

            return $guild;
        });
    }

    public function approveGuild(PreRegistrationGuild $guild, ?int $adminUserId = null): PreRegistrationGuild
    {
        $guild->update(['status' => 'approved']);

        PreRegistrationActivityLog::create([
            'campaign_id' => $guild->campaign_id,
            'actor_user_id' => $adminUserId,
            'event_type' => 'guild.approved',
            'subject_type' => 'guild',
            'subject_id' => $guild->id,
            'description' => "Guild '{$guild->name}' was approved.",
            'ip_address' => request()?->ip(),
        ]);

        $this->notifications->notify(
            $guild->campaign,
            'guild_approved',
            'Guild Pre-Registration Approved',
            "Your guild '{$guild->name}' has been approved and listed in the guild directory.",
            "guild_approved_{$guild->id}",
            null,
            $guild->leader_account_id
        );

        $this->rewards->evaluateGuildRewards($guild->campaign);

        return $guild->fresh();
    }

    public function rejectGuild(PreRegistrationGuild $guild, ?string $notes = null, ?int $adminUserId = null): PreRegistrationGuild
    {
        $guild->update([
            'status' => 'rejected',
            'internal_notes' => $notes ?: $guild->internal_notes,
        ]);

        PreRegistrationActivityLog::create([
            'campaign_id' => $guild->campaign_id,
            'actor_user_id' => $adminUserId,
            'event_type' => 'guild.rejected',
            'subject_type' => 'guild',
            'subject_id' => $guild->id,
            'description' => "Guild '{$guild->name}' was rejected.",
            'ip_address' => request()?->ip(),
        ]);

        return $guild->fresh();
    }

    public function requestJoin(PreRegistrationGuild $guild, PreRegistration $registration, ?string $note = null): PreRegistrationGuildMembership
    {
        if ((int) $guild->campaign_id !== (int) $registration->campaign_id) {
            throw new \RuntimeException('Guild and player registration must belong to the same campaign.');
        }

        if ($guild->status !== 'approved') {
            throw new \RuntimeException('Only approved guilds can accept member applications.');
        }

        if ($guild->recruitment_status === 'closed') {
            throw new \RuntimeException('This guild is currently not accepting new applications.');
        }

        if (!$registration->isCountedAsEligible()) {
            throw new \RuntimeException('Only eligible individual pre-registrations can join a guild.');
        }

        return DB::transaction(function () use ($guild, $registration, $note) {
            $active = PreRegistrationGuildMembership::where('campaign_id', $guild->campaign_id)
                ->where('registration_id', $registration->id)
                ->whereIn('status', ['pending', 'approved'])
                ->lockForUpdate()
                ->first();

            if ($active) {
                throw new \RuntimeException('You already have a pending or approved guild membership in this campaign.');
            }

            $membership = PreRegistrationGuildMembership::create([
                'campaign_id' => $guild->campaign_id,
                'guild_id' => $guild->id,
                'registration_id' => $registration->id,
                'role' => 'member',
                'status' => 'pending',
                'application_note' => $note,
                'requested_at' => now(),
            ]);

            PreRegistrationActivityLog::create([
                'campaign_id' => $guild->campaign_id,
                'event_type' => 'guild.membership_requested',
                'subject_type' => 'guild_membership',
                'subject_id' => $membership->id,
                'description' => "{$registration->username} requested to join guild '{$guild->name}'.",
                'ip_address' => request()?->ip(),
            ]);

            $this->notifications->notify(
                $guild->campaign,
                'guild_membership_request',
                'New Guild Join Request',
                "{$registration->username} applied to join '{$guild->name}'.",
                "guild_req_{$membership->id}",
                null,
                $guild->leader_account_id
            );

            return $membership;
        });
    }

    public function cancelRequest(PreRegistrationGuildMembership $membership, PreRegistration $registration): void
    {
        if ((int) $membership->registration_id !== (int) $registration->id) {
            throw new \RuntimeException('Unauthorized membership operation.');
        }
        if ($membership->status !== 'pending') {
            throw new \RuntimeException('Only pending requests can be cancelled.');
        }

        $membership->update([
            'status' => 'left',
            'left_at' => now(),
        ]);
    }

    public function leaveGuild(PreRegistrationGuildMembership $membership, PreRegistration $registration): void
    {
        if ((int) $membership->registration_id !== (int) $registration->id) {
            throw new \RuntimeException('Unauthorized membership operation.');
        }
        if ($membership->role === 'leader') {
            throw new \RuntimeException('Guild leaders cannot leave their own guild.');
        }
        if ($membership->guild?->campaign?->restrict_guild_leave) {
            throw new \RuntimeException('Leaving guilds is currently restricted by campaign rules.');
        }

        $membership->update([
            'status' => 'left',
            'left_at' => now(),
        ]);

        PreRegistrationActivityLog::create([
            'campaign_id' => $membership->campaign_id,
            'event_type' => 'guild.member_left',
            'subject_type' => 'guild',
            'subject_id' => $membership->guild_id,
            'description' => "{$registration->username} left guild #{$membership->guild_id}.",
            'ip_address' => request()?->ip(),
        ]);
    }

    public function decideMembership(PreRegistrationGuildMembership $membership, string $decision, ?int $actorUserId = null): PreRegistrationGuildMembership
    {
        if (!in_array($decision, ['approved', 'rejected'], true)) {
            throw new \InvalidArgumentException('Invalid membership decision.');
        }
        if ($membership->status !== 'pending') {
            throw new \RuntimeException('This membership request has already been processed.');
        }

        $membership->update([
            'status' => $decision,
            'responded_at' => now(),
            'responded_by' => $actorUserId,
        ]);

        PreRegistrationActivityLog::create([
            'campaign_id' => $membership->campaign_id,
            'actor_user_id' => $actorUserId,
            'event_type' => "guild.membership_{$decision}",
            'subject_type' => 'guild_membership',
            'subject_id' => $membership->id,
            'description' => "Membership #{$membership->id} was {$decision}.",
            'ip_address' => request()?->ip(),
        ]);

        $this->notifications->notify(
            $membership->guild->campaign,
            'guild_membership_decision',
            'Guild Application ' . ucfirst($decision),
            "Your application to '{$membership->guild->name}' was {$decision}.",
            "guild_dec_{$membership->id}_{$decision}",
            null,
            $membership->registration?->account_id
        );

        if ($decision === 'approved') {
            $this->rewards->evaluateGuildRewards($membership->guild->campaign);
        }

        return $membership->fresh();
    }
}
