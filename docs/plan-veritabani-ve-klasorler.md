# Veritabanı şeması ve klasör planı (ONAY BEKLİYOR)

> Claude'un önerisi, 2026-11-28. Rüstem onaylayınca Aşama 1 başlar.
> Onaylanan maddeler docs/kararlar.md dosyasına da yazılacak.

## 0. Sorulara verilen cevaplardan çıkan kararlar
- Kod bu klasörün içinde `site/` alt klasöründe duracak.
- Laragon kurulu değil. Aşama 1'in ilk adımı Laragon'un kurulumu olacak ve adım adım anlatılacak.
  (Laragon: PHP + MySQL + web sunucusunu tek tıkla bilgisayarında çalıştıran program.)
- Temiz adresler kullanılacak: `/about`, `/centers/mtirala`, `/r/12` gibi.
- Başvurular **rezervasyon** olarak işleyecek: kontenjan varsa kayıt hemen geçerli olur.
  Kontenjan dolunca o etkinlik ya da o gün/saat için başvuru kendiliğinden kapanır ve "Full" etiketi görünür.
- Kontenjanlar panelden değiştirilebilecek, çünkü 10 yıl içinde değişebilirler.
- Merkez ziyareti için **saat dilimleri** olacak (ör. Salı 10:00-12:00, 30 kişi). Gün, saat ve kişi sınırı panelden ayarlanacak.
- Etkinlik türleri koda yazılmayacak, panelden eklenecek. Başlangıçta şu türler olacak: All4Nature Camp, All4Nature Day, Info Day.
  Joint International Nature Camp başlangıç listesinde yok; gerekirse panelden eklenecek.
- Periyodik silme: sunucuda cron varsa cron ile yapılacak. Yoksa panelde "silme zamanı geldi" uyarısı çıkacak ve tek tuşla silinecek.
- Renkler logodan ve broşürden alındı (bkz. bölüm 4). Logolar broşürden kesilmeyecek, ayrı dosyalardan kullanılacak.

## 1. Klasör planı

```
site/
├── public/                ← İnternete açık tek klasör (sunucuda public_html olacak)
│   ├── index.php          ← Tüm sayfa isteklerini karşılayan tek giriş kapısı
│   ├── .htaccess          ← Temiz adresleri index.php'ye yönlendirir
│   ├── install.php        ← İlk admini oluşturur. KULLANDIKTAN SONRA SİLİNECEK
│   ├── assets/
│   │   ├── css/style.css
│   │   ├── js/main.js
│   │   ├── img/           ← logo, ortak logoları
│   │   └── vendor/bootstrap/   ← Bootstrap dosyaları (CDN yok)
│   └── uploads/           ← Editörlerin yüklediği PDF ve görseller
│       ├── .htaccess      ← Bu klasörde PHP çalışmasın
│       ├── news/
│       └── resources/
├── app/                   ← İnternetten ERİŞİLEMEYEN kod (public_html'in dışında)
│   ├── config.example.php ← Örnek ayar dosyası (depoda durur)
│   ├── config.php         ← Gerçek şifreler (depoya girmez)
│   ├── bootstrap.php      ← Her sayfada ilk çalışan dosya: oturum, veritabanı, dil
│   ├── routes.php         ← Hangi adresin hangi dosyayı açtığı listesi
│   ├── lib/               ← Ortak araçlar: db, auth, csrf, lang, mailer,
│   │   │                    validation, upload, booking (kontenjan hesabı)
│   │   └── PHPMailer/     ← Elle indirilen tek dış kütüphane
│   ├── pages/             ← Ziyaretçi sayfaları (home, about, centers, calendar,
│   │                        event, book, visit, news, resources, partners,
│   │                        contact, privacy, cookies, thanks, 404)
│   ├── admin/             ← Panel sayfaları (login, dashboard, events, slots,
│   │                        closed_days, bookings, export_csv, news, resources,
│   │                        users, centers, event_types, password, purge, logout)
│   ├── templates/         ← header, footer, çerez bandı, panel şablonu, e-posta şablonları
│   ├── lang/              ← en.php, tr.php, bg.php, ro.php, ka.php
│   ├── cron/purge.php     ← Periyodik silme (cron varsa)
│   └── logs/              ← app.log, mail.log
├── database/
│   ├── schema.sql         ← Tabloları oluşturur
│   └── seed.sql           ← Başlangıç verisi: 5 merkez, etkinlik türleri
├── README.md
└── .gitignore
```

**Neden `public/` ve `app/` diye ikiye ayırdık?** config.php içindeki şifreler ve log dosyaları
internetten hiçbir şekilde açılamasın diye. `.htaccess` ayarı bozulsa bile bu dosyalar web'in
dışında durduğu için açılamaz. cPanel'de `app/` klasörü `public_html`'in yanına konur.

