-- Aşama 5c: footer'daki "Total visitors" sayacını çalıştırır.
-- Veritabanını bu tarihten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır.
-- (İki kez çalıştırırsan "Duplicate column / already exists" hatası verir; zararı yoktur.)
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

-- Aşama 1'de boş olarak kurulan visitor_stats tablosu: "visits" sütunu "visitors" olur,
-- sayfa görüntüleme sütunu eklenir. Yalnızca günlük toplamlar; kişisel veri İÇERMEZ.
ALTER TABLE visitor_stats
  CHANGE visits visitors INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN page_views INT UNSIGNED NOT NULL DEFAULT 0 AFTER visitors;

-- Geçici: yalnızca BUGÜNÜN ziyaretçi özetleri (aynı kişiyi günde iki kez saymamak için).
-- IP saklanmaz; her gün değişen rastgele anahtarla tek yönlü özet. Önceki günler silinir.
CREATE TABLE visitor_hashes (
  day  DATE       NOT NULL,
  hash BINARY(32) NOT NULL,
  PRIMARY KEY (day, hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
