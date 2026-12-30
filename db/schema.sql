CREATE DATABASE IF NOT EXISTS packonline CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE packonline;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(190) NULL UNIQUE,
  password_hash VARCHAR(255) NULL,
  google_sub VARCHAR(255) NULL UNIQUE,
  balance BIGINT NOT NULL DEFAULT 0 CHECK (balance >= 0),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE packs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(40) NOT NULL UNIQUE,
  name VARCHAR(80) NOT NULL,
  price BIGINT NOT NULL,
  variant ENUM('low','high') NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- prob_ppm = chance in parts per million (10000 = 1%). Each pack must add up to 1000000.
CREATE TABLE pack_tiers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pack_id INT UNSIGNED NOT NULL,
  tier_name VARCHAR(20) NOT NULL,
  sort_order TINYINT NOT NULL,
  prob_ppm INT UNSIGNED NOT NULL,
  value_min BIGINT NOT NULL,
  value_max BIGINT NOT NULL,
  UNIQUE (pack_id, tier_name),
  FOREIGN KEY (pack_id) REFERENCES packs(id)
) ENGINE=InnoDB;

-- prize pool: real cards per pack and tier (value in IDR)
CREATE TABLE cards (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pack_id INT UNSIGNED NOT NULL,
  tier_name VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  value BIGINT NOT NULL,
  image_url VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  KEY (pack_id, tier_name, active),
  FOREIGN KEY (pack_id) REFERENCES packs(id)
) ENGINE=InnoDB;

CREATE TABLE gacha_log (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  pack_id INT UNSIGNED NOT NULL,
  tier_name VARCHAR(20) NOT NULL,
  card_id INT UNSIGNED NULL,
  value BIGINT NOT NULL,
  price BIGINT NOT NULL,
  roll_ppm INT UNSIGNED NOT NULL,
  balance_after BIGINT NOT NULL,
  guaranteed TINYINT(1) NOT NULL DEFAULT 0,
  bundle_id VARCHAR(16) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (pack_id) REFERENCES packs(id)
) ENGINE=InnoDB;

CREATE TABLE wallet_ledger (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  amount BIGINT NOT NULL,
  type ENUM('topup','open_pack','sell_back') NOT NULL,
  ref_id BIGINT NULL,
  balance_after BIGINT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY (user_id),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;


CREATE TABLE inventory (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  pack_id INT UNSIGNED NOT NULL,
  card_id INT UNSIGNED NULL,
  gacha_log_id BIGINT UNSIGNED NOT NULL UNIQUE,
  tier_name VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  image_url VARCHAR(255) NULL,
  value BIGINT NOT NULL,
  status ENUM('owned','sold_back','shipping_requested','shipped') NOT NULL DEFAULT 'owned',
  sell_price BIGINT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  sold_at TIMESTAMP NULL,
  KEY (user_id, status),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (pack_id) REFERENCES packs(id),
  FOREIGN KEY (gacha_log_id) REFERENCES gacha_log(id)
) ENGINE=InnoDB;

INSERT INTO packs (id, slug, name, price, variant) VALUES
(1, 'common-low', 'Common (Low Chance)', 10000, 'low'),
(2, 'common-high', 'Common (High Chance)', 10000, 'high'),
(3, 'rare-low', 'Rare (Low Chance)', 100000, 'low'),
(4, 'rare-high', 'Rare (High Chance)', 100000, 'high'),
(5, 'legend-low', 'Legendary PSA 10 (Low Chance)', 250000, 'low'),
(6, 'legend-high', 'Legendary PSA 10 (High Chance)', 250000, 'high');

INSERT INTO pack_tiers (pack_id, tier_name, sort_order, prob_ppm, value_min, value_max) VALUES
(1, 'Mythic', 1, 4000, 150000, 200000),
(1, 'Legendary', 2, 10000, 50000, 50000),
(1, 'Rare', 3, 35000, 20000, 20000),
(1, 'Uncommon', 4, 100000, 10000, 10000),
(1, 'Standard', 5, 851000, 1000, 6000),
(2, 'Mythic', 1, 5000, 60000, 80000),
(2, 'Legendary', 2, 20000, 25000, 25000),
(2, 'Rare', 3, 80000, 12000, 12000),
(2, 'Uncommon', 4, 150000, 10000, 10000),
(2, 'Standard', 5, 745000, 1000, 6000),
(3, 'Mythic', 1, 4000, 1500000, 2000000),
(3, 'Legendary', 2, 10000, 500000, 500000),
(3, 'Rare', 3, 35000, 200000, 200000),
(3, 'Uncommon', 4, 100000, 100000, 100000),
(3, 'Standard', 5, 851000, 20000, 50000),
(4, 'Mythic', 1, 5000, 600000, 800000),
(4, 'Legendary', 2, 20000, 250000, 250000),
(4, 'Rare', 3, 80000, 120000, 120000),
(4, 'Uncommon', 4, 150000, 100000, 100000),
(4, 'Standard', 5, 745000, 20000, 50000),
(5, 'Mythic', 1, 4000, 3750000, 5000000),
(5, 'Legendary', 2, 10000, 1250000, 1250000),
(5, 'Rare', 3, 35000, 500000, 500000),
(5, 'Uncommon', 4, 100000, 250000, 250000),
(5, 'Standard', 5, 851000, 65000, 110000),
(6, 'Mythic', 1, 5000, 1500000, 2000000),
(6, 'Legendary', 2, 20000, 625000, 625000),
(6, 'Rare', 3, 80000, 300000, 300000),
(6, 'Uncommon', 4, 150000, 250000, 250000),
(6, 'Standard', 5, 745000, 65000, 110000);
