CREATE TABLE IF NOT EXISTS provider_cache (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
 data_source_id BIGINT UNSIGNED NOT NULL,
 cache_key CHAR(64) NOT NULL,
 payload_json LONGTEXT NOT NULL,
 payload_sha256 CHAR(64) NOT NULL,
 retrieved_at DATETIME NOT NULL,
 expires_at DATETIME NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(id), UNIQUE KEY uq_provider_cache_key(cache_key),
 KEY idx_provider_cache_expiry(expires_at),
 CONSTRAINT fk_provider_cache_source FOREIGN KEY(data_source_id) REFERENCES data_sources(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
