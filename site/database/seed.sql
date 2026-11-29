-- ============================================================
-- All4Nature başlangıç verisi
-- schema.sql'den SONRA bir kez çalıştırılır.
-- Kaynak: docs/kurslar.md (merkezler ve etkinlik türleri)
-- Merkez açıklamaları boş; yönetim panelinden girilecek.
-- ============================================================

SET NAMES utf8mb4;

INSERT INTO centers (id, slug, country, partner_name, address, maps_query, accommodation_capacity, sort_order) VALUES
 (1, 'yildiz-mountain', 'TR', '1st DKMP (LP)', 'Dereköy Village, 39100 Kırklareli, Türkiye',
     'Dereköy, 39100 Kırklareli, Türkiye', 26, 1),
 (2, 'malko-tarnovo',   'BG', 'Malko Tarnovo', '7 Malkotarnovska komuna Str., 8162 Malko Tarnovo, Bulgaria',
     'ул. Малкотърновска комуна 7, 8162 Малко Търново, България', 12, 2),
 (3, 'mtirala',         'GE', 'APA', 'Chakvistavi Village, Kobuleti Municipality, Adjara, Georgia',
     'Mtirala National Park Visitor Center, Chakvistavi, Georgia', NULL, 3),
 (4, 'lower-prut',      'MD', 'VeM + PRUTUL DE JOS', 'Nuferilor Street, MD-5320 Slobozia Mare, Cahul, Moldova',
     'Strada Nuferilor, Slobozia Mare, Cahul, Moldova', NULL, 4),
 (5, 'sulina',          'RO', 'DDBRA', NULL,                       -- sokak adresi kaynaklarda yok
     'Sulina, Tulcea, Romania', NULL, 5);
-- Adres kaynağı: BSB00963_V2.0.pdf "Location of the physical investment" (merkez 1-3) ve ortak adresi (4).

-- Haritadaki yaklaşık konumlar (enlem, boylam)
UPDATE centers SET latitude = 41.93, longitude = 27.36 WHERE id = 1;
UPDATE centers SET latitude = 41.98, longitude = 27.53 WHERE id = 2;
UPDATE centers SET latitude = 41.68, longitude = 41.85 WHERE id = 3;
UPDATE centers SET latitude = 45.57, longitude = 28.17 WHERE id = 4;
UPDATE centers SET latitude = 45.16, longitude = 29.65 WHERE id = 5;

INSERT INTO center_translations (center_id, lang, name) VALUES
 (1, 'en', 'Yildiz Mountain Nature Education Center, Derekoy, Kirklareli'),
 (2, 'en', 'Malko Tarnovo Nature Education Center'),
 (3, 'en', 'Mtirala National Park Visitor Center'),
 (4, 'en', 'Visitor Center of the Lower Prut Biosphere Reserve'),
 (5, 'en', 'Sulina Visitor Center, Danube Delta Biosphere Reserve'),
 (1, 'tr', 'Yıldız Dağı Doğa Eğitim Merkezi, Dereköy, Kırklareli'),
 (1, 'bg', 'Център за природно образование „Йълдъз Даг“, Дереки, Къркларели'),
 (1, 'ro', 'Centrul de educație în natură Muntele Yıldız, Derekoy, Kırklareli'),
 (1, 'ka', 'იილდიზის მთის ბუნების საგანმანათლებლო ცენტრი, დერეკიოი, ქირკლარელი'),
 (2, 'tr', 'Malko Tarnovo Doğa Eğitim Merkezi'),
 (2, 'bg', 'Център за природно образование Малко Търново'),
 (2, 'ro', 'Centrul de educație în natură Malko Târnovo'),
 (2, 'ka', 'მალკო ტარნოვოს ბუნების საგანმანათლებლო ცენტრი'),
 (3, 'tr', 'Mtirala Milli Parkı Ziyaretçi Merkezi'),
 (3, 'bg', 'Посетителски център на национален парк Мтирала'),
 (3, 'ro', 'Centrul de vizitare al Parcului Național Mtirala'),
 (3, 'ka', 'მტირალას ეროვნული პარკის სავიზიტო ცენტრი'),
 (4, 'tr', 'Aşağı Prut Biyosfer Rezervi Ziyaretçi Merkezi'),
 (4, 'bg', 'Посетителски център на биосферен резерват Долен Прут'),
 (4, 'ro', 'Centrul de vizitare al Rezervației Biosferei Prutul de Jos'),
 (4, 'ka', 'ქვემო პრუთის ბიოსფერული ნაკრძალის სავიზიტო ცენტრი'),
 (5, 'tr', 'Sulina Ziyaretçi Merkezi, Tuna Deltası Biyosfer Rezervi'),
 (5, 'bg', 'Посетителски център Сулина, биосферен резерват Дунавска делта'),
 (5, 'ro', 'Centrul de vizitare Sulina, Rezervația Biosferei Delta Dunării'),
 (5, 'ka', 'სულინას სავიზიტო ცენტრი, დუნაის დელტის ბიოსფერული ნაკრძალი');
-- (tr, bg, ro, ka adları Claude çevirisidir; bkz. docs/ceviri-kontrol.md)

-- Etkinlik türleri. Joint International Nature Camp bilerek yok (Rüstem, 2026-11-28);
-- gerekirse panelden eklenecek.
INSERT INTO event_types (id, sort_order) VALUES (1, 1), (2, 2), (3, 3);
INSERT INTO event_type_translations (event_type_id, lang, name) VALUES
 (1, 'en', 'All4Nature Camp'),
 (2, 'en', 'All4Nature Day'),
 (3, 'en', 'Info Day');
