-- Description: Add session version for authentication session invalidation.

ALTER TABLE users
ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1;