-- Additive Phase 3C: administrator-reviewed political/security advisories.
CREATE TABLE IF NOT EXISTS security_advisories (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 external_key VARCHAR(190) NULL,
 destination_area VARCHAR(255) NOT NULL,
 advisory_title VARCHAR(180) NOT NULL,
 advisory_type ENUM('government_travel_advice','civil_unrest','political_instability','terrorism_security','crime','border_closure','transport_disruption','other') NOT NULL DEFAULT 'other',
 severity ENUM('unknown','low','moderate','high','critical') NOT NULL DEFAULT 'unknown',
 advisory_level TINYINT UNSIGNED NULL,
 description TEXT NOT NULL,
 source_organization VARCHAR(180) NOT NULL,
 source_url VARCHAR(1000) NOT NULL,
 publication_date DATETIME NULL,
 retrieved_at DATETIME NOT NULL,
 valid_until DATETIME NULL,
 review_date DATE NULL,
 verification_status ENUM('verified','corroborated','unverified') NOT NULL DEFAULT 'unverified',
 status ENUM('active','expired','unavailable','draft') NOT NULL DEFAULT 'draft',
 security_score DECIMAL(5,2) NULL,
 score_explanation TEXT NULL,
 raw_metadata_json LONGTEXT NULL,
 created_by BIGINT UNSIGNED NULL,
 updated_by BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_security_external_source(external_key,source_organization),
 KEY idx_security_status_validity(status,valid_until), KEY idx_security_area(destination_area), KEY idx_security_retrieved(retrieved_at),
 CONSTRAINT fk_security_created_by FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT fk_security_updated_by FOREIGN KEY(updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS security_advisory_destinations (
 advisory_id BIGINT UNSIGNED NOT NULL, destination_id BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(advisory_id,destination_id), KEY idx_security_destinations_destination(destination_id),
 CONSTRAINT fk_security_map_advisory FOREIGN KEY(advisory_id) REFERENCES security_advisories(id) ON DELETE CASCADE,
 CONSTRAINT fk_security_map_destination FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