## 2. Adresler (URL)
| Adres | Sayfa |
|---|---|
| `/` | Ana sayfa |
| `/about`, `/partners`, `/contact` | Statik sayfalar |
| `/centers`, `/centers/{kısa-ad}` | Merkez listesi ve merkez sayfası |
| `/calendar` | Takvim (filtre: merkez, etkinlik türü) |
| `/events/{id}` | Etkinlik detayı + başvuru formu |
| `/visit?center={kısa-ad}` | Etkinliksiz ziyaret randevusu |
| `/news`, `/news/{id}` | Haberler |
| `/resources`, `/r/{id}` | Materyaller; `/r/12` QR için 10 yıl değişmeyen kalıcı link |
| `/privacy`, `/cookies`, `/thanks` | Menüde olmayan sayfalar |
| `/admin/...` | Yönetim paneli |

Dil seçimi CLAUDE.md'deki gibi `?lang=tr` ile yapılacak ve oturumda hatırlanacak.

## 3. Veritabanı tabloları

> Tablo = Excel sayfası gibi düşün; satırlar kayıt, sütunlar alan.
> "_translations" tabloları her dil için ayrı metin tutar. İngilizce (en) satırı zorunlu,
> diğer diller isteğe bağlı. Bir dilde metin yoksa İngilizcesi gösterilir.

### Merkezler ve kullanıcılar
**centers**: id, slug (adreste görünen kısa ad), country, partner_name, address,
maps_query (Google Maps linki için), phone, email, accommodation_capacity, is_active
**center_translations**: center_id, lang, name, description

**users**: id, username, password_hash, email, role (`admin` / `editor`),
center_id (editörün merkezi; admin için boş), is_active, last_login_at, created_at
**login_attempts**: id, username, ip_hash, attempted_at
→ 5 hatalı denemede 2 dk bekleme bu tablodan hesaplanır. IP adresinin kendisi değil, şifrelenmiş özeti tutulur.

### Takvim
**event_types**: id, is_active, sort_order
**event_type_translations**: event_type_id, lang, name
**events**: id, center_id, event_type_id, start_date, end_date, start_time,
duration_text, capacity (boşsa sınırsız), booking_open (açık/kapalı),
booking_from, booking_until, status (`scheduled` / `completed` / `cancelled`),
created_by, created_at, updated_at
**event_translations**: event_id, lang, title, description

**visit_slots**: id, center_id, weekday (1=Pazartesi … 7=Pazar), start_time,
end_time, capacity, is_active
→ Merkezin haftalık ziyaret saatleri. Ör. Salı 10:00-12:00, 30 kişi.
**closed_days**: id, center_id, date_from, date_to, note
→ Bu tarihlerde ne ziyaret ne başvuru alınır; takvimde "Closed" görünür.

### Başvurular (rezervasyonlar)
**bookings**: id, booking_type (`event` / `visit`), center_id, event_id (ziyarette boş),
visit_date, slot_id (etkinlikte boş), slot_label (saat bilgisinin kopyası),
applicant_name (ad soyad veya kurum), phone, email (isteğe bağlı), country, city,
participants, notes, adult_confirmed, consent_at (onay tarihi), lang,
status (`new` / `read` / `processed` / `cancelled`), admin_note, created_at, updated_at

- **Kontenjan hesabı:** iptal edilmemiş başvuruların katılımcı sayıları toplanır. Toplam + yeni başvuru > kontenjan ise başvuru kabul edilmez ve "Full" gösterilir.
- **Aynı anda iki başvuru gelirse:** kayıt bir "transaction" (ya hep ya hiç işlem) içinde ve satır kilidiyle yapılır. Böylece son boş yeri iki kişi birden alamaz.
- **İptal:** editör bir başvuruyu iptal edince o yer tekrar boşalır.

### İçerik
**news**: id, center_id (boşsa genel haber), image_path, link_url, published_at,
is_published, created_by, created_at
**news_translations**: news_id, lang, title, body

**resources**: id, center_id, resource_type (`practice_book` / `guide` / `report`),
age_group, is_published, created_at
**resource_translations**: resource_id, lang, title, description
**resource_files**: id, resource_id, lang, stored_name (sistemin verdiği ad),
original_name, size_bytes, uploaded_at

### Sistem
**visitor_stats**: day, visits → Footer'daki "Total visitors" sayısı. Çerez ve IP saklanmaz; oturum başına bir kez sayılır.
**rate_limits**: id, ip_hash, action, created_at → Form spam'ine karşı IP başına hız sınırı
**purge_log**: id, run_at, run_by (kullanıcı veya cron), deleted_count, rule → Kişisel veri içermez, 3 yıl saklanır
**settings**: name, value → Ör. son silme tarihi

## 4. Renk paleti (logo + broşürden)
| Rol | Renk | Nereden |
|---|---|---|
| Ana koyu yeşil (header/footer şeridi, başlıklar) | `#2F4A45` | Broşürdeki alt koyu şerit |
| Vurgu yeşili (butonlar, "Book a visit") | `#8CC63F` | All4Nature yazısı ve logo |
| Program mavisi (linkler, küçük vurgular) | `#2C4C97` | Interreg / AB logo bloğu |
| Açık gri-yeşil arka plan | `#E8EEEA` | Broşür zemin tonları |
| Metin | `#1F2A2A` | — |

Tasarım sade ve modern olacak; ana sayfa kalabalık olmayacak. Renk kontrastı erişilebilirlik için kontrol edilecek.
Not: vurgu yeşilinin üstüne beyaz yazı okunmaz, bu butonlarda koyu yazı kullanılacak.
