-- Adds the inventory (cards each user owns) and the sell_back ledger type. Safe to run more than once.
USE packonline;

CREATE TABLE IF NOT EXISTS inventory (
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

ALTER TABLE wallet_ledger MODIFY type ENUM('topup','open_pack','sell_back') NOT NULL;

-- past openings become owned cards (skipped if already there)
INSERT IGNORE INTO inventory (user_id, pack_id, card_id, gacha_log_id, tier_name, name, image_url, value, created_at)
SELECT g.user_id, g.pack_id, g.card_id, g.id, g.tier_name, COALESCE(c.name, 'Placeholder card'), c.image_url, g.value, g.created_at
FROM gacha_log g LEFT JOIN cards c ON c.id = g.card_id;
