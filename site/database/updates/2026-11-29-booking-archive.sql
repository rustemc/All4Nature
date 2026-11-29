-- Aşama 5b: onaylı başvuruların denetim arşivi (Rüstem, 2026-11-29).
-- Tarihi geçen onaylı başvurularda telefon, e-posta, şehir ve notlar silinir; ad, merkez, tarih,
-- kişi sayısı ve ülke arşiv tarihine kadar kalır. archived_at = arşive alındığı an (boş = normal başvuru).
-- Veritabanını bu tarihten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır.
-- (İki kez çalıştırırsan "Duplicate column" hatası verir; zararı yoktur.)
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

ALTER TABLE bookings
  ADD COLUMN archived_at DATETIME NULL AFTER admin_note,
  ADD KEY idx_bookings_archived (archived_at);
