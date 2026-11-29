<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Module Configuration & Feature Flags
    |--------------------------------------------------------------------------
    | Each module can be individually enabled or disabled by server admins.
    */
    'modules' => [
        'account' => [
            'name' => 'Account System',
            'description' => 'Registration, login, password recovery, profile and security.',
            'version' => '1.0.0',
            'enabled' => true,
            'protected' => true, // Essential core module
        ],
        'pre_registration' => [
            'name' => 'Pre-Registration & Campaigns',
            'description' => 'Unified pre-registration campaigns, milestone & early-bird rewards, guild recruitment, and referral tracking.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'character' => [
            'name' => 'Character Profiles',
            'description' => 'Character viewer, management, self-services, equipment, and unstuck tools.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'character_creation' => [
            'name' => 'Online Character Creation',
            'description' => 'Web-based Ragnarok Online character creation with configurable jobs, levels, appearance, and starting gear.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'rankings' => [
            'name' => 'Rankings & Leaderboards',
            'description' => 'Base/Job level, Zeny, MVP kills, Guild, and PvP leaderboards.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'guild' => [
            'name' => 'Guild Directory',
            'description' => 'Guild rosters, castles, and emblem rendering.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'server_info' => [
            'name' => 'Server Information & Status',
            'description' => 'Live server status, rates, and online player tracking.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'database' => [
            'name' => 'Database',
            'description' => 'Comprehensive game database covering items, monsters, and maps.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'news' => [
            'name' => 'News & CMS',
            'description' => 'Patch notes, server announcements, and event posts.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'downloads' => [
            'name' => 'Client Downloads',
            'description' => 'Download links and mirror management for players.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'donations' => [
            'name' => 'Donation System',
            'description' => 'Donation packages, reward credit logs, and verification.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'cash_shop' => [
            'name' => 'Cash Shop & Web Mall',
            'description' => 'Web item mall for spending Cash Points with instant in-game escrow delivery.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'gallery' => [
            'name' => 'Media & Gallery',
            'description' => 'Screenshots, concept art, and community media gallery.',
            'version' => '1.0.0',
            'enabled' => false,
        ],
        'marketplace' => [
            'name' => 'Player Marketplace',
            'description' => 'Player-to-player trade house for escrowed items using Zeny or Cash Points.',
            'version' => '1.0.0',
            'enabled' => false,
        ],
        'support' => [
            'name' => 'Support Center & Tickets',
            'description' => 'Two-way player support ticket management system with attachments and staff assignment.',
            'version' => '1.0.0',
            'enabled' => false,
        ],
        'faq' => [
            'name' => 'FAQ & Knowledge Base',
            'description' => 'Categorized server questions, knowledge base, search, and player feedback.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'attendance' => [
            'name' => 'Daily Rewards & Attendance',
            'description' => 'Configurable daily login calendar, streaks, milestone rewards, and multi-campaign player rewards.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'forum' => [
            'name' => 'Community Forum & Reputation',
            'description' => 'Discussion boards, topics, reactions, optional Ragnarok character identity, and reputation system.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
        'redeem_codes' => [
            'name' => 'Redeem Codes & Promotions',
            'description' => 'Promotional code campaigns, bulk code generation, and multi-reward escrow/currency delivery.',
            'version' => '1.0.0',
            'enabled' => true,
        ],
    ],
];

