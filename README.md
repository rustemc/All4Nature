# All4Nature web sitesi

All4Nature (BSB00963, Interreg NEXT Black Sea Basin) projesinin tanıtım sitesi ve
etkinlik/rezervasyon sistemi.

- Proje kuralları: [CLAUDE.md](CLAUDE.md)
- Belgeler: [docs/](docs/) — veritabanı ve klasör planı: [docs/plan-veritabani-ve-klasorler.md](docs/plan-veritabani-ve-klasorler.md)
- Kod: [site/](site/)

> Bu dosya aşama aşama büyüyecek. Şu an: **Aşama 4** (başvuru ve ziyaret randevusu formları, e-postalar, paneldeki başvuru listesi).
> **Canlıya alma** (cPanel, HTTPS, veritabanı, SMTP, cron, yedek, geri alma): [docs/yayina-alma.md](docs/yayina-alma.md)

---

## Yerel kurulum (Windows + Laragon)

**Laragon nedir?** Bilgisayarında web sitesi çalıştırmak için gereken üç
programı (Apache web sunucusu, PHP, MySQL veritabanı) tek pakette kuran ve tek
tuşla açıp kapatan bir program. Canlı sunucudaki ortamın küçük bir kopyası gibi.

### 1. Laragon'u kur
1. https://laragon.org/download/ adresinden **Laragon Full** sürümünü indir.
   (Lisans anahtarı isteyen bir sürümle karşılaşırsan, ücretsiz 6.0 sürümü
   https://github.com/leokhoa/laragon/releases adresinde.)
2. Kurulumu varsayılan ayarlarla yap; klasör `C:\laragon` olsun.
3. Laragon'u aç, **Tümünü Başlat** (Start All) butonuna bas. Apache ve MySQL yeşil yanmalı.
4. PHP sürümünü kontrol et: Laragon penceresine sağ tıkla → **PHP** → sürüm
   8.1 veya üstü olmalı. MySQL sürümünü de not al ve `docs/sunucu.md` dosyasına yaz.

### 2. Proje klasörünü Laragon'a bağla
Laragon, `C:\laragon\www` içindeki her klasöre otomatik olarak `klasöradı.test`
adresi verir. Kodu taşımak yerine oraya bir **kısayol bağlantısı (junction)**
koyacağız; kod yine kendi klasöründe kalır.

1. Başlat menüsünde **cmd** yaz, **Komut İstemi**'ni aç.
2. Şu komutu yapıştır ve Enter'a bas (tek satır):
   ```
   mklink /J "C:\laragon\www\all4nature" "C:\Users\ruste\OneDrive\Masaüstü\All4Nature Website\site"
   ```
   "Junction created" yazısını görmelisin.
3. Laragon'da **Tümünü Durdur**, sonra **Tümünü Başlat** yap (Laragon yeni klasörü görsün).
   Laragon `site\public` klasörünü otomatik olarak sitenin kökü yapar.

### 3. Veritabanını oluştur
1. Laragon'da **Terminal** butonuna bas (siyah pencere açılır).
2. Aşağıdaki satırları tek tek yapıştır, her birinden sonra Enter. Başarılı
   satır ekrana bir şey yazmaz.
   ```
   cd /d C:\laragon\www\all4nature
   mysql -u root -e "CREATE DATABASE all4nature CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
   mysql -u root all4nature < database\schema.sql
   mysql -u root all4nature < database\seed.sql
   ```
3. Kontrol: `mysql -u root all4nature -e "SELECT slug FROM centers"` → 5 merkez listelenmeli.

(İstersen aynı işi Laragon'un **Veritabanı** butonuyla açılan HeidiSQL'den de
yapabilirsin: veritabanı oluştur → File → Run SQL file → önce schema.sql, sonra seed.sql.)

### 4. Ayar dosyasını oluştur
Aynı Terminal penceresinde:
```
copy app\config.example.php app\config.php
```
Sonra `app\config.php` dosyasını Not Defteri ile aç ve `app_key` satırındaki
`BURAYA-...` yazısını silip yerine **en az 32 karakterlik, rastgele** bir metin yaz
(harf ve rakam karışık; tırnak işaretlerini silme). Örnek biçim:
`'app_key' => 'k7Qm2xWv9pLs4RtY8nBc3HjD6fGa1ZeU',` — bunu kopyalama, kendi metnini uydur.
Aynı dosyada `'env' => 'production',` satırını `'env' => 'development',` yap
(kendi bilgisayarında hata olursa ayrıntısı ekranda görünsün diye; canlıda production kalır).
Veritabanı şifresi Laragon'da boş olduğu için başka değiştirmen gereken bir şey yok.
(`config.php` depoya hiçbir zaman girmez; canlı sunucunun şifreleri burada duracak.)

### 5. Siteyi aç
Tarayıcıda **http://all4nature.test** adresine git.

---

### 6. Yönetim paneline ilk giriş
1. Tarayıcıda **http://all4nature.test/admin** adresine git. Hiç hesap olmadığı için
   seni **Create the first administrator** sayfasına gönderir.
2. **Setup key** kutusuna `config.php`'ye yazdığın `app_key` metnini yapıştır.
3. Kullanıcı adı, kurumsal e-posta ve en az 10 karakterlik bir şifre gir.
4. Hesap açılınca bu sayfa kendiliğinden kapanır; artık /admin/login ile girersin.
5. Merkez editörlerini **Users → New user** ile sen açarsın (rol: Centre editor + merkezi).

**Kilitlendim:** 5 kez yanlış şifre girersen 2 dakika beklemen gerekir. Bekle ve tekrar dene.
**Şifremi unuttum:** başka bir admin Users sayfasından yeni şifre verebilir. Tek admin
sensen, Laragon Terminal'de şunu çalıştır (YENI-SIFREN yerine yeni şifreni yaz; ekranda görünür, yanında kimse olmasın):
```
php -r "echo password_hash('YENI-SIFREN', PASSWORD_DEFAULT);"
```
Çıkan uzun metni HeidiSQL'de `users` tablosunda kendi satırının `password_hash` sütununa yapıştır.

## Veritabanı güncellemeleri
Veritabanını daha önce kurduysan, `site/database/updates/` klasörüne yeni bir
dosya eklendiğinde onu **bir kez** çalıştırman gerekir (Laragon Terminal'de):
```
cd /d C:\laragon\www\all4nature
mysql -u root all4nature < database\updates\2026-11-29-stage3.sql
mysql -u root all4nature < database\updates\2026-11-29-users-full-name.sql
mysql -u root all4nature < database\updates\2026-11-29-center-addresses.sql
mysql -u root all4nature < database\updates\2026-11-29-password-resets.sql
```
Hangisinin eksik olduğunu bilmene gerek yok: site yöneticisi panele girince, eksik
güncelleme varsa panoda sarı bir kutuda çalıştırman gereken komut yazar.
(`2026-11-28-center-map.sql` artık gerekmiyor: ana sayfadaki harita kaldırıldı.)
(Her dosya bir kez çalıştırılır. Yanlışlıkla iki kez çalıştırırsan hata verebilir; sorun değil, değişiklik zaten yapılmış demektir.)

## E-postalar
Site e-postayı SMTP ile gönderir (PHPMailer, `site/app/lib/PHPMailer/`). Ayarlar yalnızca
`app/config.php` içindeki `'mail'` bölümünde.
- Kendi bilgisayarında `'mode' => 'log'` kalsın: hiçbir e-posta gerçekten gönderilmez,
  gönderilecek olan metin `site/app/logs/mail.log` dosyasına yazılır. Bir başvuru yapıp
  bu dosyayı Not Defteri ile açarak e-postaları görebilirsin.
- Canlı sitede `'mode' => 'smtp'` yapılır ve hosting firmasının verdiği SMTP bilgileri
  (sunucu, port, kullanıcı, şifre, gönderen adres) yazılır. Port 587 (STARTTLS) veya 465 (SSL).
- `'base_url'` e-postalardaki linkler için kullanılır; canlıda sitenin gerçek adresi olmalı.
- E-posta gönderilemezse başvuru yine kaydedilir; hata `logs/app.log` dosyasına yazılır.

## Kişisel verinin silinmesi (KVKK)
Etkinlik/ziyaret tarihinden 150 gün sonra onaysız başvurular silinir; onaylıların iletişim bilgileri
silinip ad + tarih denetim arşivinde kalır. Önce anonim sayılar saklanır.
Laragon Terminal'de, site klasöründe:
```
php app\tools\purge.php
php app\tools\purge.php --run
```
İlki yalnızca DENEME'dir (hiçbir şey silinmez); ikincisi gerçekten siler. Panelde: **Veri saklama**
(yalnızca site yöneticisi). Canlıda cron ile ayda bir `--run` çalışır (kurulumu: docs/yayina-alma.md, 10. bölüm). Ayrıntı: docs/kararlar.md.

## Klasörler (kısa)
| Klasör | Ne var |
|---|---|
| `site/public/` | İnternete açık tek klasör: `index.php`, CSS/JS, logo, fontlar, Bootstrap |
| `site/app/` | İnternete kapalı kod: ayarlar, sayfalar, şablonlar, dil dosyaları, loglar |
| `site/app/admin/` | Yönetim paneli sayfaları (/admin) |
| `site/app/lib/` | Ortak fonksiyonlar: veritabanı, giriş, CSRF, dosya yükleme, takvim |
| `site/public/uploads/` | Panelden yüklenen PDF'ler ve haber görselleri (burada PHP çalışmaz) |
| `site/app/lang/` | Metinler. `en.php` ana dil; diğerleri boşsa İngilizce gösterilir |
| `site/database/` | Veritabanı kurulum dosyaları |

## Çevirisi eksik metinlerin listesi
Laragon'da **Terminal** butonuna bas, sonra:
```
cd C:\laragon\www\all4nature
php app\tools\missing_translations.php tr
```
`tr` yerine `bg`, `ro`, `ka` yazabilirsin; boş bırakırsan hepsini listeler.
Yeni bir İngilizce metin eklenince bu liste boş kalmaz; çevirisini ilgili `app\lang\xx.php`
dosyasına `'anahtar' => 'çeviri',` satırı olarak eklersin. Ortakların dil kontrolü için liste:
`docs/ceviri-kontrol.md`.
