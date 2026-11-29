-- AetherCP Pre-Registration Seeder SQL
-- Safe to run after 2026_11_27_000003_create_pre_registration_tables.sql

INSERT INTO `pre_reg_campaigns` (
  `name`, `slug`, `description`, `starts_at`, `ends_at`, `launch_at`, `capacity`,
  `status`, `is_public`, `registration_mode`, `individual_enabled`, `guild_enabled`,
  `referral_enabled`, `milestone_enabled`, `early_bird_enabled`, `guild_rewards_enabled`,
  `restrict_guild_leave`, `recalculation_policy`, `created_at`, `updated_at`
)
SELECT
  'FreynixRO Grand Opening Pre-Registration',
  'grand-opening-2026',
  'Reserve your adventurer name, form your guild before launch, unlock server-wide milestone rewards, and claim limited Early Bird founder packs!',
  NOW() - INTERVAL 2 DAY,
  NOW() + INTERVAL 20 DAY,
  NOW() + INTERVAL 21 DAY,
  5000,
  'active',
  1,
  'pre_reg_only',
  1, 1, 1, 1, 1, 1, 0,
  'keep_unlocked',
  NOW(), NOW()
WHERE NOT EXISTS (SELECT 1 FROM `pre_reg_campaigns` WHERE `slug` = 'grand-opening-2026');
