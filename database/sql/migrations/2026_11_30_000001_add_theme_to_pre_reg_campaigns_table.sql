-- Migration: Add theme to pre_reg_campaigns
ALTER TABLE `pre_reg_campaigns` ADD COLUMN `theme` VARCHAR(60) NOT NULL DEFAULT 'default' AFTER `registration_mode`;
