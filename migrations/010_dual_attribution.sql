-- Additive migration: Add first-touch and conversion-touch attribution columns
ALTER TABLE `leads` ADD COLUMN `first_utm_source` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_utm_medium` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_utm_campaign` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_utm_content` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_utm_term` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_gclid` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_gbraid` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `first_wbraid` VARCHAR(255) NULL;

ALTER TABLE `leads` ADD COLUMN `conversion_utm_source` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_utm_medium` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_utm_campaign` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_utm_content` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_utm_term` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_gclid` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_gbraid` VARCHAR(255) NULL;
ALTER TABLE `leads` ADD COLUMN `conversion_wbraid` VARCHAR(255) NULL;

-- Backfill existing leads: existing utm_* are treated as first-touch
UPDATE `leads` SET 
    `first_utm_source` = `utm_source`,
    `first_utm_medium` = `utm_medium`,
    `first_utm_campaign` = `utm_campaign`,
    `first_utm_content` = `utm_content`,
    `first_utm_term` = `utm_term`,
    `first_gclid` = `gclid`,
    `first_gbraid` = `gbraid`,
    `first_wbraid` = `wbraid`
WHERE `first_utm_source` IS NULL AND (`utm_source` IS NOT NULL OR `gclid` IS NOT NULL OR `gbraid` IS NOT NULL OR `wbraid` IS NOT NULL);

-- Expand visitor_attributions to track session explicitly
ALTER TABLE `visitor_attributions` ADD COLUMN `session_payload` TEXT NULL;
ALTER TABLE `visitor_attributions` ADD COLUMN `session_updated_at` DATETIME NULL;
