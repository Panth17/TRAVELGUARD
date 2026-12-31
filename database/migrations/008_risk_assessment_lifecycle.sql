-- Description: Additive lifecycle and evidence metadata for explainable manual risk assessments.
-- Existing migrations and assessment records are preserved. New tables are idempotent.
CREATE TABLE IF NOT EXISTS `risk_assessment_lifecycle` (
    `risk_assessment_id` BIGINT UNSIGNED NOT NULL,
    `publication_status` ENUM('draft','published','expired','superseded') NOT NULL DEFAULT 'draft',
    `valid_until` DATETIME NULL,
    `created_by` BIGINT UNSIGNED NULL,
    `updated_by` BIGINT UNSIGNED NULL,
    `published_at` DATETIME NULL,
    `superseded_at` DATETIME NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`risk_assessment_id`),
    KEY `idx_risk_lifecycle_status_validity` (`publication_status`,`valid_until`),
    KEY `idx_risk_lifecycle_updated` (`updated_at`),
    CONSTRAINT `fk_risk_lifecycle_assessment` FOREIGN KEY (`risk_assessment_id`) REFERENCES `risk_assessments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_risk_lifecycle_created_by` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_risk_lifecycle_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `risk_assessment_category_evidence` (
    `risk_assessment_detail_id` BIGINT UNSIGNED NOT NULL,
    `observation` TEXT NULL,
    `source_name` VARCHAR(180) NULL,
    `source_url` VARCHAR(1000) NULL,
    `source_note` VARCHAR(500) NULL,
    `unavailable_reason` VARCHAR(500) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`risk_assessment_detail_id`),
    CONSTRAINT `fk_risk_category_evidence_detail` FOREIGN KEY (`risk_assessment_detail_id`) REFERENCES `risk_assessment_details` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
