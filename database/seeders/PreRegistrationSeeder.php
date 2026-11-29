<?php

namespace Database\Seeders;

use App\Models\PreRegistrationCampaign;
use App\Models\PreRegistrationEarlyBirdTier;
use App\Models\PreRegistrationFaq;
use App\Models\PreRegistrationGuild;
use App\Models\PreRegistrationGuildReward;
use App\Models\PreRegistrationMilestone;
use App\Services\PreRegistration\PreRegistrationGuildService;
use App\Services\PreRegistration\PreRegistrationRewardService;
use App\Services\PreRegistration\PreRegistrationService;
use Illuminate\Database\Seeder;

class PreRegistrationSeeder extends Seeder
{
    public function run(): void
    {
        $defaultSections = PreRegistrationCampaign::defaultSectionConfig();

        $campaign = PreRegistrationCampaign::firstOrCreate(
            ['slug' => 'grand-opening-2026'],
            [
                'name' => 'FreynixRO Grand Opening Pre-Registration',
                'description' => 'Reserve your adventurer name, form your guild before launch, unlock server-wide milestone rewards, and claim limited Early Bird founder packs!',
                'starts_at' => now()->subDays(2),
                'ends_at' => now()->addDays(20),
                'launch_at' => now()->addDays(21),
                'capacity' => 5000,
                'status' => 'active',
                'is_public' => true,
                'registration_mode' => 'pre_reg_only',
                'individual_enabled' => true,
                'guild_enabled' => true,
                'referral_enabled' => true,
                'milestone_enabled' => true,
                'early_bird_enabled' => true,
                'guild_rewards_enabled' => true,
                'restrict_guild_leave' => false,
                'recalculation_policy' => 'keep_unlocked',
                'field_config' => PreRegistrationCampaign::defaultFieldConfig(),
                'section_config' => $defaultSections,
                'notification_config' => PreRegistrationCampaign::defaultNotificationConfig(),
                'referral_reward_config' => [
                    'rewards' => [[
                        'type' => 'cash_points',
                        'name' => 'Recruiter 25 Cash Points',
                        'quantity' => 25,
                    ]],
                ],
            ]
        );

        if (str_contains((string) $campaign->sectionImage('hero', 'image_url'), 'hero/image-0.jpg') || str_contains((string) $campaign->sectionImage('hero', 'image_url'), 'hero-sky.jpg')) {
            $campaign->update(['section_config' => $defaultSections]);
        }

        $milestones = [
            ['title' => '100 Adventurers Pack', 'target_count' => 100, 'description' => '50 Cash Points for every eligible pre-registrant.', 'rewards' => [['type' => 'cash_points', 'name' => '50 Cash Points', 'quantity' => 50]], 'sort_order' => 1],
            ['title' => '250 Adventurers Pack', 'target_count' => 250, 'description' => '10x Yggdrasil Berry Supply Box.', 'rewards' => [['type' => 'item', 'name' => 'Yggdrasil Berry', 'item_id' => 607, 'quantity' => 10]], 'sort_order' => 2],
            ['title' => '500 Adventurers Pack', 'target_count' => 500, 'description' => '100 Cash Points + 250,000 Zeny Launch Grant.', 'rewards' => [['type' => 'cash_points', 'name' => '100 Cash Points', 'quantity' => 100]], 'sort_order' => 3],
            ['title' => '1,000 Adventurers Pack', 'target_count' => 1000, 'description' => 'Exclusive Founder Costume & 200 Cash Points.', 'rewards' => [['type' => 'cash_points', 'name' => '200 Cash Points', 'quantity' => 200]], 'sort_order' => 4],
        ];

        foreach ($milestones as $m) {
            PreRegistrationMilestone::firstOrCreate(
                ['campaign_id' => $campaign->id, 'target_count' => $m['target_count']],
                array_merge($m, ['campaign_id' => $campaign->id, 'is_enabled' => true])
            );
        }

        $tiers = [
            ['name' => 'First 50 Founders', 'max_slots' => 50, 'description' => 'Exclusive Early Bird Headgear & 100 Cash Points.', 'rewards' => [['type' => 'cash_points', 'name' => 'Founder 100 CP', 'quantity' => 100]], 'sort_order' => 1],
            ['name' => 'First 100 Pioneers', 'max_slots' => 100, 'description' => '200 Cash Points Launch Bonus.', 'rewards' => [['type' => 'cash_points', 'name' => 'Pioneer 200 CP', 'quantity' => 200]], 'sort_order' => 2],
            ['name' => 'First 250 Vanguards', 'max_slots' => 250, 'description' => '5x Old Card Album Supply.', 'rewards' => [['type' => 'item', 'name' => 'Old Card Album', 'item_id' => 616, 'quantity' => 5]], 'sort_order' => 3],
        ];

        foreach ($tiers as $t) {
            PreRegistrationEarlyBirdTier::firstOrCreate(
                ['campaign_id' => $campaign->id, 'name' => $t['name']],
                array_merge($t, ['campaign_id' => $campaign->id, 'is_enabled' => true])
            );
        }

        PreRegistrationGuildReward::firstOrCreate(
            ['campaign_id' => $campaign->id, 'title' => 'Guild Launch Supply (5+ Verified Members)'],
            [
                'description' => 'Awarded to guild leaders whose pre-registered guild has at least 5 linked and 3 verified members.',
                'min_linked_members' => 5,
                'min_verified_members' => 3,
                'delivery_mode' => 'leader',
                'rewards' => [['type' => 'cash_points', 'name' => 'Guild Leader 500 CP', 'quantity' => 500]],
                'is_enabled' => true,
            ]
        );

        $faqs = [
            ['question' => 'What is pre-registration?', 'answer' => 'Pre-registration lets you reserve your account name, form or join a guild, and qualify for milestone and early-bird launch rewards before the server opens.', 'sort_order' => 1],
            ['question' => 'Is pre-registration free?', 'answer' => 'Yes, pre-registration is 100% free for all players and guilds.', 'sort_order' => 2],
            ['question' => 'How do I claim my pre-registration rewards?', 'answer' => 'Once your registration is approved and linked to your rAthena game account, Cash Points are credited automatically and item/Zeny rewards appear in your Escrow Inbox.', 'sort_order' => 3],
            ['question' => 'Can I register my guild and recruit members before launch?', 'answer' => 'Yes! Guild leaders can submit a guild pre-registration, get listed in the approved guild directory, and review member applications.', 'sort_order' => 4],
        ];

        foreach ($faqs as $f) {
            PreRegistrationFaq::firstOrCreate(
                ['campaign_id' => $campaign->id, 'question' => $f['question']],
                array_merge($f, ['campaign_id' => $campaign->id, 'is_published' => true])
            );
        }

        // Seed sample registrations & guilds if none exist yet
        if ($campaign->registrations()->count() === 0) {
            $preRegService = app(PreRegistrationService::class);
            $guildService = app(PreRegistrationGuildService::class);

            $r1 = $preRegService->registerIndividual($campaign, ['username' => 'PayonArcher', 'email' => 'archer@freynix.ro', 'country' => 'PH']);
            $r2 = $preRegService->registerIndividual($campaign, ['username' => 'PronteraKnight', 'email' => 'knight@freynix.ro', 'country' => 'US', 'referral_code' => $r1->referral_code]);
            $r3 = $preRegService->registerIndividual($campaign, ['username' => 'GeffenWizard', 'email' => 'wizard@freynix.ro', 'country' => 'SG', 'referral_code' => $r1->referral_code]);

            $preRegService->approveRegistration($r1);
            $preRegService->approveRegistration($r2);

            $g1 = $guildService->registerGuild($campaign, [
                'name' => 'Payon Guardians',
                'description' => 'A traditional eastern WoE & MVP guild welcoming active adventurers.',
                'guild_type' => 'Competitive WoE',
                'expected_members' => 35,
                'primary_language' => 'English',
                'recruitment_status' => 'open',
                'playstyles' => ['War of Emperium', 'MVP Hunting', 'PvP'],
                'leader_name' => 'PayonArcher',
                'contact_email' => 'archer@freynix.ro',
            ], $r1);
            $guildService->approveGuild($g1);
            $g1->update(['is_featured' => true]);

            $joinReq = $guildService->requestJoin($g1, $r2, 'Veteran tank ready for WoE!');
            $guildService->decideMembership($joinReq, 'approved');

            app(PreRegistrationRewardService::class)->evaluateCampaignProgress($campaign);
        }
    }
}
