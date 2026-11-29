<?php

namespace App\Services\PreRegistration;

use App\Contracts\PasswordHasherInterface;
use App\Contracts\Repositories\AccountRepositoryInterface;
use App\Models\ActivityLog;
use App\Models\PreRegistration;
use App\Models\PreRegistrationActivityLog;
use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationReferral;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PreRegistrationService
{
    public function __construct(
        protected AccountRepositoryInterface $accounts,
        protected PasswordHasherInterface $hasher,
        protected PreRegistrationRewardService $rewardService,
        protected PreRegistrationNotificationService $notifications
    ) {}

    /**
     * Resolve the active public campaign (or a specific slug).
     */
    public function resolvePublicCampaign(?string $slug = null): ?PreRegistrationCampaign
    {
        if ($slug) {
            return PreRegistrationCampaign::where('slug', $slug)
                ->where('is_public', true)
                ->first();
        }

        return PreRegistrationCampaign::where('is_public', true)
            ->whereIn('status', ['active', 'scheduled'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Prevent conflicting active/public campaigns with overlapping slugs or active public default flows.
     */
    public function validateCampaignConflict(array $data, ?PreRegistrationCampaign $ignore = null): void
    {
        $slug = Str::slug($data['slug'] ?? $data['name']);
        $dupSlug = PreRegistrationCampaign::where('slug', $slug)
            ->when($ignore, fn($q) => $q->where('id', '!=', $ignore->id))
            ->exists();

        if ($dupSlug) {
            throw new \RuntimeException("Campaign slug '{$slug}' is already in use.");
        }

        if (($data['status'] ?? 'draft') === 'active' && !empty($data['is_public'])) {
            $otherActive = PreRegistrationCampaign::where('status', 'active')
                ->where('is_public', true)
                ->when($ignore, fn($q) => $q->where('id', '!=', $ignore->id))
                ->first();

            if ($otherActive && ($data['registration_mode'] ?? 'pre_reg_only') === $otherActive->registration_mode) {
                throw new \RuntimeException("Another public active campaign ('{$otherActive->name}') already uses the '{$otherActive->registration_mode}' flow. End or unpublish it first.");
            }
        }
    }

    public function duplicateCampaign(PreRegistrationCampaign $source, ?int $actorUserId = null): PreRegistrationCampaign
    {
        return DB::transaction(function () use ($source, $actorUserId) {
            $newSlug = $source->slug . '-copy-' . strtolower(Str::random(4));
            $copy = $source->replicate(['deleted_at']);
            $copy->name = $source->name . ' (Copy)';
            $copy->slug = $newSlug;
            $copy->status = 'draft';
            $copy->is_public = false;
            $copy->created_by = $actorUserId;
            $copy->save();

            foreach ($source->milestones as $m) {
                $mCopy = $m->replicate();
                $mCopy->campaign_id = $copy->id;
                $mCopy->save();
            }

            foreach ($source->earlyBirdTiers as $t) {
                $tCopy = $t->replicate();
                $tCopy->campaign_id = $copy->id;
                $tCopy->save();
            }

            foreach ($source->guildRewards as $gr) {
                $grCopy = $gr->replicate();
                $grCopy->campaign_id = $copy->id;
                $grCopy->save();
            }

            foreach ($source->faqs as $faq) {
                $fCopy = $faq->replicate();
                $fCopy->campaign_id = $copy->id;
                $fCopy->save();
            }

            return $copy;
        });
    }

    /**
     * Register an individual player atomically with immutable sequence numbers and referral validation.
     */
    public function registerIndividual(PreRegistrationCampaign $campaign, array $data, ?string $ipAddress = null): PreRegistration
    {
        if (!$campaign->individual_enabled || !$campaign->isAcceptingRegistrations()) {
            throw new \RuntimeException('Individual pre-registration is not currently open for this campaign.');
        }

        $username = trim($data['username']);
        $email = trim($data['email']);
        $referralInput = trim((string) ($data['referral_code'] ?? ''));

        $registration = DB::transaction(function () use ($campaign, $data, $username, $email, $referralInput, $ipAddress) {
            // Lock campaign row to serialize sequence_number allocation and capacity checks
            $lockedCampaign = PreRegistrationCampaign::where('id', $campaign->id)->lockForUpdate()->firstOrFail();

            if ($lockedCampaign->capacity && $lockedCampaign->eligibleRegistrations()->count() >= $lockedCampaign->capacity) {
                throw new \RuntimeException('This campaign has reached its maximum registration capacity.');
            }

            // Duplicate prevention within campaign
            $dup = PreRegistration::where('campaign_id', $lockedCampaign->id)
                ->where(function ($q) use ($username, $email) {
                    $q->where('username', $username)->orWhere('email', $email);
                })
                ->exists();

            if ($dup) {
                throw new \RuntimeException('A pre-registration with this username or email already exists for this campaign.');
            }

            // Referral validation (prevent self-referral, invalid codes, or circular chains)
            $referrer = null;
            if ($lockedCampaign->referral_enabled && $referralInput !== '') {
                $referrer = PreRegistration::where('campaign_id', $lockedCampaign->id)
                    ->where('referral_code', $referralInput)
                    ->where('is_eligible', true)
                    ->whereIn('status', ['pending', 'approved', 'converted'])
                    ->first();

                if (!$referrer) {
                    throw new \RuntimeException('The provided referral code is invalid or ineligible for this campaign.');
                }

                if (strcasecmp($referrer->username, $username) === 0 || strcasecmp($referrer->email, $email) === 0) {
                    throw new \RuntimeException('Self-referrals are not permitted.');
                }
            }

            // Immutable sequence number
            $nextSeq = (int) (PreRegistration::where('campaign_id', $lockedCampaign->id)->max('sequence_number') ?? 0) + 1;
            $regCode = sprintf('PR-%d-%05d', $lockedCampaign->id, $nextSeq);

            $plainPassword = $data['password'] ?? null;
            $passwordHash = $plainPassword ? Hash::make($plainPassword) : null;
            $gamePasswordHash = $plainPassword ? $this->hasher->hash($plainPassword) : null;

            $accountId = null;
            $userId = null;
            $status = 'pending';
            $approvedAt = null;
            $convertedAt = null;

            // Mode B: Immediate rAthena account creation
            if ($lockedCampaign->registration_mode === 'create_account') {
                if (!$plainPassword) {
                    throw new \RuntimeException('Password is required when instant game account creation is enabled.');
                }

                $created = $this->createLinkedGameAccount($username, $email, $plainPassword, $data['gender'] ?? 'M', $ipAddress);
                $accountId = $created['account_id'];
                $userId = $created['user_id'];
                $status = 'converted';
                $approvedAt = now();
                $convertedAt = now();
            }

            $reg = PreRegistration::create([
                'campaign_id' => $lockedCampaign->id,
                'sequence_number' => $nextSeq,
                'registration_code' => $regCode,
                'user_id' => $userId,
                'account_id' => $accountId,
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
                'game_password_hash' => $gamePasswordHash,
                'gender' => in_array(($data['gender'] ?? 'M'), ['M', 'F'], true) ? ($data['gender'] ?? 'M') : 'M',
                'full_name' => $data['full_name'] ?? null,
                'country' => $data['country'] ?? null,
                'discord_username' => $data['discord_username'] ?? null,
                'referral_code' => strtoupper(Str::random(8)),
                'referred_by_registration_id' => $referrer?->id,
                'status' => $status,
                'is_eligible' => true,
                'approved_at' => $approvedAt,
                'converted_at' => $convertedAt,
                'ip_address' => $ipAddress,
            ]);

            if ($referrer) {
                PreRegistrationReferral::create([
                    'campaign_id' => $lockedCampaign->id,
                    'referrer_registration_id' => $referrer->id,
                    'referred_registration_id' => $reg->id,
                    'status' => 'pending',
                    'is_eligible' => true,
                ]);
            }

            PreRegistrationActivityLog::create([
                'campaign_id' => $lockedCampaign->id,
                'actor_user_id' => $userId,
                'event_type' => 'registration.created',
                'subject_type' => 'registration',
                'subject_id' => $reg->id,
                'description' => "Player '{$reg->username}' pre-registered (#{$reg->sequence_number}, {$reg->registration_code}).",
                'ip_address' => $ipAddress,
            ]);

            return $reg;
        });

        // Evaluate milestones, early bird tiers, and referrals
        $this->rewardService->evaluateCampaignProgress($campaign);
        $this->rewardService->evaluateReferralRewards($campaign);

        $this->notifications->notify(
            $campaign,
            'registration_success',
            'Pre-Registration Confirmed',
            "Welcome {$registration->username}! Your registration number is {$registration->registration_code}.",
            "reg_success_{$registration->id}",
            null,
            $registration->account_id
        );

        return $registration->fresh();
    }

    public function approveRegistration(PreRegistration $registration, ?int $actorUserId = null): PreRegistration
    {
        $registration->update([
            'status' => $registration->account_id ? 'converted' : 'approved',
            'is_eligible' => true,
            'approved_at' => $registration->approved_at ?? now(),
            'rejected_at' => null,
            'rejection_reason' => null,
        ]);

        $this->rewardService->syncRegistrationEligibility($registration);
        $this->rewardService->evaluateCampaignProgress($registration->campaign);
        $this->rewardService->evaluateReferralRewards($registration->campaign);

        PreRegistrationActivityLog::create([
            'campaign_id' => $registration->campaign_id,
            'actor_user_id' => $actorUserId,
            'event_type' => 'registration.approved',
            'subject_type' => 'registration',
            'subject_id' => $registration->id,
            'description' => "Registration {$registration->registration_code} ({$registration->username}) approved.",
            'ip_address' => request()?->ip(),
        ]);

        $this->notifications->notify(
            $registration->campaign,
            'registration_approved',
            'Pre-Registration Approved',
            "Your registration {$registration->registration_code} has been approved.",
            "reg_approved_{$registration->id}",
            null,
            $registration->account_id
        );

        return $registration->fresh();
    }

    public function rejectRegistration(PreRegistration $registration, ?string $reason = null, ?int $actorUserId = null): PreRegistration
    {
        $registration->update([
            'status' => 'rejected',
            'is_eligible' => false,
            'rejected_at' => now(),
            'rejection_reason' => $reason ?: 'Rejected by administrator',
        ]);

        // Invalidate referrals from/for this registration
        PreRegistrationReferral::where('referred_registration_id', $registration->id)
            ->update(['status' => 'invalid', 'is_eligible' => false]);

        $this->rewardService->syncRegistrationEligibility($registration);
        $this->rewardService->evaluateCampaignProgress($registration->campaign);

        PreRegistrationActivityLog::create([
            'campaign_id' => $registration->campaign_id,
            'actor_user_id' => $actorUserId,
            'event_type' => 'registration.rejected',
            'subject_type' => 'registration',
            'subject_id' => $registration->id,
            'description' => "Registration {$registration->registration_code} ({$registration->username}) rejected. Reason: " . ($reason ?: 'N/A'),
            'ip_address' => request()?->ip(),
        ]);

        return $registration->fresh();
    }

    /**
     * Convert an approved (or pending) Mode A pre-registration into a live rAthena game account.
     */
    public function convertToGameAccount(PreRegistration $registration, ?string $fallbackPlainPassword = null, ?int $actorUserId = null): PreRegistration
    {
        if ($registration->account_id && $registration->status === 'converted') {
            return $registration;
        }

        if ($registration->status === 'rejected' || $registration->status === 'cancelled') {
            throw new \RuntimeException('Rejected or cancelled registrations cannot be converted.');
        }

        $gameHash = $registration->game_password_hash;
        $webHash = $registration->password_hash;

        if (!$gameHash) {
            $plain = $fallbackPlainPassword ?: Str::random(12);
            $gameHash = $this->hasher->hash($plain);
            $webHash = Hash::make($plain);
        }

        $existingGame = $this->accounts->findByUsername($registration->username);
        if ($existingGame) {
            $accountId = (int) $existingGame->account_id;
            $user = User::where('username', $registration->username)->first();
        } else {
            $accountId = $this->accounts->create([
                'username' => $registration->username,
                'password' => $gameHash,
                'email' => $registration->email,
                'gender' => $registration->gender ?: 'M',
                'birthdate' => date('Y-m-d'),
                'ip' => $registration->ip_address ?: '127.0.0.1',
            ]);

            $user = User::where('username', $registration->username)->first();
            if (!$user) {
                $user = User::create([
                    'account_id' => $accountId,
                    'username' => $registration->username,
                    'name' => $registration->full_name ?: $registration->username,
                    'email' => $registration->email,
                    'password' => $webHash ?: Hash::make(Str::random(16)),
                    'role' => 'user',
                    'is_active' => true,
                ]);
            }
        }

        $registration->update([
            'account_id' => $accountId,
            'user_id' => $user?->id,
            'status' => 'converted',
            'is_eligible' => true,
            'approved_at' => $registration->approved_at ?? now(),
            'converted_at' => now(),
        ]);

        $this->rewardService->syncRegistrationEligibility($registration);

        PreRegistrationActivityLog::create([
            'campaign_id' => $registration->campaign_id,
            'actor_user_id' => $actorUserId,
            'event_type' => 'registration.converted',
            'subject_type' => 'registration',
            'subject_id' => $registration->id,
            'description' => "Registration {$registration->registration_code} converted to rAthena Account #{$accountId}.",
            'ip_address' => request()?->ip(),
        ]);

        ActivityLog::log('prereg.converted', "Converted pre-registration {$registration->registration_code} to Account #{$accountId}", $accountId);

        return $registration->fresh();
    }

    protected function createLinkedGameAccount(string $username, string $email, string $plainPassword, string $gender, ?string $ip): array
    {
        if ($this->accounts->usernameExists($username) || User::where('username', $username)->exists()) {
            throw new \RuntimeException('This username is already taken in the game database.');
        }
        if (!config('emulator.registration.allow_duplicate_emails', false)) {
            if ($this->accounts->emailExists($email) || User::where('email', $email)->exists()) {
                throw new \RuntimeException('This email address is already registered in the game database.');
            }
        }

        $accountId = $this->accounts->create([
            'username' => $username,
            'password' => $this->hasher->hash($plainPassword),
            'email' => $email,
            'gender' => in_array($gender, ['M', 'F'], true) ? $gender : 'M',
            'birthdate' => date('Y-m-d'),
            'ip' => $ip ?: '127.0.0.1',
        ]);

        $user = User::create([
            'account_id' => $accountId,
            'username' => $username,
            'name' => $username,
            'email' => $email,
            'password' => Hash::make($plainPassword),
            'role' => 'user',
            'is_active' => true,
            'last_login_ip' => $ip,
            'last_login_at' => now(),
        ]);

        return ['account_id' => $accountId, 'user_id' => $user->id];
    }
}
