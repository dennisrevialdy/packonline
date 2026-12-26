-- Demo: value bands of the two Common packs follow the price list (Standard 1k-6k ... Mythic 50k-200k).
-- Safe to run more than once.
USE packonline;
UPDATE pack_tiers t JOIN packs p ON p.id = t.pack_id
SET t.value_min = CASE t.tier_name WHEN 'Standard' THEN 1000 WHEN 'Uncommon' THEN 6000 WHEN 'Rare' THEN 10000 WHEN 'Legendary' THEN 20000 WHEN 'Mythic' THEN 50000 END,
    t.value_max = CASE t.tier_name WHEN 'Standard' THEN 6000 WHEN 'Uncommon' THEN 10000 WHEN 'Rare' THEN 20000 WHEN 'Legendary' THEN 50000 WHEN 'Mythic' THEN 200000 END
WHERE p.slug IN ('common-low', 'common-high');
