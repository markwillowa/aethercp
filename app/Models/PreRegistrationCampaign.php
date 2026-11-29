<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PreRegistrationCampaign extends Model
{
    use SoftDeletes;

    protected $table = 'pre_reg_campaigns';

    protected $fillable = [
        'name', 'slug', 'description', 'banner_url', 'logo_url',
        'starts_at', 'ends_at', 'launch_at', 'capacity', 'status', 'is_public',
        'registration_mode', 'theme', 'individual_enabled', 'guild_enabled',
        'referral_enabled', 'milestone_enabled', 'early_bird_enabled',
        'guild_rewards_enabled', 'restrict_guild_leave', 'recalculation_policy',
        'field_config', 'section_config', 'referral_reward_config',
        'notification_config', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'launch_at' => 'datetime',
            'capacity' => 'integer',
            'is_public' => 'boolean',
            'individual_enabled' => 'boolean',
            'guild_enabled' => 'boolean',
            'referral_enabled' => 'boolean',
            'milestone_enabled' => 'boolean',
            'early_bird_enabled' => 'boolean',
            'guild_rewards_enabled' => 'boolean',
            'restrict_guild_leave' => 'boolean',
            'field_config' => 'array',
            'section_config' => 'array',
            'referral_reward_config' => 'array',
            'notification_config' => 'array',
        ];
    }

    public function getTheme(): string
    {
        return $this->theme ?: 'default';
    }

    public static function availableThemes(): array
    {
        return [
            'landverse' => [
                'name' => 'Landverse Crystal Light',
                'badge' => 'RO Classic Light',
                'description' => 'Bright celestial sky blue theme, clean cards, sticky floating poring pill, and dual sidebars (similar to RO Landverse Classic).',
                'preview_accent' => 'from-sky-400 to-blue-600',
            ],
            'default' => [
                'name' => 'Aether Deep Navy & Gold',
                'badge' => 'Dark Fantasy',
                'description' => 'Dark royal navy background, glowing amber borders, and gold accents.',
                'preview_accent' => 'from-amber-400 to-yellow-600',
            ],
            'aether-chronicles' => [
                'name' => 'Royal Chronicles Gold',
                'badge' => 'Majestic Gold',
                'description' => 'Deep purple-slate with royal gold framing and high-contrast typography.',
                'preview_accent' => 'from-yellow-400 to-amber-700',
            ],
            'aether-payon' => [
                'name' => 'Payon Eastern Bamboo',
                'badge' => 'Asian Fantasy',
                'description' => 'Warm earth tones, wooden textures, and bamboo aesthetic.',
                'preview_accent' => 'from-amber-600 to-stone-800',
            ],
            'aether-prestige' => [
                'name' => 'Prestige Onyx & Silver',
                'badge' => 'Luxury Slate',
                'description' => 'Minimalist modern dark theme with silver and subtle indigo glow.',
                'preview_accent' => 'from-slate-400 to-slate-700',
            ],
            'elysian' => [
                'name' => 'Elysian Mythic Realm',
                'badge' => 'Mythic Gold',
                'description' => 'Golden celestial clouds, Valkyrie feathers, and warm divine glow.',
                'preview_accent' => 'from-amber-300 to-orange-500',
            ],
            'ragnarok-classic' => [
                'name' => 'Ragnarok Classic Midgard',
                'badge' => 'Retro Classic',
                'description' => 'Nostalgic parchment aesthetic inspired by original RO website.',
                'preview_accent' => 'from-orange-400 to-stone-600',
            ],
        ];
    }

    public static function defaultFieldConfig(): array
    {
        return [
            'full_name' => 'optional',
            'country' => 'optional',
            'discord_username' => 'optional',
            'referral_code' => 'optional',
        ];
    }

    public static function defaultSectionConfig(): array
    {
        return [
            ['key' => 'hero', 'label' => 'Campaign Hero', 'enabled' => true, 'order' => 1],
            ['key' => 'progress', 'label' => 'Registration Progress', 'enabled' => true, 'order' => 2],
            ['key' => 'individual', 'label' => 'Individual Pre-Registration', 'enabled' => true, 'order' => 3],
            ['key' => 'milestones', 'label' => 'Milestone Rewards', 'enabled' => true, 'order' => 4],
            ['key' => 'early_bird', 'label' => 'Early Bird Rewards', 'enabled' => true, 'order' => 5],
            ['key' => 'guilds', 'label' => 'Guild Pre-Registration & Directory', 'enabled' => true, 'order' => 6],
            ['key' => 'referral', 'label' => 'Referral Program', 'enabled' => true, 'order' => 7],
            ['key' => 'faq', 'label' => 'Frequently Asked Questions', 'enabled' => true, 'order' => 8],
        ];
    }

    public static function defaultNotificationConfig(): array
    {
        return [
            'registration_success' => true,
            'registration_approved' => true,
            'guild_approved' => true,
            'guild_membership_request' => true,
            'guild_membership_decision' => true,
            'milestone_unlocked' => true,
            'early_bird_qualified' => true,
            'reward_delivered' => true,
            'reward_failed' => true,
            'campaign_ending' => true,
            'launch_announcement' => true,
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PreRegistration::class, 'campaign_id');
    }

    public function eligibleRegistrations(): HasMany
    {
        return $this->registrations()
            ->where('is_eligible', true)
            ->whereIn('status', ['pending', 'approved', 'converted']);
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(PreRegistrationMilestone::class, 'campaign_id')->orderBy('sort_order')->orderBy('target_count');
    }

    public function earlyBirdTiers(): HasMany
    {
        return $this->hasMany(PreRegistrationEarlyBirdTier::class, 'campaign_id')->orderBy('sort_order')->orderBy('max_slots');
    }

    public function guilds(): HasMany
    {
        return $this->hasMany(PreRegistrationGuild::class, 'campaign_id');
    }

    public function guildRewards(): HasMany
    {
        return $this->hasMany(PreRegistrationGuildReward::class, 'campaign_id');
    }

    public function referrals(): HasMany
    {
        return $this->hasMany(PreRegistrationReferral::class, 'campaign_id');
    }

    public function rewardDistributions(): HasMany
    {
        return $this->hasMany(PreRegistrationRewardDistribution::class, 'campaign_id');
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(PreRegistrationFaq::class, 'campaign_id')->orderBy('sort_order')->orderBy('id');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(PreRegistrationActivityLog::class, 'campaign_id')->latest();
    }

    public function isAcceptingRegistrations(): bool
    {
        if ($this->status !== 'active') {
            return false;
        }
        $now = now();
        if ($this->starts_at && $now->lt($this->starts_at)) {
            return false;
        }
        if ($this->ends_at && $now->gt($this->ends_at)) {
            return false;
        }
        if ($this->capacity && $this->eligibleRegistrations()->count() >= $this->capacity) {
            return false;
        }
        return true;
    }

    public function sectionImage(string $sectionKey, string $field = 'image_url', ?string $default = null): ?string
    {
        $sections = $this->section_config ?? self::defaultSectionConfig();
        foreach ($sections as $sec) {
            if (($sec['key'] ?? null) === $sectionKey && !empty($sec[$field])) {
                return $sec[$field];
            }
        }
        return $default;
    }

    /**
     * Section links for the Landverse landing page, limited to the features this campaign has enabled.
     *
     * @return array<int, array{id: string, label: string, icon: string}>
     */
    public static function landingNav(self $campaign): array
    {
        return array_values(array_filter([
            $campaign->milestone_enabled ? ['id' => 'milestones', 'label' => 'Milestones', 'icon' => 'trophy'] : null,
            ['id' => 'news', 'label' => 'Perks', 'icon' => 'gift'],
            ['id' => 'classes', 'label' => 'Classes', 'icon' => 'swords'],
            $campaign->guild_enabled ? ['id' => 'guilds', 'label' => 'Guilds', 'icon' => 'flag'] : null,
            ($campaign->early_bird_enabled || $campaign->referral_enabled) ? ['id' => 'early-bird', 'label' => 'Early Bird', 'icon' => 'crown'] : null,
            ['id' => 'faq', 'label' => 'FAQ', 'icon' => 'help-circle'],
        ]));
    }

    /**
     * Admin-configurable landing images, keyed by "section.field".
     * `fallback` is the bundled image the landing themes use when the slot is empty
     * (null = the slot is simply hidden when empty).
     */
    public static function sectionImageSlots(): array
    {
        return [
            'hero.image_url' => ['section' => 'hero', 'field' => 'image_url', 'label' => 'Hero Background', 'kind' => 'background', 'fallback' => 'themes/pre-register/image-0.jpg'],
            'hero.char_url' => ['section' => 'hero', 'field' => 'char_url', 'label' => 'Hero Character Art', 'kind' => 'character', 'fallback' => null],
            'milestones.image_url' => ['section' => 'milestones', 'field' => 'image_url', 'label' => 'Milestone Background', 'kind' => 'background', 'fallback' => 'themes/pre-register/image-1.jpg'],
            'milestones.char_url' => ['section' => 'milestones', 'field' => 'char_url', 'label' => 'Milestone Character Art', 'kind' => 'character', 'fallback' => null],
            'guilds.image_url' => ['section' => 'guilds', 'field' => 'image_url', 'label' => 'Guild Recruitment Background', 'kind' => 'background', 'fallback' => 'themes/pre-register/image-2.jpg'],
            'early_bird.image_url' => ['section' => 'early_bird', 'field' => 'image_url', 'label' => 'Early Bird Background', 'kind' => 'background', 'fallback' => 'themes/pre-register/image-3.jpg'],
            'faq.image_url' => ['section' => 'faq', 'field' => 'image_url', 'label' => 'FAQ Background', 'kind' => 'background', 'fallback' => 'themes/pre-register/image-4.jpg'],
        ];
    }
}
