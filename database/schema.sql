-- ============================================================
-- TRAVELGUARD - Database bootstrap (Phase 1 + Phase 3A migrations)
-- First create/import this database bootstrap, then run:
--     php database/migrate.php
-- or run the SQL files in database/migrations/ in filename order.
-- On shared hosting, create the database in the hosting control panel
-- and remove the CREATE DATABASE / USE statements below before import.
-- ============================================================

CREATE DATABASE IF NOT EXISTS `travelguard`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `travelguard`;

-- Migration tracking is created first. Application tables are managed by
-- the versioned additive files under database/migrations/.
CREATE TABLE IF NOT EXISTS `schema_migrations` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `migration`   VARCHAR(190) NOT NULL,
    `description` VARCHAR(255) NOT NULL DEFAULT '',
    `applied_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_schema_migrations_migration` (`migration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `schema_migrations` (`migration`, `description`)
VALUES ('001_phase1_init', 'Phase 1: database bootstrap and migration tracking')
ON DUPLICATE KEY UPDATE `migration` = `migration`;
