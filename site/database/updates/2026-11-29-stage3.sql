-- Aşama 3 eki: belirli bir günde bir ziyaret saatinin kontenjanını değiştirme.
-- Veritabanını Aşama 3'ten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır.
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS visit_slot_overrides (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slot_id   INT UNSIGNED NOT NULL,
  date      DATE         NOT NULL,
  capacity  INT UNSIGNED NOT NULL,                         -- o gün için kişi sınırı; 0 = o gün bu saat kapalı
  note      VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vso_slot_date (slot_id, date),
  CONSTRAINT fk_vso_slot FOREIGN KEY (slot_id) REFERENCES visit_slots (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
