-- Aşama 5b: periyodik silmede silinen başvuruların ANONİM sayılarını tutan tabloyu ekler.
-- Veritabanını bu tarihten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır.
-- (İki kez çalıştırırsan "already exists" hatası verir; zararı yoktur.)
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

-- Kişisel veri İÇERMEZ: ad, telefon, e-posta, şehir, not yok. Yalnızca
-- merkez + ay + tür + ülke bazında toplam sayılar (proje raporları için).
CREATE TABLE booking_stats (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id    INT UNSIGNED NOT NULL,
  month        CHAR(7)      NOT NULL,                      -- etkinlik/ziyaret ayı, ör. "2026-12"
  booking_type ENUM('event','visit') NOT NULL,
  country      VARCHAR(80)  NOT NULL,                      -- başvuranın yazdığı ülke
  bookings     INT UNSIGNED NOT NULL DEFAULT 0,            -- başvuru sayısı (tüm durumlar)
  participants INT UNSIGNED NOT NULL DEFAULT 0,            -- katılımcı toplamı (iptaller hariç)
  confirmed    INT UNSIGNED NOT NULL DEFAULT 0,            -- "Confirmed" durumundakiler
  cancelled    INT UNSIGNED NOT NULL DEFAULT 0,            -- "Cancelled" durumundakiler
  PRIMARY KEY (id),
  UNIQUE KEY uq_stats_group (center_id, month, booking_type, country),
  CONSTRAINT fk_stats_center FOREIGN KEY (center_id) REFERENCES centers (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
