-- ============================================================
-- All4Nature veritabanı şeması
-- Bu dosya tüm tabloları oluşturur. Boş bir veritabanı seçip
-- bir kez çalıştırılır (HeidiSQL veya cPanel > phpMyAdmin > Import).
-- Plan: docs/plan-veritabani-ve-klasorler.md
-- Karakter seti utf8mb4: Gürcüce, Bulgarca ve Türkçe harflerin
-- hepsini (ve emojileri) doğru saklar.
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- MERKEZLER
-- ------------------------------------------------------------
CREATE TABLE centers (
  id                     INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug                   VARCHAR(60)  NOT NULL,            -- adreste görünen kısa ad: /centers/mtirala
  country                CHAR(2)      NOT NULL,            -- ülke kodu: TR, BG, GE, MD, RO
  partner_name           VARCHAR(255) NOT NULL,            -- merkezi işleten ortak
  address                VARCHAR(255) NULL,
  maps_query             VARCHAR(255) NOT NULL,            -- Google Maps arama metni
  latitude               DECIMAL(8,5) NULL,                -- ana sayfadaki Karadeniz haritasında iğnenin yeri
  longitude              DECIMAL(8,5) NULL,
  phone                  VARCHAR(50)  NULL,                -- yalnızca kurumsal numara
  email                  VARCHAR(190) NULL,                -- yalnızca kurumsal adres
  accommodation_capacity INT UNSIGNED NULL,                -- konaklama kapasitesi (çocuk/öğrenci)
  sort_order             INT          NOT NULL DEFAULT 0,
  is_active              TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_centers_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Her dil için merkez adı ve açıklaması. 'en' satırı zorunlu.
CREATE TABLE center_translations (
  center_id   INT UNSIGNED NOT NULL,
  lang        CHAR(2)      NOT NULL,
  name        VARCHAR(255) NOT NULL,
  description TEXT         NULL,
  PRIMARY KEY (center_id, lang),
  CONSTRAINT fk_ct_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- KULLANICILAR (yönetim paneli)
-- ------------------------------------------------------------
CREATE TABLE users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(60)  NOT NULL,                     -- girişte yazılan ad (yalnızca a-z, 0-9, . _ -)
  full_name     VARCHAR(100) NOT NULL DEFAULT '',          -- hesabı kullanan kişinin adı soyadı; yalnızca panelde görünür
  password_hash VARCHAR(255) NOT NULL,                     -- password_hash() çıktısı; şifrenin kendisi asla saklanmaz
  email         VARCHAR(190) NOT NULL,                     -- bildirimlerin gideceği kurumsal adres
  role          ENUM('admin','editor') NOT NULL DEFAULT 'editor',
  center_id     INT UNSIGNED NULL,                         -- editörün merkezi; admin için NULL
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  last_login_at DATETIME     NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_username (username),
  KEY idx_users_center (center_id),
  CONSTRAINT fk_users_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hatalı giriş denemeleri: 5 hata = 2 dk bekleme bunun üzerinden hesaplanır.
-- IP adresinin kendisi değil, tek yönlü özeti (hash) tutulur.
CREATE TABLE login_attempts (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username     VARCHAR(60)  NOT NULL,
  ip_hash      CHAR(64)     NOT NULL,
  attempted_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_la_user_time (username, attempted_at),
  KEY idx_la_ip_time (ip_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- "Şifremi unuttum": e-postayla gönderilen tek kullanımlık bağlantı kodları (1 saat geçerli).
-- Kodun kendisi değil, SHA-256 özeti saklanır; veritabanını gören biri bağlantıyı kullanamaz.
CREATE TABLE password_resets (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  token_hash CHAR(64)     NOT NULL,
  expires_at DATETIME     NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resets_token (token_hash),
  KEY idx_resets_user (user_id),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TAKVİM
-- ------------------------------------------------------------
CREATE TABLE event_types (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  is_active  TINYINT(1)   NOT NULL DEFAULT 1,
  sort_order INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_type_translations (
  event_type_id INT UNSIGNED NOT NULL,
  lang          CHAR(2)      NOT NULL,
  name          VARCHAR(150) NOT NULL,
  PRIMARY KEY (event_type_id, lang),
  CONSTRAINT fk_ett_type FOREIGN KEY (event_type_id) REFERENCES event_types (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE events (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id      INT UNSIGNED NOT NULL,
  event_type_id  INT UNSIGNED NOT NULL,
  start_date     DATE         NOT NULL,
  end_date       DATE         NOT NULL,
  start_time     TIME         NULL,
  duration_text  VARCHAR(60)  NULL,                        -- ör. "3 days"
  capacity       INT UNSIGNED NULL,                        -- NULL = sınırsız
  booking_open   TINYINT(1)   NOT NULL DEFAULT 0,          -- başvuru açık mı
  booking_from   DATE         NULL,
  booking_until  DATE         NULL,
  status         ENUM('scheduled','completed','cancelled') NOT NULL DEFAULT 'scheduled',
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_events_center_date (center_id, start_date),
  KEY idx_events_date (start_date),
  CONSTRAINT fk_events_center FOREIGN KEY (center_id) REFERENCES centers (id),
  CONSTRAINT fk_events_type   FOREIGN KEY (event_type_id) REFERENCES event_types (id),
  CONSTRAINT fk_events_user   FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE event_translations (
  event_id    INT UNSIGNED NOT NULL,
  lang        CHAR(2)      NOT NULL,
  title       VARCHAR(255) NOT NULL,
  description TEXT         NULL,
  PRIMARY KEY (event_id, lang),
  CONSTRAINT fk_et_event FOREIGN KEY (event_id) REFERENCES events (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Merkezin haftalık ziyaret saatleri ve her saat diliminin kişi sınırı
CREATE TABLE visit_slots (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id  INT UNSIGNED NOT NULL,
  weekday    TINYINT UNSIGNED NOT NULL,                    -- 1 = Pazartesi ... 7 = Pazar
  start_time TIME         NOT NULL,
  end_time   TIME         NOT NULL,
  capacity   INT UNSIGNED NOT NULL,
  is_active  TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_slots_center_day (center_id, weekday),
  CONSTRAINT fk_slots_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Belirli bir günde bir ziyaret saatinin kontenjanını değiştirme (ör. 12 Mayıs'ta
-- 10:00-12:00 için 30 yerine 10 kişi; 0 = o gün bu saat kapalı). Haftalık
-- şablon (visit_slots) değişmez, yalnızca o gün için geçerlidir.
CREATE TABLE visit_slot_overrides (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  slot_id   INT UNSIGNED NOT NULL,
  date      DATE         NOT NULL,
  capacity  INT UNSIGNED NOT NULL,
  note      VARCHAR(255) NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vso_slot_date (slot_id, date),
  CONSTRAINT fk_vso_slot FOREIGN KEY (slot_id) REFERENCES visit_slots (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Merkezin kapalı olduğu günler (tatil, bakım vb.)
CREATE TABLE closed_days (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id INT UNSIGNED NOT NULL,
  date_from DATE         NOT NULL,
  date_to   DATE         NOT NULL,
  note      VARCHAR(255) NULL,
  PRIMARY KEY (id),
  KEY idx_closed_center_date (center_id, date_from),
  CONSTRAINT fk_closed_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- BAŞVURULAR / REZERVASYONLAR (kişisel veri içerir!)
-- ------------------------------------------------------------
CREATE TABLE bookings (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  booking_type    ENUM('event','visit') NOT NULL,
  center_id       INT UNSIGNED NOT NULL,
  event_id        INT UNSIGNED NULL,                       -- ziyarette NULL
  visit_date      DATE         NULL,                       -- ziyarette tercih edilen gün
  slot_id         INT UNSIGNED NULL,                       -- etkinlikte NULL
  slot_label      VARCHAR(30)  NULL,                       -- saat bilgisinin kopyası, ör. "10:00-12:00"
  applicant_name  VARCHAR(190) NOT NULL,                   -- ad soyad veya kurum (okul) adı
  phone           VARCHAR(40)  NOT NULL,
  email           VARCHAR(190) NULL,
  country         VARCHAR(80)  NOT NULL,
  city            VARCHAR(80)  NOT NULL,
  participants    INT UNSIGNED NOT NULL DEFAULT 1,
  notes           TEXT         NULL,
  adult_confirmed TINYINT(1)   NOT NULL DEFAULT 0,         -- "18 yaşından büyüğüm / kurum adına"
  consent_at      DATETIME     NOT NULL,                   -- aydınlatma metni onay zamanı
  lang            CHAR(2)      NOT NULL DEFAULT 'en',
  status          ENUM('new','read','processed','cancelled') NOT NULL DEFAULT 'new',
  admin_note      TEXT         NULL,
  archived_at     DATETIME     NULL,                       -- denetim arşivi: iletişim bilgisi silindiği an (boş = normal)
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_bookings_center_created (center_id, created_at),
  KEY idx_bookings_event (event_id),
  KEY idx_bookings_visit (center_id, visit_date, slot_id),
  KEY idx_bookings_archived (archived_at),
  CONSTRAINT fk_bookings_center FOREIGN KEY (center_id) REFERENCES centers (id),
  CONSTRAINT fk_bookings_event  FOREIGN KEY (event_id)  REFERENCES events (id) ON DELETE SET NULL,
  CONSTRAINT fk_bookings_slot   FOREIGN KEY (slot_id)   REFERENCES visit_slots (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- HABERLER
-- ------------------------------------------------------------
CREATE TABLE news (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id    INT UNSIGNED NULL,                          -- NULL = genel proje haberi
  image_path   VARCHAR(255) NULL,
  link_url     VARCHAR(500) NULL,
  published_at DATE         NOT NULL,
  is_published TINYINT(1)   NOT NULL DEFAULT 1,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_news_published (is_published, published_at),
  CONSTRAINT fk_news_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE SET NULL,
  CONSTRAINT fk_news_user   FOREIGN KEY (created_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE news_translations (
  news_id INT UNSIGNED NOT NULL,
  lang    CHAR(2)      NOT NULL,
  title   VARCHAR(255) NOT NULL,
  body    TEXT         NOT NULL,
  PRIMARY KEY (news_id, lang),
  CONSTRAINT fk_nt_news FOREIGN KEY (news_id) REFERENCES news (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MATERYALLER (Resources) — /r/{id} kalıcı link (QR kodlar için)
-- ------------------------------------------------------------
CREATE TABLE resources (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  center_id     INT UNSIGNED NULL,
  resource_type ENUM('practice_book','guide','report') NOT NULL,
  age_group     VARCHAR(20)  NULL,                         -- ör. "5-10", "10-18"
  is_published  TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_res_center FOREIGN KEY (center_id) REFERENCES centers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resource_translations (
  resource_id INT UNSIGNED NOT NULL,
  lang        CHAR(2)      NOT NULL,
  title       VARCHAR(255) NOT NULL,
  description TEXT         NULL,
  PRIMARY KEY (resource_id, lang),
  CONSTRAINT fk_rt_res FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE resource_files (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  resource_id   INT UNSIGNED NOT NULL,
  lang          CHAR(2)      NOT NULL,
  stored_name   VARCHAR(100) NOT NULL,                     -- sistemin verdiği rastgele ad
  original_name VARCHAR(255) NOT NULL,
  size_bytes    INT UNSIGNED NOT NULL,
  uploaded_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_rf_res_lang (resource_id, lang),
  CONSTRAINT fk_rf_res FOREIGN KEY (resource_id) REFERENCES resources (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- SİSTEM
-- ------------------------------------------------------------
-- Footer'daki "Total visitors" sayacı (çerezsiz, IP saklamadan; ayrıntı app/lib/visitors.php)
-- Kalıcı: yalnızca günlük toplamlar. Kişisel veri İÇERMEZ.
CREATE TABLE visitor_stats (
  day        DATE         NOT NULL,
  visitors   INT UNSIGNED NOT NULL DEFAULT 0,   -- o gün gelen farklı ziyaretçi (kişi başına günde 1)
  page_views INT UNSIGNED NOT NULL DEFAULT 0,   -- o gün açılan sayfa sayısı
  PRIMARY KEY (day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Geçici: yalnızca BUGÜNÜN ziyaretçi özetleri (aynı kişiyi günde iki kez saymamak için).
-- IP saklanmaz; her gün değişen rastgele anahtarla tek yönlü özet. Önceki günler silinir.
CREATE TABLE visitor_hashes (
  day  DATE       NOT NULL,
  hash BINARY(32) NOT NULL,
  PRIMARY KEY (day, hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Form spam'ine karşı IP başına hız sınırı (IP'nin özeti tutulur)
CREATE TABLE rate_limits (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  ip_hash    CHAR(64)     NOT NULL,
  action     VARCHAR(30)  NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_rl_lookup (ip_hash, action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Periyodik silme kaydı. Kişisel veri İÇERMEZ; 3 yıl saklanır.
CREATE TABLE purge_log (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  run_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  run_by        VARCHAR(60)  NOT NULL,                     -- kullanıcı adı veya 'cron'
  deleted_count INT UNSIGNED NOT NULL,
  rule          VARCHAR(255) NOT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Periyodik silmede silinen başvuruların ANONİM sayıları (proje raporları için).
-- Kişisel veri İÇERMEZ: yalnızca merkez + ay + tür + ülke bazında toplamlar.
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

CREATE TABLE settings (
  name  VARCHAR(60)  NOT NULL,
  value VARCHAR(255) NULL,
  PRIMARY KEY (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
