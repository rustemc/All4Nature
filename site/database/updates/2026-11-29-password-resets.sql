-- "Şifremi unuttum" için tek kullanımlık bağlantı kodları tablosunu ekler (Aşama 4).
-- Veritabanını bu tarihten ÖNCE kurduysan bu dosyayı BİR KEZ çalıştır.
-- (İki kez çalıştırırsan "already exists" hatası verir; zararı yoktur.)
-- (Yeni kurulumda schema.sql bunu zaten içerir.)

SET NAMES utf8mb4;

CREATE TABLE password_resets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,                      -- kodun SHA-256 özeti; kodun kendisi saklanmaz
  expires_at DATETIME     NOT NULL,                      -- 1 saat geçerli
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resets_token (token_hash),
  KEY idx_resets_user (user_id),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
