-- Additive migration; CLI runner skips existing columns.
ALTER TABLE `categories` ADD COLUMN `description` LONGTEXT NULL;
ALTER TABLE `categories` ADD COLUMN `seo_title` VARCHAR(255) NULL;
ALTER TABLE `categories` ADD COLUMN `meta_description` VARCHAR(320) NULL;
ALTER TABLE `categories` ADD COLUMN `updated_at` DATETIME NULL;
ALTER TABLE `categories` ADD COLUMN `is_indexable` TINYINT(1) DEFAULT 1;
ALTER TABLE `categories` ADD COLUMN `context` LONGTEXT NULL;
