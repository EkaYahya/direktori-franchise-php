-- Scheduled articles: rows with published_at in the future stay hidden until that time (WIB).
-- includes/functions.php blogScheduleReady() also adds this on first use; the runner skips what exists.
ALTER TABLE `blogs` ADD COLUMN `published_at` DATETIME NULL;
UPDATE blogs SET published_at=created_at WHERE published_at IS NULL;
ALTER TABLE blogs ADD INDEX blogs_published (is_active, published_at);
