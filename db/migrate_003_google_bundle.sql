-- Google login + 10x pull bookkeeping. Run ONCE on your current database.
USE packonline;
ALTER TABLE users ADD COLUMN google_sub VARCHAR(255) NULL UNIQUE AFTER password_hash;
ALTER TABLE gacha_log
  ADD COLUMN guaranteed TINYINT(1) NOT NULL DEFAULT 0 AFTER balance_after,
  ADD COLUMN bundle_id VARCHAR(16) NULL AFTER guaranteed;
