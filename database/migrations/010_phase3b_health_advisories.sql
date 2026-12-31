-- Description: Additive Phase 3B health advisories, destination links and sync state.
-- Existing records and migrations 001-009 are not modified.
CREATE TABLE IF NOT EXISTS health_advisories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 external_key VARCHAR(190) NULL,
 destination_area VARCHAR(255) NOT NULL,
 disease_name VARCHAR(180) NOT NULL,
 severity ENUM('unknown','low','moderate','high','critical') NOT NULL DEFAULT 'unknown',
 advisory_level TINYINT UNSIGNED NULL,
 description TEXT NOT NULL,
 source_organization VARCHAR(180) NOT NULL,
 source_url VARCHAR(1000) NOT NULL,
 publication_date DATETIME NULL,
 retrieved_at DATETIME NOT NULL,
 valid_until DATETIME NULL,
 review_date DATE NULL,
 confirmation_status ENUM('confirmed','potential','unconfirmed') NOT NULL DEFAULT 'unconfirmed',
 status ENUM('active','expired','unavailable','draft') NOT NULL DEFAULT 'draft',
 health_score DECIMAL(5,2) NULL,
 score_explanation TEXT NULL,
 raw_metadata_json LONGTEXT NULL,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 UNIQUE KEY uq_health_external_source(external_key,source_organization),
 KEY idx_health_status_validity(status,valid_until),
 KEY idx_health_area(destination_area),
 KEY idx_health_retrieved(retrieved_at),
 CONSTRAINT fk_health_created_by FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_health_updated_by FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_advisory_destinations (
 advisory_id BIGINT UNSIGNED NOT NULL,
 destination_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(advisory_id,destination_id),
 KEY idx_health_destinations_destination(destination_id),
 CONSTRAINT fk_health_map_advisory FOREIGN KEY(advisory_id) REFERENCES health_advisories(id) ON DELETE CASCADE,
 CONSTRAINT fk_health_map_destination FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS health_sync_state (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 provider_code VARCHAR(100) NOT NULL,
 last_attempt_at DATETIME NULL,
 last_success_at DATETIME NULL,
 last_error_code VARCHAR(80) NULL,
 last_error_summary VARCHAR(500) NULL,
 last_records_seen INT UNSIGNED NOT NULL DEFAULT 0,
 last_records_imported INT UNSIGNED NOT NULL DEFAULT 0,
 consecutive_failures INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id),
 UNIQUE KEY uq_health_sync_provider(provider_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
