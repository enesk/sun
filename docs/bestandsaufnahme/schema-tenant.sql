-- Tenant: ID 30, elektrikerportal.com — Struktur der Tenant-Datenbank, ohne Daten.
-- Auswahl: von allen 23 Tenants die meisten Tabellen mit Daten (24 von 51) in der lokalen Datenbank.
-- Erzeugt am 2026-12-09 mit mysqldump --no-data aus der lokalen Datenbank (MySQL 9.3.0). AUTO_INCREMENT-Zaehler entfernt.
-- Code-Stand: 2ed363df. Achtung: lokaler Stand, nicht die Produktion.


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ad_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ads_txt_content` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ad_slots` (
  `id` char(26) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `device_visibility` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ad_slots_position_index` (`position`),
  KEY `ad_slots_position_is_active_sort_order_index` (`position`,`is_active`,`sort_order`),
  CONSTRAINT `ad_slots_chk_1` CHECK (json_valid(`device_visibility`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_metrics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `article_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `window_days` smallint unsigned NOT NULL DEFAULT '28',
  `impressions` int unsigned NOT NULL DEFAULT '0',
  `clicks` int unsigned NOT NULL DEFAULT '0',
  `ctr` decimal(6,4) NOT NULL DEFAULT '0.0000',
  `position` decimal(6,2) DEFAULT NULL,
  `pageviews` int unsigned DEFAULT NULL,
  `adsense_revenue_usd` decimal(10,4) DEFAULT NULL,
  `is_d7` tinyint(1) NOT NULL DEFAULT '0',
  `is_d30` tinyint(1) NOT NULL DEFAULT '0',
  `is_d90` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `article_metrics_article_id_date_unique` (`article_id`,`date`),
  KEY `article_metrics_date_index` (`date`),
  KEY `am_article_d7_index` (`article_id`,`is_d7`),
  KEY `am_article_d30_index` (`article_id`,`is_d30`),
  KEY `am_article_d90_index` (`article_id`,`is_d90`),
  CONSTRAINT `article_metrics_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `article_metrics_raw` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `window_end` date NOT NULL,
  `window_days` smallint unsigned NOT NULL DEFAULT '28',
  `property` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page` varchar(2048) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_path` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `query` varchar(512) COLLATE utf8mb4_unicode_ci NOT NULL,
  `query_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `impressions` int unsigned NOT NULL DEFAULT '0',
  `clicks` int unsigned NOT NULL DEFAULT '0',
  `ctr` decimal(6,4) NOT NULL DEFAULT '0.0000',
  `position` decimal(6,2) DEFAULT NULL,
  `is_article` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `amr_window_page_query_unique` (`window_end`,`page_hash`,`query_hash`),
  KEY `amr_window_article_index` (`window_end`,`is_article`),
  KEY `amr_window_impressions_index` (`window_end`,`impressions`),
  KEY `amr_page_window_index` (`page_hash`,`window_end`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `icon` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `source_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `categories_slug_unique` (`slug`),
  KEY `categories_source_key_index` (`source_key`),
  KEY `idx_categories_parent_sort` (`parent_id`,`sort_order`),
  CONSTRAINT `categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `category_company` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `category_company_category_id_company_id_unique` (`category_id`,`company_id`),
  KEY `idx_catco_company_category` (`company_id`,`category_id`),
  CONSTRAINT `category_company_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `category_company_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ch_cities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `locality_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `postal_code` varchar(4) COLLATE utf8mb4_unicode_ci NOT NULL,
  `additional_digit` smallint unsigned NOT NULL DEFAULT '0',
  `zip_id` int unsigned NOT NULL,
  `municipality_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bfs_number` int unsigned NOT NULL,
  `canton` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address_share` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coord_east` decimal(12,3) DEFAULT NULL,
  `coord_north` decimal(12,3) DEFAULT NULL,
  `language` varchar(2) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'de',
  `valid_from` date DEFAULT NULL,
  `checked` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ch_cities_zip_id_unique` (`zip_id`),
  KEY `ch_cities_postal_code_locality_name_index` (`postal_code`,`locality_name`),
  KEY `ch_cities_postal_code_index` (`postal_code`),
  KEY `ch_cities_municipality_name_index` (`municipality_name`),
  KEY `ch_cities_bfs_number_index` (`bfs_number`),
  KEY `ch_cities_canton_index` (`canton`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `zipcode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `administrative_area_level_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `community` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `checked` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cities_name_administrative_area_level_1_unique` (`name`,`administrative_area_level_1`),
  UNIQUE KEY `cities_slug_unique` (`slug`),
  KEY `cities_name_index` (`name`),
  KEY `cities_administrative_area_level_1_index` (`administrative_area_level_1`),
  KEY `cities_latitude_longitude_index` (`latitude`,`longitude`),
  KEY `idx_cities_zipcode` (`zipcode`),
  KEY `idx_cities_name` (`name`),
  KEY `cities_checked_index` (`checked`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `city_content_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `intro_template` text COLLATE utf8mb4_unicode_ci,
  `faq_templates` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `city_content_templates_chk_1` CHECK (json_valid(`faq_templates`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `city_contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `city_id` bigint unsigned NOT NULL,
  `intro_text` longtext COLLATE utf8mb4_unicode_ci,
  `districts` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `faqs` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `is_published` tinyint(1) NOT NULL DEFAULT '1',
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_generated` tinyint(1) NOT NULL DEFAULT '0',
  `generated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `city_contents_city_id_unique` (`city_id`),
  CONSTRAINT `city_contents_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE,
  CONSTRAINT `city_contents_chk_1` CHECK (json_valid(`districts`)),
  CONSTRAINT `city_contents_chk_2` CHECK (json_valid(`faqs`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `claim_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `comment` text COLLATE utf8mb4_unicode_ci,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `claim_requests_company_id_status_index` (`company_id`,`status`),
  KEY `claim_requests_user_id_status_index` (`user_id`,`status`),
  KEY `claim_requests_status_index` (`status`),
  KEY `claim_requests_user_id_index` (`user_id`),
  CONSTRAINT `claim_requests_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `description_source` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'manual, ai_generated, google',
  `street` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `house_no` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `zipcode` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `tel` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `website` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_facebook` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_instagram` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_linkedin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `social_youtube` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `google_places_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` decimal(2,1) NOT NULL DEFAULT '0.0',
  `rating_count` int unsigned NOT NULL DEFAULT '0',
  `is_premium` tinyint(1) NOT NULL DEFAULT '0',
  `is_verified` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `activation_notified_at` timestamp NULL DEFAULT NULL,
  `logo_path` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `google_added_at` timestamp NULL DEFAULT NULL,
  `google_reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `plan_tier` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'free' COMMENT 'App\\Enums\\PlanTier',
  `plan_started_at` timestamp NULL DEFAULT NULL,
  `plan_ends_at` timestamp NULL DEFAULT NULL,
  `plan_grace_until` timestamp NULL DEFAULT NULL,
  `subscription_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Subscription-ID in der Central-DB',
  `verified_at` timestamp NULL DEFAULT NULL,
  `video_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `monthly_report_opted_out_at` timestamp NULL DEFAULT NULL,
  `monthly_report_sent_period` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_ip_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `suspected_bot_at` timestamp NULL DEFAULT NULL,
  `suspected_bot_score` tinyint unsigned DEFAULT NULL,
  `suspected_bot_reasons_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `suspected_bot_cleared_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `companies_slug_unique` (`slug`),
  UNIQUE KEY `companies_google_places_id_unique` (`google_places_id`),
  KEY `1` (`city_id`),
  KEY `companies_user_id_index` (`user_id`),
  KEY `companies_name_index` (`name`),
  KEY `companies_zipcode_index` (`zipcode`),
  KEY `idx_companies_active` (`is_active`),
  KEY `idx_companies_active_premium` (`is_active`,`is_premium`),
  KEY `idx_companies_active_city` (`is_active`,`city_id`),
  KEY `idx_companies_active_created` (`is_active`,`created_at`),
  KEY `idx_companies_bot_queue` (`google_added_at`,`website`),
  KEY `companies_plan_tier_index` (`plan_tier`),
  KEY `companies_subscription_ref_index` (`subscription_ref`),
  KEY `companies_created_ip_hash_idx` (`created_ip_hash`),
  KEY `companies_suspected_bot_at_idx` (`suspected_bot_at`),
  FULLTEXT KEY `companies_name_description_fulltext` (`name`,`description`),
  CONSTRAINT `1` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `companies_chk_1` CHECK (json_valid(`suspected_bot_reasons_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_description_backups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `column_name` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'description' COMMENT 'Bereinigte Spalte in companies',
  `original_description` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `cleaned_description` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `matched_pattern` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Kommagetrennte Musternamen aus config/seo.php',
  `created_at` timestamp NULL DEFAULT NULL,
  `restored_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cdb_company_column_restored_index` (`company_id`,`column_name`,`restored_at`),
  KEY `cdb_created_at_index` (`created_at`),
  CONSTRAINT `company_description_backups_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_edit_suggestions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `field` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'address, phone, hours, description, other',
  `suggested_value` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `reporter_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reporter_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending, approved, rejected',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_edit_suggestions_company_id_status_index` (`company_id`,`status`),
  KEY `company_edit_suggestions_status_index` (`status`),
  CONSTRAINT `company_edit_suggestions_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `event_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'App\\Constants\\CompanyEventType',
  `occurred_at` timestamp NOT NULL,
  `occurred_hour` timestamp NOT NULL COMMENT 'occurred_at auf die Stunde abgerundet',
  `session_hash` char(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `city_id` bigint unsigned DEFAULT NULL,
  `source` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ce_dedup_unique` (`company_id`,`event_type`,`session_hash`,`occurred_hour`),
  KEY `company_events_city_id_foreign` (`city_id`),
  KEY `ce_occurred_company_type_index` (`occurred_at`,`company_id`,`event_type`),
  CONSTRAINT `company_events_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `company_events_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_inquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `lead_uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'Lead-UUID im Leadsystem, Schluessel fuer doppelte Zustellungen',
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new' COMMENT 'App\\Constants\\CompanyInquiryStatus',
  `answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL COMMENT 'Liste aus key, label, value, value_label; ohne firmenprofil',
  `contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_visible` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'Vorbereitet fuer ein spaeteres Premium-Gate',
  `score` int DEFAULT NULL,
  `result_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `received_at` timestamp NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `contact_purged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_inquiries_lead_uuid_unique` (`lead_uuid`),
  KEY `ci_company_status_received_index` (`company_id`,`status`,`received_at`),
  KEY `ci_purge_index` (`contact_purged_at`,`received_at`),
  CONSTRAINT `company_inquiries_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_inquiries_chk_1` CHECK (json_valid(`answers`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_leads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new' COMMENT 'App\\Constants\\CompanyLeadStatus',
  `answers` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin COMMENT 'Liste aus key, label, type, value, value_label; ohne Kontaktfelder',
  `contact_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `contact_phone` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `funnel_version` int unsigned DEFAULT NULL,
  `quota_period` varchar(7) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Kontingent-Monat YYYY-MM, auf den die Anfrage zaehlt',
  `read_at` timestamp NULL DEFAULT NULL,
  `status_changed_at` timestamp NULL DEFAULT NULL,
  `contact_purged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cl_company_status_created_index` (`company_id`,`status`,`created_at`),
  KEY `cl_purge_index` (`contact_purged_at`,`created_at`),
  CONSTRAINT `company_leads_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `company_leads_chk_1` CHECK (json_valid(`answers`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_opening_hours` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `day_of_week` tinyint unsigned NOT NULL COMMENT '0=Mo, 1=Di, 2=Mi, 3=Do, 4=Fr, 5=Sa, 6=So',
  `opens_at` time DEFAULT NULL,
  `closes_at` time DEFAULT NULL,
  `is_closed` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_opening_hours_company_id_day_of_week_unique` (`company_id`,`day_of_week`),
  KEY `company_opening_hours_day_of_week_index` (`day_of_week`),
  CONSTRAINT `company_opening_hours_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_references` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `year` smallint unsigned DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cr_company_sort_index` (`company_id`,`sort_order`),
  CONSTRAINT `company_references_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_from` int unsigned DEFAULT NULL COMMENT 'Cent, brutto',
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cs_company_sort_index` (`company_id`,`sort_order`),
  CONSTRAINT `company_services_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_stats_daily` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `profile_views` int unsigned NOT NULL DEFAULT '0',
  `phone_clicks` int unsigned NOT NULL DEFAULT '0',
  `website_clicks` int unsigned NOT NULL DEFAULT '0',
  `quote_requests` int unsigned NOT NULL DEFAULT '0',
  `list_impressions` int unsigned NOT NULL DEFAULT '0',
  `widget_views` int unsigned NOT NULL DEFAULT '0',
  `review_replies` int unsigned NOT NULL DEFAULT '0',
  `ranking_position` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `csd_company_date_unique` (`company_id`,`date`),
  KEY `csd_date_index` (`date`),
  CONSTRAINT `company_stats_daily_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_verifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'App\\Constants\\CompanyVerificationDocumentType',
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'App\\Constants\\CompanyVerificationStatus',
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL COMMENT 'users.id in der Central-DB',
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `document_purged_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cv_company_status_index` (`company_id`,`status`),
  KEY `cv_status_created_index` (`status`,`created_at`),
  KEY `cv_purged_reviewed_index` (`document_purged_at`,`reviewed_at`),
  CONSTRAINT `company_verifications_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faqs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `page` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'faq',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faqs_page_is_active_sort_order_index` (`page`,`is_active`,`sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `featured_placements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `city_id` bigint unsigned NOT NULL,
  `category_id` bigint unsigned NOT NULL,
  `slot` tinyint unsigned NOT NULL COMMENT '1..3',
  `starts_at` timestamp NOT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active' COMMENT 'App\\Constants\\FeaturedPlacementStatus',
  `subscription_ref` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Subscription-ID in der Central-DB',
  `active_slot` tinyint unsigned GENERATED ALWAYS AS ((case when (`status` = _utf8mb4'active') then `slot` end)) STORED COMMENT 'Hilfsspalte fuer den Unique-Index aktiver Slots',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fp_city_category_active_slot_unique` (`city_id`,`category_id`,`active_slot`),
  KEY `fp_city_category_status_index` (`city_id`,`category_id`,`status`),
  KEY `fp_company_status_index` (`company_id`,`status`),
  KEY `fp_subscription_ref_index` (`subscription_ref`),
  CONSTRAINT `featured_placements_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_article_details` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `article_id` bigint unsigned NOT NULL,
  `published_version_id` bigint unsigned DEFAULT NULL,
  `short_answer` text COLLATE utf8mb4_unicode_ci,
  `faq_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `key_facts_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `changelog_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `section_fact_map_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `content_changed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `hero_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hero_image_alt` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hero_image_width` smallint unsigned DEFAULT NULL,
  `hero_image_height` smallint unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_article_details_article_id_unique` (`article_id`),
  KEY `guide_article_details_published_version_id_foreign` (`published_version_id`),
  CONSTRAINT `guide_article_details_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guide_article_details_published_version_id_foreign` FOREIGN KEY (`published_version_id`) REFERENCES `guide_article_versions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_article_details_chk_1` CHECK (json_valid(`faq_json`)),
  CONSTRAINT `guide_article_details_chk_2` CHECK (json_valid(`key_facts_json`)),
  CONSTRAINT `guide_article_details_chk_3` CHECK (json_valid(`changelog_json`)),
  CONSTRAINT `guide_article_details_chk_4` CHECK (json_valid(`section_fact_map_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_article_versions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `article_id` bigint unsigned DEFAULT NULL,
  `guide_topic_id` bigint unsigned DEFAULT NULL,
  `guide_topic_run_id` bigint unsigned DEFAULT NULL,
  `version` int unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body_html` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `short_answer` text COLLATE utf8mb4_unicode_ci,
  `faq_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `key_facts_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `changelog_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `section_fact_map_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `change_summary` text COLLATE utf8mb4_unicode_ci,
  `published_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_article_versions_article_id_version_unique` (`article_id`,`version`),
  KEY `guide_article_versions_guide_topic_run_id_foreign` (`guide_topic_run_id`),
  KEY `guide_article_versions_guide_topic_id_version_index` (`guide_topic_id`,`version`),
  CONSTRAINT `guide_article_versions_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `posts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_article_versions_guide_topic_id_foreign` FOREIGN KEY (`guide_topic_id`) REFERENCES `guide_topics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_article_versions_guide_topic_run_id_foreign` FOREIGN KEY (`guide_topic_run_id`) REFERENCES `guide_topic_runs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_article_versions_chk_1` CHECK (json_valid(`faq_json`)),
  CONSTRAINT `guide_article_versions_chk_2` CHECK (json_valid(`key_facts_json`)),
  CONSTRAINT `guide_article_versions_chk_3` CHECK (json_valid(`changelog_json`)),
  CONSTRAINT `guide_article_versions_chk_4` CHECK (json_valid(`section_fact_map_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `intro_html` longtext COLLATE utf8mb4_unicode_ci,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `refresh_interval_days` smallint unsigned DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_categories_slug_unique` (`slug`),
  KEY `guide_categories_is_visible_position_index` (`is_visible`,`position`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_facts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `guide_topic_id` bigint unsigned NOT NULL,
  `key` varchar(128) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` varchar(1000) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `stale_source` tinyint(1) NOT NULL DEFAULT '0',
  `first_seen_at` timestamp NULL DEFAULT NULL,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `guide_facts_source_id_foreign` (`source_id`),
  KEY `guide_facts_guide_topic_id_is_current_index` (`guide_topic_id`,`is_current`),
  KEY `guide_facts_guide_topic_id_key_index` (`guide_topic_id`,`key`),
  CONSTRAINT `guide_facts_guide_topic_id_foreign` FOREIGN KEY (`guide_topic_id`) REFERENCES `guide_topics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guide_facts_source_id_foreign` FOREIGN KEY (`source_id`) REFERENCES `guide_sources` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_legacy_articles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `article_id` bigint unsigned NOT NULL,
  `origin_draft_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `short_answer` text COLLATE utf8mb4_unicode_ci,
  `body_html` longtext COLLATE utf8mb4_unicode_ci,
  `key_facts_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `faq_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `sources_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `changelog_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `outline_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `assets_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `backlinks_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `hero_image_alt` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hero_image_credit` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hero_image_source` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `region_scope` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'national',
  `region_code` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `content_updated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_legacy_articles_article_id_unique` (`article_id`),
  CONSTRAINT `guide_legacy_articles_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guide_legacy_articles_chk_1` CHECK (json_valid(`key_facts_json`)),
  CONSTRAINT `guide_legacy_articles_chk_2` CHECK (json_valid(`faq_json`)),
  CONSTRAINT `guide_legacy_articles_chk_3` CHECK (json_valid(`sources_json`)),
  CONSTRAINT `guide_legacy_articles_chk_4` CHECK (json_valid(`changelog_json`)),
  CONSTRAINT `guide_legacy_articles_chk_5` CHECK (json_valid(`outline_json`)),
  CONSTRAINT `guide_legacy_articles_chk_6` CHECK (json_valid(`assets_json`)),
  CONSTRAINT `guide_legacy_articles_chk_7` CHECK (json_valid(`backlinks_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_redirects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `source_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `guide_category_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_redirects_source_path_unique` (`source_path`),
  KEY `guide_redirects_guide_category_id_foreign` (`guide_category_id`),
  CONSTRAINT `guide_redirects_guide_category_id_foreign` FOREIGN KEY (`guide_category_id`) REFERENCES `guide_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_sources` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `guide_topic_id` bigint unsigned NOT NULL,
  `url` varchar(2048) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publisher` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_at` timestamp NULL DEFAULT NULL,
  `retrieved_at` timestamp NULL DEFAULT NULL,
  `link_checked_at` timestamp NULL DEFAULT NULL,
  `link_status_code` smallint unsigned DEFAULT NULL,
  `broken_at` timestamp NULL DEFAULT NULL,
  `trust_level` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `guide_sources_guide_topic_id_trust_level_index` (`guide_topic_id`,`trust_level`),
  CONSTRAINT `guide_sources_guide_topic_id_foreign` FOREIGN KEY (`guide_topic_id`) REFERENCES `guide_topics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_topic_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `guide_topic_id` bigint unsigned NOT NULL,
  `run_date` date NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `mode` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `probe_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `research_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `changed_section_ids_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `change_summary` text COLLATE utf8mb4_unicode_ci,
  `quality_score` tinyint unsigned DEFAULT NULL,
  `quality_report_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `publish_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `cost_usd` decimal(10,6) NOT NULL DEFAULT '0.000000',
  `error` text COLLATE utf8mb4_unicode_ci,
  `started_at` timestamp NULL DEFAULT NULL,
  `finished_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_topic_runs_guide_topic_id_run_date_unique` (`guide_topic_id`,`run_date`),
  KEY `guide_topic_runs_run_date_status_index` (`run_date`,`status`),
  CONSTRAINT `guide_topic_runs_guide_topic_id_foreign` FOREIGN KEY (`guide_topic_id`) REFERENCES `guide_topics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `guide_topic_runs_chk_1` CHECK (json_valid(`probe_json`)),
  CONSTRAINT `guide_topic_runs_chk_2` CHECK (json_valid(`research_json`)),
  CONSTRAINT `guide_topic_runs_chk_3` CHECK (json_valid(`changed_section_ids_json`)),
  CONSTRAINT `guide_topic_runs_chk_4` CHECK (json_valid(`quality_report_json`)),
  CONSTRAINT `guide_topic_runs_chk_5` CHECK (json_valid(`publish_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `guide_topics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `list_item_id` bigint unsigned DEFAULT NULL,
  `guide_category_id` bigint unsigned DEFAULT NULL,
  `question` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `outline_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `outline_locked_at` timestamp NULL DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `priority` smallint unsigned NOT NULL DEFAULT '0',
  `refresh_interval_days` smallint unsigned DEFAULT NULL,
  `article_id` bigint unsigned DEFAULT NULL,
  `last_checked_at` timestamp NULL DEFAULT NULL,
  `last_changed_at` timestamp NULL DEFAULT NULL,
  `next_due_at` timestamp NULL DEFAULT NULL,
  `facts_hash` char(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `consecutive_failures` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `guide_topics_slug_unique` (`slug`),
  UNIQUE KEY `guide_topics_article_id_unique` (`article_id`),
  KEY `guide_topics_guide_category_id_foreign` (`guide_category_id`),
  KEY `guide_topics_list_item_id_index` (`list_item_id`),
  KEY `guide_topics_status_next_due_at_index` (`status`,`next_due_at`),
  CONSTRAINT `guide_topics_article_id_foreign` FOREIGN KEY (`article_id`) REFERENCES `posts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_topics_guide_category_id_foreign` FOREIGN KEY (`guide_category_id`) REFERENCES `guide_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `guide_topics_chk_1` CHECK (json_valid(`outline_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `job_id` bigint unsigned NOT NULL,
  `applicant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applicant_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applicant_phone` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending, reviewed, contacted, rejected',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_applications_job_date` (`job_id`,`created_at`),
  KEY `idx_applications_job_status` (`job_id`,`status`),
  CONSTRAINT `job_applications_job_id_foreign` FOREIGN KEY (`job_id`) REFERENCES `jobs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_tracking_daily_stats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `job_id` bigint unsigned NOT NULL,
  `company_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `page_views` int unsigned NOT NULL DEFAULT '0',
  `search_impressions` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_job_tracking_daily_job_date` (`job_id`,`date`),
  KEY `idx_job_tracking_daily_company_date` (`company_id`,`date`),
  KEY `idx_job_tracking_daily_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `requirements` text COLLATE utf8mb4_unicode_ci,
  `benefits` text COLLATE utf8mb4_unicode_ci,
  `employment_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'vollzeit, teilzeit, minijob, ausbildung, praktikum',
  `location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Standort — falls abweichend von Firmenadresse',
  `city_id` bigint unsigned DEFAULT NULL,
  `salary_min` int unsigned DEFAULT NULL COMMENT 'Brutto in EUR',
  `salary_max` int unsigned DEFAULT NULL COMMENT 'Brutto in EUR',
  `salary_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'monthly, hourly, yearly',
  `application_deadline` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL COMMENT 'Auto-set: published_at + 30 Tage',
  `views_count` int unsigned NOT NULL DEFAULT '0',
  `applications_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jobs_slug_unique` (`slug`),
  KEY `idx_jobs_company_active_expires` (`company_id`,`is_active`,`expires_at`),
  KEY `idx_jobs_active_expires_published` (`is_active`,`expires_at`,`published_at`),
  KEY `idx_jobs_type_active` (`employment_type`,`is_active`),
  KEY `idx_jobs_city_active` (`city_id`,`is_active`),
  FULLTEXT KEY `ft_jobs_title_description` (`title`,`description`),
  CONSTRAINT `jobs_city_id_foreign` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `lead_quota_usages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `period` char(7) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'YYYY-MM',
  `used_count` int unsigned NOT NULL DEFAULT '0',
  `quota_at_period_start` int unsigned DEFAULT NULL COMMENT 'null = unbegrenzt',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lqu_company_period_unique` (`company_id`,`period`),
  CONSTRAINT `lead_quota_usages_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collection_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `disk` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `conversions_disk` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `size` bigint unsigned NOT NULL,
  `manipulations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `custom_properties` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `generated_conversions` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `responsive_images` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
  `order_column` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `media_uuid_unique` (`uuid`),
  KEY `media_model_type_model_id_index` (`model_type`,`model_id`),
  KEY `media_order_column_index` (`order_column`),
  CONSTRAINT `media_chk_1` CHECK (json_valid(`manipulations`)),
  CONSTRAINT `media_chk_2` CHECK (json_valid(`custom_properties`)),
  CONSTRAINT `media_chk_3` CHECK (json_valid(`generated_conversions`)),
  CONSTRAINT `media_chk_4` CHECK (json_valid(`responsive_images`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `newsletter_subscribers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subscribed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `unsubscribed_at` timestamp NULL DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `newsletter_subscribers_email_unique` (`email`),
  KEY `newsletter_subscribers_email_index` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `parent_id` bigint unsigned DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `post_categories_slug_unique` (`slug`),
  KEY `post_categories_parent_id_foreign` (`parent_id`),
  KEY `post_categories_sort_order_index` (`sort_order`),
  CONSTRAINT `post_categories_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `post_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_tag` (
  `post_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`post_id`,`tag_id`),
  KEY `post_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `post_tag_post_id_foreign` FOREIGN KEY (`post_id`) REFERENCES `posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `post_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `post_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `post_tags_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `featured_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `guide_topic_id` bigint unsigned DEFAULT NULL,
  `guide_category_id` bigint unsigned DEFAULT NULL,
  `author_id` bigint unsigned NOT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reading_time_minutes` smallint unsigned NOT NULL DEFAULT '0',
  `view_count` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug_unique` (`slug`),
  KEY `posts_category_id_foreign` (`category_id`),
  KEY `posts_status_index` (`status`),
  KEY `posts_published_at_index` (`published_at`),
  KEY `posts_author_id_index` (`author_id`),
  KEY `posts_guide_topic_id_foreign` (`guide_topic_id`),
  KEY `posts_guide_category_id_foreign` (`guide_category_id`),
  FULLTEXT KEY `posts_title_body_fulltext` (`title`,`body`),
  CONSTRAINT `posts_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `post_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `posts_guide_category_id_foreign` FOREIGN KEY (`guide_category_id`) REFERENCES `guide_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `posts_guide_topic_id_foreign` FOREIGN KEY (`guide_topic_id`) REFERENCES `guide_topics` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `profile_description_rewrites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `status` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending' COMMENT 'pending, processing, done, failed, skipped',
  `original_description` mediumtext COLLATE utf8mb4_unicode_ci,
  `original_source` varchar(32) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'companies.description_source vor der Uebernahme',
  `generated_description` mediumtext COLLATE utf8mb4_unicode_ci,
  `model` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prompt_version` smallint unsigned DEFAULT NULL,
  `attempts` tinyint unsigned NOT NULL DEFAULT '0',
  `last_error` text COLLATE utf8mb4_unicode_ci,
  `generated_at` timestamp NULL DEFAULT NULL,
  `applied_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `profile_description_rewrites_company_id_unique` (`company_id`),
  KEY `pdr_status_company_index` (`status`,`company_id`),
  KEY `pdr_applied_status_index` (`applied_at`,`status`),
  CONSTRAINT `profile_description_rewrites_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reviews` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `author_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rating` decimal(2,1) NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `body` text COLLATE utf8mb4_unicode_ci,
  `owner_response` text COLLATE utf8mb4_unicode_ci,
  `owner_response_at` timestamp NULL DEFAULT NULL,
  `is_approved` tinyint(1) NOT NULL DEFAULT '0',
  `moderation_status` enum('pending','approved','rejected','needs_review') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `moderation_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `moderation_note` text COLLATE utf8mb4_unicode_ci,
  `moderated_at` timestamp NULL DEFAULT NULL,
  `moderated_by` bigint unsigned DEFAULT NULL COMMENT 'users.id in der Central-DB, daher kein Fremdschluessel',
  `moderated_by_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reviews_company_id_is_approved_created_at_index` (`company_id`,`is_approved`,`created_at`),
  KEY `reviews_user_id_index` (`user_id`),
  KEY `reviews_is_approved_index` (`is_approved`),
  KEY `reviews_moderation_status_index` (`moderation_status`),
  KEY `idx_reviews_company_modstatus_created` (`company_id`,`moderation_status`,`created_at`),
  KEY `reviews_company_id_moderation_status_created_at_index` (`company_id`,`moderation_status`,`created_at`),
  CONSTRAINT `reviews_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_content_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `activated_at` timestamp NULL DEFAULT NULL,
  `auto_publish_threshold` tinyint unsigned NOT NULL DEFAULT '80',
  `is_ymyl` tinyint(1) NOT NULL DEFAULT '0',
  `tone` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sachlich',
  `preferred_states_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `gsc_property` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gsc_check_status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gsc_checked_at` timestamp NULL DEFAULT NULL,
  `gsc_check_detail` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_bio` text COLLATE utf8mb4_unicode_ci,
  `organization_same_as_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `author_same_as_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `brand_colors_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `tenant_content_settings_chk_1` CHECK (json_valid(`preferred_states_json`)),
  CONSTRAINT `tenant_content_settings_chk_2` CHECK (json_valid(`organization_same_as_json`)),
  CONSTRAINT `tenant_content_settings_chk_3` CHECK (json_valid(`author_same_as_json`)),
  CONSTRAINT `tenant_content_settings_chk_4` CHECK (json_valid(`brand_colors_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenant_guide_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `is_active` tinyint(1) NOT NULL DEFAULT '0',
  `is_ymyl` tinyint(1) NOT NULL DEFAULT '0',
  `auto_publish_threshold` tinyint unsigned NOT NULL DEFAULT '80',
  `daily_budget_usd` decimal(8,2) DEFAULT NULL,
  `run_window_start` time DEFAULT NULL,
  `run_window_end` time DEFAULT NULL,
  `author_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_bio` text COLLATE utf8mb4_unicode_ci,
  `branch` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `branch_plural` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `category_cta_mapping_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `source_whitelist_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `source_blacklist_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  CONSTRAINT `tenant_guide_settings_chk_1` CHECK (json_valid(`category_cta_mapping_json`)),
  CONSTRAINT `tenant_guide_settings_chk_2` CHECK (json_valid(`source_whitelist_json`)),
  CONSTRAINT `tenant_guide_settings_chk_3` CHECK (json_valid(`source_blacklist_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tracking_daily_stats` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `date` date NOT NULL,
  `page_views` int unsigned NOT NULL DEFAULT '0',
  `contact_clicks_phone` int unsigned NOT NULL DEFAULT '0',
  `contact_clicks_email` int unsigned NOT NULL DEFAULT '0',
  `contact_clicks_website` int unsigned NOT NULL DEFAULT '0',
  `contact_clicks_map` int unsigned NOT NULL DEFAULT '0',
  `search_impressions` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tracking_daily_company_date` (`company_id`,`date`),
  KEY `idx_tracking_daily_date` (`date`),
  CONSTRAINT `tracking_daily_stats_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tracking_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_id` bigint unsigned NOT NULL,
  `job_id` bigint unsigned DEFAULT NULL,
  `event_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'page_view, contact_click, search_impression',
  `contact_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'phone, email, website, map — nur bei contact_click',
  `search_query` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Suchbegriff — nur bei search_impression',
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'Central DB User, kein FK',
  `referrer` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_tracking_company_type_date` (`company_id`,`event_type`,`created_at`),
  KEY `idx_tracking_type_date` (`event_type`,`created_at`),
  KEY `idx_tracking_date` (`created_at`),
  KEY `idx_tracking_job_type_date` (`job_id`,`event_type`,`created_at`),
  CONSTRAINT `tracking_events_company_id_foreign` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `turnstile_verifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `action` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `outcome` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL,
  `error_codes_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `hostname_reported` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hostname_expected` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_hash` char(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `duration_ms` int unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `turnstile_verif_action_outcome_created_idx` (`action`,`outcome`,`created_at`),
  KEY `turnstile_verif_created_idx` (`created_at`),
  KEY `turnstile_verif_ip_hash_idx` (`ip_hash`),
  CONSTRAINT `turnstile_verifications_chk_1` CHECK (json_valid(`error_codes_json`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


-- ---------------------------------------------------------------------------
-- Unterschiede zwischen den lokalen Tenant-Datenbanken (Stand der lokalen DB)
-- ---------------------------------------------------------------------------
-- Verglichen: Tabellen und Spalten (Name, Typ, NULL) aller 23 Tenants aus der
-- Tabelle `tenants` der Central-DB.
--
-- Gleiche Struktur wie dieser Dump (Tenant 30):
--   24, 27, 29, 33, 37, 38, 43, 44, 45, 46, 49, 50, 51, 52, 53, 54, 55, 56, 57
--
-- Tenant 47 (lokal sun.test) — als einziger fast vollstaendig migriert:
--   + Tabellen deletion_log, gone_urls
--   + companies.deleted_reason, companies.hard_delete_after, companies.pre_deletion_json
--   ~ company_leads.company_id und company_inquiries.company_id NULL-faehig,
--     Fremdschluessel company_leads.company_id ON DELETE SET NULL (hier: CASCADE)
--   Ursache: die Tenant-Migrationen 2026_10_22_000005 bis _000007 sind lokal nur
--   in Tenant 47 gelaufen. In ALLEN 23 lokalen Tenant-DBs fehlt
--   2026_10_22_000002_add_notification_status_to_claim_requests_table.
--   Welche Migrationen auf der Produktion gelaufen sind: unklar (nicht geprueft).
--
-- Tenant 28 (sanitaerfinden.com, zugleich zentrale Domain):
--   + 29 zusaetzliche Tabellen, die sonst nur in der Central-DB liegen:
--     configs, currencies, discount_codes, discount_payment_provider_data,
--     discount_plan, discounts, failed_jobs, intervals, model_has_permissions,
--     model_has_roles, oauth_login_providers, password_reset_tokens,
--     password_resets, payment_providers, permissions, personal_access_tokens,
--     plan_payment_provider_data, plan_price_payment_provider_data, plan_prices,
--     plans, products, role_has_permissions, roles, subscription_discounts,
--     subscription_versions, subscriptions, user_parameters, user_stripe_data, users
--   Ob diese Tabellen vom Code in der Tenant-DB benutzt werden: unklar.
--
-- Tenant 58 (schluesseldienstportal.com):
--   - Tabelle ch_cities fehlt
--
-- Lokal gibt es ausserdem 890 Datenbanken mit dem Praefix tenant_, davon gehoeren
-- 23 zu Eintraegen der Tabelle `tenants`; die uebrigen 867 sind keinem Tenant
-- zugeordnet (Herkunft unklar).
