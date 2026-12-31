-- Description: Phase 3D additive natural-event ingestion; imported events remain drafts.
CREATE TABLE IF NOT EXISTS disaster_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 provider_code VARCHAR(40) NOT NULL,
 external_id VARCHAR(190) NOT NULL,
 event_type ENUM('earthquake','wildfire','storm','flood','volcano','drought','other') NOT NULL DEFAULT 'other',
 event_title VARCHAR(255) NOT NULL,
 description TEXT NULL,
 magnitude DECIMAL(5,2) NULL,
 depth_km DECIMAL(8,2) NULL,
 latitude DECIMAL(10,7) NULL,
 longitude DECIMAL(10,7) NULL,
 event_at DATETIME NULL,
 source_updated_at DATETIME NULL,
 retrieved_at DATETIME NOT NULL,
 source_url VARCHAR(1000) NOT NULL,
 event_status ENUM('open','closed','unknown') NOT NULL DEFAULT 'unknown',
 verification_status ENUM('unverified','verified','corroborated') NOT NULL DEFAULT 'unverified',
 publication_status ENUM('draft','published','archived','expired') NOT NULL DEFAULT 'draft',
 raw_metadata_json LONGTEXT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_disaster_provider_event(provider_code,external_id),
 KEY idx_disaster_type_time(event_type,event_at), KEY idx_disaster_geo(latitude,longitude),
 KEY idx_disaster_publication(publication_status,verification_status), KEY idx_disaster_retrieved(retrieved_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS disaster_event_destinations (
 event_id BIGINT UNSIGNED NOT NULL, destination_id BIGINT UNSIGNED NOT NULL,
 distance_km DECIMAL(9,2) NOT NULL, relevance_status ENUM('candidate','verified','rejected') NOT NULL DEFAULT 'candidate',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(event_id,destination_id), KEY idx_disaster_destination(destination_id,relevance_status),
 CONSTRAINT fk_disaster_map_event FOREIGN KEY(event_id) REFERENCES disaster_events(id) ON DELETE CASCADE,
 CONSTRAINT fk_disaster_map_destination FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS disaster_sync_state (
 provider_code VARCHAR(40) NOT NULL PRIMARY KEY, last_attempt_at DATETIME NULL, last_success_at DATETIME NULL,
 last_error_code VARCHAR(80) NULL, last_error_summary VARCHAR(500) NULL,
 records_seen INT UNSIGNED NOT NULL DEFAULT 0, records_imported INT UNSIGNED NOT NULL DEFAULT 0,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO data_sources(code,name,provider_name,risk_category_id,provider_url,documentation_url,attribution_text,is_active)
SELECT 'nasa_eonet_events','NASA EONET Natural Events','NASA Earth Observatory Natural Event Tracker',id,'https://eonet.gsfc.nasa.gov/api/v3/events','https://eonet.gsfc.nasa.gov/docs/v3','NASA EONET event metadata; geographic relevance requires administrator review.',1 FROM risk_categories WHERE code='disaster'
ON DUPLICATE KEY UPDATE name=VALUES(name),provider_name=VALUES(provider_name),provider_url=VALUES(provider_url),is_active=1;
