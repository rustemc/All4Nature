-- ============================================================
-- All4Nature başlangıç verisi
-- schema.sql'den SONRA bir kez çalıştırılır.
-- Kaynak: docs/kurslar.md (merkezler ve etkinlik türleri)
-- Merkez açıklamaları boş; yönetim panelinden girilecek.
-- ============================================================

SET NAMES utf8mb4;

INSERT INTO centers (id, slug, country, partner_name, maps_query, accommodation_capacity, sort_order) VALUES
 (1, 'yildiz-mountain', 'TR', '1st DKMP (LP)','Yildiz Mountain Nature Education Center, Derekoy, Kirklareli, Türkiye', 26, 1),
 (2, 'malko-tarnovo',   'BG', 'Malko Tarnovo','Malko Tarnovo, Bulgaria',                                              12, 2),
 (3, 'mtirala',         'GE', 'APA', 'Mtirala National Park Visitor Center, Georgia',                       NULL, 3),
 (4, 'lower-prut',      'MD', 'VeM + PRUTUL DE JOS', 'Lower Prut Biosphere Reserve, Slobozia Mare, Moldova', NULL, 4),
 (5, 'sulina',          'RO', 'DDBRA', 'Sulina Visitor Center, Danube Delta, Romania',       NULL, 5);

-- Haritadaki yaklaşık konumlar (enlem, boylam)
UPDATE centers SET latitude = 41.93, longitude = 27.36 WHERE id = 1;
UPDATE centers SET latitude = 42.00, longitude = 27.53 WHERE id = 2;
UPDATE centers SET latitude = 41.68, longitude = 41.85 WHERE id = 3;
UPDATE centers SET latitude = 45.57, longitude = 28.17 WHERE id = 4;
UPDATE centers SET latitude = 45.16, longitude = 29.65 WHERE id = 5;

INSERT INTO center_translations (center_id, lang, name) VALUES
 (1, 'en', 'Yildiz Mountain Nature Education Center, Derekoy, Kirklareli'),
 (2, 'en', 'Malko Tarnovo Nature Education Center'),
 (3, 'en', 'Mtirala National Park Visitor Center'),
 (4, 'en', 'Visitor Center of the Lower Prut Biosphere Reserve'),
 (5, 'en', 'Sulina Visitor Center, Danube Delta Biosphere Reserve');

-- Etkinlik türleri. Joint International Nature Camp bilerek yok (Rüstem, 2026-11-28);
-- gerekirse panelden eklenecek.
INSERT INTO event_types (id, sort_order) VALUES (1, 1), (2, 2), (3, 3);
INSERT INTO event_type_translations (event_type_id, lang, name) VALUES
 (1, 'en', 'All4Nature Camp'),
 (2, 'en', 'All4Nature Day'),
 (3, 'en', 'Info Day');
