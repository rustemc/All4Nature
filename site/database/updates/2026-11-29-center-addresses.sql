-- Merkez adresleri ve Google Maps arama metinleri düzeltmesi.
-- Kaynak: BSB00963_V2.0.pdf, "Location of the physical investment" bölümleri
-- (Yıldız Dağı, Malko Tarnovo, Mtirala) ve PRUTUL DE JOS ortak adresi.
-- Sulina merkezinin sokak adresi kaynaklarda yok; şimdilik yalnızca kasaba gösterilir.
-- Veritabanını bu tarihten ÖNCE kurduysan BİR KEZ çalıştır. Panelden (Centers)
-- elle değiştirdiğin adres/harita metni varsa bu dosya onların üzerine yazar.
-- İki kez çalıştırmanın zararı yok (aynı değerleri yeniden yazar).

SET NAMES utf8mb4;

UPDATE centers SET address = 'Dereköy Village, 39100 Kırklareli, Türkiye',
                   maps_query = 'Dereköy, 39100 Kırklareli, Türkiye' WHERE id = 1;
UPDATE centers SET address = '7 Malkotarnovska komuna Str., 8162 Malko Tarnovo, Bulgaria',
                   maps_query = 'ул. Малкотърновска комуна 7, 8162 Малко Търново, България' WHERE id = 2;
UPDATE centers SET address = 'Chakvistavi Village, Kobuleti Municipality, Adjara, Georgia',
                   maps_query = 'Mtirala National Park Visitor Center, Chakvistavi, Georgia' WHERE id = 3;
UPDATE centers SET address = 'Nuferilor Street, MD-5320 Slobozia Mare, Cahul, Moldova',
                   maps_query = 'Strada Nuferilor, Slobozia Mare, Cahul, Moldova' WHERE id = 4;
UPDATE centers SET address = NULL,
                   maps_query = 'Sulina, Tulcea, Romania' WHERE id = 5;
