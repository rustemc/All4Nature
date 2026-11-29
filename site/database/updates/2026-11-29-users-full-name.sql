-- Kullanıcılara "Ad Soyad" (full_name) alanı ekler.
-- Veritabanını bu tarihten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır
-- (iki kez çalıştırırsan "Duplicate column" hatası verir; zararı yoktur).
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

ALTER TABLE users
  ADD COLUMN full_name VARCHAR(100) NOT NULL DEFAULT '' AFTER username;
