-- Description: Phase 3A core relational tables and indexes.
-- The migration is intentionally additive and uses IF NOT EXISTS so a partially
-- completed DDL run can be safely retried after an interruption.

CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `email` VARCHAR(254) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
    `account_status` ENUM('pending','active','suspended','deleted') NOT NULL DEFAULT 'pending',
    `email_verified_at` DATETIME NULL,
    `last_login_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_status_role` (`account_status`,`role`),
    KEY `idx_users_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_profiles` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `first_name` VARCHAR(100) NULL,
    `last_name` VARCHAR(100) NULL,
    `display_name` VARCHAR(160) NULL,
    `phone_country_code` VARCHAR(8) NULL,
    `phone_number` VARCHAR(32) NULL,
    `country_code` CHAR(2) NULL,
    `avatar_path` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_user_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_preferences` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `preference_key` VARCHAR(80) NOT NULL,
    `preference_value` TEXT NULL,
    `value_type` ENUM('string','boolean','integer','json') NOT NULL DEFAULT 'string',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_preferences_user_key` (`user_id`,`preference_key`),
    KEY `idx_user_preferences_key` (`preference_key`),
    CONSTRAINT `fk_user_preferences_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `destinations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(180) NOT NULL,
    `city` VARCHAR(160) NOT NULL,
    `country` VARCHAR(160) NOT NULL,
    `country_code` CHAR(2) NULL,
    `region` VARCHAR(120) NULL,
    `short_description` VARCHAR(500) NULL,
    `description` TEXT NULL,
    `latitude` DECIMAL(10,7) NULL,
    `longitude` DECIMAL(10,7) NULL,
    `timezone` VARCHAR(80) NULL,
    `image_path` VARCHAR(500) NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('draft','published','archived') NOT NULL DEFAULT 'draft',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_destinations_slug` (`slug`),
    KEY `idx_destinations_status_featured` (`status`,`is_featured`),
    KEY `idx_destinations_country_code` (`country_code`),
    KEY `idx_destinations_city_country` (`city`,`country`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `destination_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `slug` VARCHAR(100) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(500) NULL,
    `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_destination_categories_slug` (`slug`),
    UNIQUE KEY `uq_destination_categories_name` (`name`),
    KEY `idx_destination_categories_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `destination_category_map` (
    `destination_id` BIGINT UNSIGNED NOT NULL,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`destination_id`,`category_id`),
    KEY `idx_destination_category_map_category` (`category_id`),
    CONSTRAINT `fk_destination_category_map_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_destination_category_map_category` FOREIGN KEY (`category_id`) REFERENCES `destination_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `risk_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(40) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `description` VARCHAR(500) NULL,
    `display_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_risk_categories_code` (`code`),
    UNIQUE KEY `uq_risk_categories_name` (`name`),
    KEY `idx_risk_categories_active_order` (`is_active`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `risk_assessments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `destination_id` BIGINT UNSIGNED NOT NULL,
    `assessment_status` ENUM('complete','incomplete','failed') NOT NULL DEFAULT 'incomplete',
    `overall_score` DECIMAL(5,2) NULL,
    `risk_level` ENUM('low','moderate','high','critical') NULL,
    `coverage_pct` DECIMAL(5,2) NULL,
    `confidence_pct` DECIMAL(5,2) NULL,
    `assessment_version` VARCHAR(40) NULL,
    `summary` TEXT NULL,
    `assessed_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_risk_assessments_destination_time` (`destination_id`,`assessed_at`),
    KEY `idx_risk_assessments_status_time` (`assessment_status`,`assessed_at`),
    KEY `idx_risk_assessments_level_time` (`risk_level`,`assessed_at`),
    CONSTRAINT `fk_risk_assessments_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `risk_assessment_details` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `risk_assessment_id` BIGINT UNSIGNED NOT NULL,
    `risk_category_id` BIGINT UNSIGNED NOT NULL,
    `category_score` DECIMAL(5,2) NULL,
    `weight_snapshot` DECIMAL(5,4) NOT NULL,
    `data_status` ENUM('available','unavailable','stale','invalid') NOT NULL DEFAULT 'unavailable',
    `freshness_status` ENUM('fresh','stale','unknown') NOT NULL DEFAULT 'unknown',
    `coverage_pct` DECIMAL(5,2) NULL,
    `confidence_pct` DECIMAL(5,2) NULL,
    `explanation` TEXT NULL,
    `observed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_risk_assessment_detail_category` (`risk_assessment_id`,`risk_category_id`),
    KEY `idx_risk_assessment_details_category_status` (`risk_category_id`,`data_status`),
    CONSTRAINT `fk_risk_assessment_details_assessment` FOREIGN KEY (`risk_assessment_id`) REFERENCES `risk_assessments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_risk_assessment_details_category` FOREIGN KEY (`risk_category_id`) REFERENCES `risk_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `data_sources` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `code` VARCHAR(100) NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `provider_name` VARCHAR(180) NULL,
    `risk_category_id` BIGINT UNSIGNED NULL,
    `provider_url` VARCHAR(1000) NULL,
    `documentation_url` VARCHAR(1000) NULL,
    `attribution_text` VARCHAR(500) NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_data_sources_code` (`code`),
    KEY `idx_data_sources_category_active` (`risk_category_id`,`is_active`),
    CONSTRAINT `fk_data_sources_category` FOREIGN KEY (`risk_category_id`) REFERENCES `risk_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `data_source_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `data_source_id` BIGINT UNSIGNED NOT NULL,
    `destination_id` BIGINT UNSIGNED NULL,
    `risk_category_id` BIGINT UNSIGNED NULL,
    `request_key` VARCHAR(120) NULL,
    `result_status` ENUM('success','partial','failed','skipped') NOT NULL,
    `http_status` SMALLINT UNSIGNED NULL,
    `published_at` DATETIME NULL,
    `retrieved_at` DATETIME NOT NULL,
    `fresh_until` DATETIME NULL,
    `records_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `response_sha256` CHAR(64) NULL,
    `error_code` VARCHAR(80) NULL,
    `error_summary` VARCHAR(500) NULL,
    PRIMARY KEY (`id`),
    KEY `idx_data_source_logs_source_time` (`data_source_id`,`retrieved_at`),
    KEY `idx_data_source_logs_destination_category_time` (`destination_id`,`risk_category_id`,`retrieved_at`),
    KEY `idx_data_source_logs_status_time` (`result_status`,`retrieved_at`),
    KEY `idx_data_source_logs_category_time` (`risk_category_id`,`retrieved_at`),
    CONSTRAINT `fk_data_source_logs_source` FOREIGN KEY (`data_source_id`) REFERENCES `data_sources` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_data_source_logs_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_data_source_logs_category` FOREIGN KEY (`risk_category_id`) REFERENCES `risk_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `risk_assessment_detail_sources` (
    `risk_assessment_detail_id` BIGINT UNSIGNED NOT NULL,
    `data_source_log_id` BIGINT UNSIGNED NOT NULL,
    `source_role` ENUM('primary','supporting') NOT NULL DEFAULT 'supporting',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`risk_assessment_detail_id`,`data_source_log_id`),
    KEY `idx_risk_assessment_detail_sources_log` (`data_source_log_id`),
    CONSTRAINT `fk_risk_assessment_detail_sources_detail` FOREIGN KEY (`risk_assessment_detail_id`) REFERENCES `risk_assessment_details` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_risk_assessment_detail_sources_log` FOREIGN KEY (`data_source_log_id`) REFERENCES `data_source_logs` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `saved_destinations` (
    `user_id` BIGINT UNSIGNED NOT NULL,
    `destination_id` BIGINT UNSIGNED NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`,`destination_id`),
    KEY `idx_saved_destinations_destination` (`destination_id`),
    CONSTRAINT `fk_saved_destinations_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_saved_destinations_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trips` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `name` VARCHAR(180) NOT NULL,
    `start_date` DATE NULL,
    `end_date` DATE NULL,
    `trip_status` ENUM('draft','planned','completed','cancelled') NOT NULL DEFAULT 'draft',
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_trips_user_status_dates` (`user_id`,`trip_status`,`start_date`,`end_date`),
    KEY `idx_trips_updated_at` (`updated_at`),
    CONSTRAINT `fk_trips_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `trip_destinations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `trip_id` BIGINT UNSIGNED NOT NULL,
    `destination_id` BIGINT UNSIGNED NOT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `planned_arrival_date` DATE NULL,
    `planned_departure_date` DATE NULL,
    `notes` VARCHAR(1000) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_trip_destinations_trip_destination` (`trip_id`,`destination_id`),
    KEY `idx_trip_destinations_destination` (`destination_id`),
    KEY `idx_trip_destinations_trip_order` (`trip_id`,`sort_order`),
    CONSTRAINT `fk_trip_destinations_trip` FOREIGN KEY (`trip_id`) REFERENCES `trips` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_trip_destinations_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `alerts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `destination_id` BIGINT UNSIGNED NOT NULL,
    `risk_assessment_id` BIGINT UNSIGNED NULL,
    `risk_category_id` BIGINT UNSIGNED NULL,
    `alert_code` VARCHAR(100) NOT NULL,
    `title` VARCHAR(200) NOT NULL,
    `message` TEXT NOT NULL,
    `severity` ENUM('low','moderate','high','critical') NOT NULL,
    `alert_status` ENUM('active','resolved','retracted') NOT NULL DEFAULT 'active',
    `valid_from` DATETIME NULL,
    `valid_until` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_alerts_assessment_code` (`risk_assessment_id`,`alert_code`),
    KEY `idx_alerts_destination_status_time` (`destination_id`,`alert_status`,`created_at`),
    KEY `idx_alerts_severity_status` (`severity`,`alert_status`),
    KEY `idx_alerts_category_status` (`risk_category_id`,`alert_status`),
    CONSTRAINT `fk_alerts_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_alerts_assessment` FOREIGN KEY (`risk_assessment_id`) REFERENCES `risk_assessments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_alerts_category` FOREIGN KEY (`risk_category_id`) REFERENCES `risk_categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `alert_id` BIGINT UNSIGNED NOT NULL,
    `channel` ENUM('in_app') NOT NULL DEFAULT 'in_app',
    `delivered_at` DATETIME NULL,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_user_notifications_user_alert` (`user_id`,`alert_id`),
    KEY `idx_user_notifications_user_read_created` (`user_id`,`read_at`,`created_at`),
    KEY `idx_user_notifications_alert` (`alert_id`),
    CONSTRAINT `fk_user_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_user_notifications_alert` FOREIGN KEY (`alert_id`) REFERENCES `alerts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `reports` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `destination_id` BIGINT UNSIGNED NULL,
    `risk_assessment_id` BIGINT UNSIGNED NULL,
    `report_type` VARCHAR(60) NOT NULL,
    `report_status` ENUM('queued','generated','failed','expired') NOT NULL DEFAULT 'queued',
    `title` VARCHAR(200) NOT NULL,
    `storage_path` VARCHAR(1000) NULL,
    `mime_type` VARCHAR(120) NULL,
    `file_size_bytes` BIGINT UNSIGNED NULL,
    `requested_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `generated_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reports_user_status_requested` (`user_id`,`report_status`,`requested_at`),
    KEY `idx_reports_destination` (`destination_id`),
    KEY `idx_reports_assessment` (`risk_assessment_id`),
    CONSTRAINT `fk_reports_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_destination` FOREIGN KEY (`destination_id`) REFERENCES `destinations` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reports_assessment` FOREIGN KEY (`risk_assessment_id`) REFERENCES `risk_assessments` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `actor_user_id` BIGINT UNSIGNED NULL,
    `action_code` VARCHAR(100) NOT NULL,
    `entity_type` VARCHAR(100) NULL,
    `entity_id` BIGINT UNSIGNED NULL,
    `ip_address` VARCHAR(45) NULL,
    `user_agent` VARCHAR(255) NULL,
    `summary` VARCHAR(500) NULL,
    `metadata_json` LONGTEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_admin_logs_actor_created` (`actor_user_id`,`created_at`),
    KEY `idx_admin_logs_entity` (`entity_type`,`entity_id`),
    KEY `idx_admin_logs_action_created` (`action_code`,`created_at`),
    CONSTRAINT `fk_admin_logs_actor` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
