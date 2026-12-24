-- Additive migration; CLI runner skips existing columns.
ALTER TABLE `blogs` ADD COLUMN `updated_at` DATETIME NULL;
ALTER TABLE `blogs` ADD COLUMN `seo_title` VARCHAR(255) NULL;
ALTER TABLE `blogs` ADD COLUMN `meta_description` VARCHAR(320) NULL;
ALTER TABLE `blogs` ADD COLUMN `is_indexable` TINYINT(1) DEFAULT 1;
ALTER TABLE `blogs` ADD COLUMN `brand_id` INT UNSIGNED NULL;
ALTER TABLE `blogs` ADD COLUMN `category_id` INT UNSIGNED NULL;
