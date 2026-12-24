-- Base schema for a fresh install (structure only, no data).
-- Order: schema.sql -> seed_base.sql -> php migrations/migrate.php
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(150) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `blogs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `image` varchar(255) DEFAULT '',
  `author` varchar(100) DEFAULT 'Admin',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `is_indexable` tinyint(1) DEFAULT 1,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `blogs_public` (`is_active`,`is_indexable`,`created_at`),
  KEY `blogs_brand` (`brand_id`),
  KEY `blogs_category` (`category_id`),
  KEY `blogs_published` (`is_active`,`published_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `brand_faqs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int(10) unsigned NOT NULL,
  `question` varchar(500) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `brand_id` (`brand_id`,`is_active`,`sort_order`),
  CONSTRAINT `brand_faqs_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `brand_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int(10) unsigned NOT NULL,
  `image` varchar(255) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `brand_id` (`brand_id`,`sort_order`),
  CONSTRAINT `brand_images_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `brand_sections` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_id` int(10) unsigned NOT NULL,
  `section_key` varchar(50) NOT NULL,
  `content` longtext DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brand_id` (`brand_id`,`section_key`),
  CONSTRAINT `brand_sections_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `brands` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `category_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `tagline` varchar(255) DEFAULT '',
  `whatsapp_number` varchar(30) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT '',
  `is_featured` tinyint(1) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `slug` varchar(180) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `investment_min` bigint(20) unsigned DEFAULT NULL,
  `investment_max` bigint(20) unsigned DEFAULT NULL,
  `franchise_fee_min` bigint(20) unsigned DEFAULT NULL,
  `franchise_fee_max` varchar(100) DEFAULT NULL,
  `royalty_fee_text` varchar(255) DEFAULT NULL,
  `estimated_bep_min_months` varchar(100) DEFAULT NULL,
  `estimated_bep_max_months` varchar(100) DEFAULT NULL,
  `year_established` smallint(5) unsigned DEFAULT NULL,
  `outlet_count` int(10) unsigned DEFAULT NULL,
  `minimum_space_sqm` decimal(10,2) DEFAULT NULL,
  `business_model` varchar(100) DEFAULT NULL,
  `legal_status` varchar(255) DEFAULT NULL,
  `official_source_url` varchar(500) DEFAULT NULL,
  `last_verified_at` datetime DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `is_indexable` tinyint(1) DEFAULT 1,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `brands_slug_unique` (`slug`),
  KEY `category_id` (`category_id`),
  KEY `brands_public` (`is_active`,`is_indexable`,`category_id`),
  KEY `brands_investment` (`is_active`,`investment_min`,`investment_max`),
  CONSTRAINT `brands_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `icon` varchar(20) DEFAULT '?',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `description` longtext DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `is_indexable` tinyint(1) DEFAULT 1,
  `context` longtext DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `comparisons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `brand_a_id` int(10) unsigned NOT NULL,
  `brand_b_id` int(10) unsigned NOT NULL,
  `slug` varchar(380) NOT NULL,
  `intro` longtext DEFAULT NULL,
  `analysis` longtext DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 0,
  `is_indexable` tinyint(1) DEFAULT 0,
  `seo_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `brand_a_id` (`brand_a_id`),
  KEY `brand_b_id` (`brand_b_id`),
  CONSTRAINT `comparisons_ibfk_1` FOREIGN KEY (`brand_a_id`) REFERENCES `brands` (`id`),
  CONSTRAINT `comparisons_ibfk_2` FOREIGN KEY (`brand_b_id`) REFERENCES `brands` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `interactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `interaction_uuid` varchar(50) NOT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `event_type` varchar(50) NOT NULL,
  `page_path` text DEFAULT NULL,
  `attribution` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `interaction_uuid` (`interaction_uuid`),
  KEY `brand_id` (`brand_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `interactions_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `leads` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `lead_uuid` varchar(50) NOT NULL,
  `submission_key` char(64) NOT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `phone` varchar(50) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `city` varchar(150) DEFAULT NULL,
  `budget_range` varchar(100) DEFAULT NULL,
  `timeline` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `source_domain` varchar(100) NOT NULL,
  `landing_page` text DEFAULT NULL,
  `referrer` text DEFAULT NULL,
  `utm_source` varchar(255) DEFAULT NULL,
  `utm_medium` varchar(255) DEFAULT NULL,
  `utm_campaign` varchar(255) DEFAULT NULL,
  `utm_content` varchar(255) DEFAULT NULL,
  `utm_term` varchar(255) DEFAULT NULL,
  `gclid` varchar(255) DEFAULT NULL,
  `gbraid` varchar(255) DEFAULT NULL,
  `wbraid` varchar(255) DEFAULT NULL,
  `lead_score` smallint(6) DEFAULT 0,
  `lead_temperature` enum('cold','warm','hot') DEFAULT 'cold',
  `lead_status` varchar(50) DEFAULT 'new',
  `qualified_at` datetime DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `deal_value` decimal(15,2) DEFAULT NULL,
  `consent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `first_utm_source` varchar(255) DEFAULT NULL,
  `first_utm_medium` varchar(255) DEFAULT NULL,
  `first_utm_campaign` varchar(255) DEFAULT NULL,
  `first_utm_content` varchar(255) DEFAULT NULL,
  `first_utm_term` varchar(255) DEFAULT NULL,
  `first_gclid` varchar(255) DEFAULT NULL,
  `first_gbraid` varchar(255) DEFAULT NULL,
  `first_wbraid` varchar(255) DEFAULT NULL,
  `conversion_utm_source` varchar(255) DEFAULT NULL,
  `conversion_utm_medium` varchar(255) DEFAULT NULL,
  `conversion_utm_campaign` varchar(255) DEFAULT NULL,
  `conversion_utm_content` varchar(255) DEFAULT NULL,
  `conversion_utm_term` varchar(255) DEFAULT NULL,
  `conversion_gclid` varchar(255) DEFAULT NULL,
  `conversion_gbraid` varchar(255) DEFAULT NULL,
  `conversion_wbraid` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lead_uuid` (`lead_uuid`),
  UNIQUE KEY `submission_key` (`submission_key`),
  KEY `brand_id` (`brand_id`),
  KEY `created_at` (`created_at`),
  KEY `lead_status` (`lead_status`),
  KEY `lead_temperature` (`lead_temperature`),
  KEY `gclid` (`gclid`),
  KEY `utm_campaign` (`utm_campaign`(100)),
  CONSTRAINT `leads_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `news_articles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(200) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `summary` varchar(500) DEFAULT NULL,
  `category` varchar(30) NOT NULL DEFAULT 'waralaba',
  `image` varchar(255) DEFAULT NULL,
  `image_caption` varchar(255) DEFAULT NULL,
  `content` mediumtext NOT NULL,
  `source_url` varchar(700) NOT NULL,
  `source_hash` char(64) NOT NULL,
  `source_name` varchar(150) DEFAULT NULL,
  `source_title` varchar(500) DEFAULT NULL,
  `source_published_at` datetime DEFAULT NULL,
  `brand_id` int(10) unsigned DEFAULT NULL,
  `review_note` varchar(1000) DEFAULT NULL,
  `model` varchar(120) DEFAULT NULL,
  `status` enum('draft','published','rejected') NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_news_source` (`source_hash`),
  UNIQUE KEY `uq_news_slug` (`slug`),
  KEY `idx_news_status` (`status`,`published_at`),
  KEY `brand_id` (`brand_id`),
  KEY `idx_news_category` (`status`,`category`,`published_at`),
  CONSTRAINT `news_articles_ibfk_1` FOREIGN KEY (`brand_id`) REFERENCES `brands` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `pages` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(180) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `is_indexable` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `rate_limits` (
  `bucket` char(64) NOT NULL,
  `attempts` int(10) unsigned NOT NULL DEFAULT 1,
  `expires_at` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`bucket`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `redirects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `old_path` varchar(500) NOT NULL,
  `new_path` varchar(500) DEFAULT NULL,
  `http_code` smallint(5) unsigned DEFAULT 301,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `old_path` (`old_path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `schema_migrations` (
  `version` varchar(190) NOT NULL,
  `applied_at` datetime NOT NULL,
  PRIMARY KEY (`version`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `stats` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `label` varchar(100) NOT NULL,
  `value` varchar(50) NOT NULL,
  `icon` varchar(20) DEFAULT '?',
  `sort_order` int(11) DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `steps` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(20) DEFAULT '✅',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `photo` varchar(255) DEFAULT '',
  `business` varchar(150) DEFAULT '',
  `city` varchar(100) DEFAULT '',
  `rating` tinyint(4) DEFAULT 5,
  `content` text NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
CREATE TABLE IF NOT EXISTS `visitor_attributions` (
  `visitor_id` char(64) NOT NULL,
  `payload` text NOT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `session_payload` text DEFAULT NULL,
  `session_updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`visitor_id`),
  KEY `expires_at` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


SET FOREIGN_KEY_CHECKS=1;
