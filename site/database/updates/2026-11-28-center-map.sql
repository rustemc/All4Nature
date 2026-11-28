-- ============================================================
-- Güncelleme: merkezlere harita konumu (enlem/boylam) ekler.
-- YALNIZCA bu tarihten ÖNCE schema.sql'i çalıştırmış veritabanları için.
-- Yeni kurulumda gerekmez (schema.sql ve seed.sql zaten içeriyor).
-- Bir kez çalıştırılır.
-- ============================================================
ALTER TABLE centers
  ADD COLUMN latitude  DECIMAL(8,5) NULL AFTER maps_query,
  ADD COLUMN longitude DECIMAL(8,5) NULL AFTER latitude;

UPDATE centers SET latitude = 41.93, longitude = 27.36 WHERE id = 1;
UPDATE centers SET latitude = 42.00, longitude = 27.53 WHERE id = 2;
UPDATE centers SET latitude = 41.68, longitude = 41.85 WHERE id = 3;
UPDATE centers SET latitude = 45.57, longitude = 28.17 WHERE id = 4;
UPDATE centers SET latitude = 45.16, longitude = 29.65 WHERE id = 5;
