# Yayına alma rehberi (Aşama 6)

> Bu dosya siteyi kendi bilgisayarından (Laragon) gerçek bir sunucuya taşımak için adım adım
> rehberdir. Hosting henüz seçilmedi; rehber en yaygın düzen olan **cPanel'li paylaşımlı hosting**
> (PHP 8.x + MySQL/MariaDB) için yazıldı. Firmanın paneli farklıysa (Plesk, DirectAdmin) adımlar
> aynıdır, yalnızca menü adları değişir.
>
> Şifre, SMTP parolası veya anahtar bu dosyaya ya da `docs/` altındaki başka bir dosyaya YAZILMAZ.
> Gizli bilgilerin tek yeri sunucudaki `config.php` dosyasıdır.

**Sıra önemli.** En kritik kural: **önce HTTPS (SSL), sonra yönetim paneli.** Canlı modda
(`'env' => 'production'`) oturum çerezi yalnızca HTTPS'te gönderilir (güvenlik, Aşama 5a). Site
`http://` ile açılırsa admin girişi ve formlar "oturum süresi doldu" hatası verir.

İçindekiler

1. [Hosting'den önce: gereksinimler ve firmaya sorulacaklar](#1-hostingden-önce)
2. [Alan adı ve DNS](#2-alan-adı-ve-dns)
3. [SSL (HTTPS)](#3-ssl-https)
4. [PHP ayarları](#4-php-ayarları)
5. [Veritabanını oluşturma](#5-veritabanını-oluşturma)
6. [Dosyaları yükleme](#6-dosyaları-yükleme)
7. [config.php (canlı ayarlar)](#7-configphp-canlı-ayarlar)
8. [İlk yönetici ve kullanıcılar](#8-ilk-yönetici-ve-kullanıcılar)
9. [E-posta (SMTP, SPF, DKIM, DMARC)](#9-e-posta)
10. [Cron: kişisel verinin otomatik silinmesi](#10-cron-otomatik-silme)
11. [Yedekleme](#11-yedekleme)
12. [Google Analytics](#12-google-analytics)
13. [Yayın sonrası kontrol listesi](#13-yayın-sonrası-kontrol-listesi)
14. [Sonraki güncellemeleri yükleme](#14-sonraki-güncellemeler)
15. [Geri alma (bir şey bozulursa)](#15-geri-alma)
16. [10 yıllık barındırma yükümlülüğü](#16-10-yıllık-yükümlülük)

---

## 1. Hosting'den önce

### Sitenin ihtiyaçları
| Gereken | Neden |
|---|---|
| PHP **8.1 – 8.4** (önerilen **8.3**) | Kod bu sürümlerde çalışır |
| PHP eklentileri: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl` | Veritabanı, çok dilli metin, yüklenen dosyanın türünü içerikten kontrol, şifreli e-posta. cPanel'de çoğu zaman hazır açıktır |
| MySQL 5.7+ / 8.x veya MariaDB 10.4+ | `utf8mb4` (Gürcüce, Bulgarca, Türkçe harfler) |
| Apache + `.htaccess` desteği (`mod_rewrite`) | Temiz adresler (/centers/mtirala) ve güvenlik kuralları. LiteSpeed de `.htaccess` okur |
| Ücretsiz SSL (Let's Encrypt / AutoSSL) | Zorunlu (yukarıdaki kural) |
| SMTP ile e-posta gönderimi | Başvuru bildirimleri ve onay e-postaları |
| Cron (zamanlanmış görev) | Ayda bir kişisel veri silme |
| Disk: 2 GB yeterli | Kod ~5 MB; asıl yer Resources PDF'leri ve haber görselleri |

### Firmaya satın almadan önce sor
`docs/sunucu.md` içindeki 8 soruya ek olarak:
1. Ana alan adının **belge kökünü (document root)** değiştirebiliyor muyum? (Bkz. 6. bölüm, Düzen A.)
2. Cron'da kullanacağım PHP'nin tam yolu ne? (ör. `/usr/local/bin/php` veya `/opt/cpanel/ea-php82/root/usr/bin/php`)
3. Otomatik yedekleri kaç gün tutuyorsunuz? (Kişisel veri kuralı için **6 aydan kısa** olmalı, bkz. 11. bölüm.)
4. Veri merkezi hangi ülkede? (Aydınlatma metni için; AB/Türkiye tercih edilir.)
5. SMTP günlük gönderim sınırı kaç? (Günde 100'ün altı az olabilir.)
6. cPanel'de **Terminal** var mı? (Zorunlu değil; varsa bazı adımlar kolaylaşır.)

**Terimler:** *Paylaşımlı hosting* = siten başka sitelerle aynı sunucuda, sen yalnızca kendi
klasörünü yönetirsin. *cPanel* = bu klasörü, veritabanını, e-postayı yönettiğin web paneli.

Hosting alınınca cevapları (şifreler hariç) `docs/sunucu.md` dosyasına yaz.

---

## 2. Alan adı ve DNS

**Terimler:** *Alan adı (domain)* = sitenin adresi (ör. `all4nature.org`). *DNS* = alan adını
sunucunun IP adresine bağlayan "telefon rehberi". *Name server* = bu rehberi tutan sunucu.

1. Alan adını **kurum adına** (1st DKMP) kaydettir; kişisel hesaba değil (10 yıl, kişi değişebilir).
2. **Otomatik yenilemeyi aç** ve fatura hatırlatmalarının kurumsal bir e-postaya gitmesini sağla.
3. Alan adını hosting firmasından aldıysan DNS zaten hazırdır. Başka yerden aldıysan, kayıt
   şirketinin panelinde name server'ları hosting firmasının verdiği adreslerle değiştir
   (ör. `ns1.firma.com`, `ns2.firma.com`).
4. Yayılması birkaç saat (en fazla 48 saat) sürebilir. Kontrol: tarayıcıda alan adını aç;
   hosting'in varsayılan sayfası görünüyorsa DNS tamam.
5. **www'li mi www'siz mi?** Birini seç (öneri: www'siz, `https://all4nature.org`). İkisi de çalışır;
   `config.php`'deki `base_url` seçtiğin adres olur. `docs/sunucu.md`'ye yaz.

---

## 3. SSL (HTTPS)

**Terim:** *SSL sertifikası* = tarayıcı ile sunucu arasındaki trafiği şifreler; adres çubuğunda kilit
işareti çıkar. Let's Encrypt ücretsizdir ve kendiliğinden yenilenir.

1. cPanel → **SSL/TLS Status** → alan adının (ve `www.` hâlinin) yanında yeşil kilit olmalı.
   Yoksa **Run AutoSSL** butonuna bas. DNS yeni yönlendirildiyse birkaç saat sonra tekrar dene.
2. Tarayıcıda `https://alanadin` aç; kilit işareti görünmeli.
3. HTTP → HTTPS yönlendirmesi (6. bölümde dosyalar yüklendikten sonra yapılır):
   cPanel → **Domains** → alan adının yanında **Force HTTPS Redirect** açık olsun.
   Bu seçenek yoksa: `public/.htaccess` (Düzen B'de `public_html/.htaccess`) içinde şu iki satırın
   başındaki `#` işaretini sil:
   ```
   # RewriteCond %{HTTPS} !=on
   # RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
   ```
4. **Cloudflare kullanılacaksa** SSL modu **Full (strict)** olmalı, "Flexible" OLMAMALI. Flexible'da
   sunucu isteği HTTPS olarak görmez ve admin girişi bozulur.

> SSL çalışmadan 8. bölüme (ilk admin) geçme.

---

## 4. PHP ayarları

1. cPanel → **MultiPHP Manager** → alan adını seç → **PHP 8.3** → Apply. (8.2'nin güvenlik desteği
   2026 sonunda bitiyor; Laragon'daki sürüm de 8.3.)
2. cPanel → **Select PHP Version** / **PHP Extensions** varsa: `pdo_mysql`, `mbstring`, `fileinfo`,
   `openssl` işaretli olsun.
3. Yükleme sınırları `public/.user.ini` dosyasında (20 MB PDF). Sunucu bu dosyayı okumazsa
   cPanel → **MultiPHP INI Editor** → alan adı → `upload_max_filesize = 20M`, `post_max_size = 64M`,
   `display_errors = Off`.

---

## 5. Veritabanını oluşturma

1. cPanel → **MySQL® Database Wizard**:
   - Veritabanı adı: `all4nature` → cPanel başına hesap adını ekler, ör. `kullanici_all4nature`.
   - Kullanıcı adı: `a4n` → ör. `kullanici_a4n`. Şifre: **Password Generator** ile üret (en az 20
     karakter), bir yere güvenle not et (yalnızca `config.php`'ye yazılacak).
   - Yetkiler: **ALL PRIVILEGES**.
2. cPanel → **phpMyAdmin** → soldan yeni veritabanını seç → **Import** sekmesi:
   1. `site/database/schema.sql` → Go. (Tablolar oluşur.)
   2. Aynı yerden `site/database/seed.sql` → Go. (5 merkez ve çevirileri.)
3. Kontrol: soldaki listede `centers` tablosuna tıkla → 5 satır görünmeli.

**`database/updates/` klasöründeki dosyalar yeni kurulumda ÇALIŞTIRILMAZ.** `schema.sql` ve
`seed.sql` hepsini zaten içerir (bulut testinde doğrulandı: temiz kurulumda panel "eksik güncelleme"
göstermiyor). Updates klasörü yalnızca daha önce kurulmuş bir veritabanını güncellemek içindir
(14. bölüm).

> Laragon'daki deneme verilerini (deneme başvuruları, deneme kullanıcıları) canlıya **taşıma**.
> Canlı veritabanı temiz başlar; içerik panelden girilir.

---

## 6. Dosyaları yükleme

### 6.1 Yüklenecek paketi hazırla (kendi bilgisayarında)
Git klasöründen, yalnızca depodaki dosyaları içeren temiz bir zip üretilir. Bu yöntem
`config.php`'yi, log dosyalarını ve yerel deneme yüklemelerini **pakete koymaz**.

Laragon Terminal'de (önce `git status` ile temiz olduğunu gör, sonra):
```
cd /d C:\laragon\www\all4nature-git
```
```
git status
```
```
git checkout main
```
```
git pull
```
```
git archive --format=zip -o C:\laragon\yedek\a4n-site.zip HEAD:site
```
Sonuç: `C:\laragon\yedek\a4n-site.zip`. İçinde `app/`, `database/`, `public/` ve bir `.htaccess` var.

### 6.2 Klasör düzenini seç

**Neden önemli:** İnternete yalnızca `public/` açık olmalı. `app/` (kod, ayarlar, loglar) ve
`database/` web'den ulaşılamayan bir yerde durmalı.

**Düzen A (önerilen) — belge kökü değiştirilebiliyorsa**
```
/home/KULLANICI/all4nature/app/
/home/KULLANICI/all4nature/database/
/home/KULLANICI/all4nature/public/      <- alan adının belge kökü
```
1. cPanel → **File Manager** → sağ üst **Settings** → **Show Hidden Files (dotfiles)** işaretle
   (`.htaccess` dosyalarını görmek için).
2. `/home/KULLANICI/` içinde `all4nature` klasörü oluştur, içine zip'i **Upload** et,
   sağ tık → **Extract**. Sonra zip'i sil.
3. cPanel → **Domains** → alan adı → **Manage** → Document Root: `all4nature/public` → Update.

**Düzen B — belge kökü `public_html` olarak sabitse**
```
/home/KULLANICI/app/
/home/KULLANICI/database/
/home/KULLANICI/public_html/            <- public/ klasörünün İÇERİĞİ buraya
```
1. File Manager'da gizli dosyaları göster (yukarıdaki gibi).
2. `public_html` içinde hosting'in koyduğu bir `.htaccess` varsa önce bilgisayarına indir (yedek).
   `index.html`, `default.html` gibi hoş geldin sayfaları varsa sil.
3. Zip'i `/home/KULLANICI/` içine yükle ve Extract et. `app/`, `database/`, `public/` ve `.htaccess`
   oluşur.
4. `/home/KULLANICI/.htaccess` dosyasını sil (yalnızca Laragon içindi).
5. `public/` klasörüne gir, tümünü seç (`.htaccess` ve `.user.ini` dahil) → **Move** →
   `/public_html` . Boş kalan `public/` klasörünü ve zip'i sil.
6. cPanel → **MultiPHP Manager**'da PHP sürümünü bir kez daha seçip Apply de (hosting'in kendi
   `.htaccess` satırları gerekiyorsa cPanel bunları geri ekler).

Bu düzen için kodda küçük bir düzeltme yapıldı (Aşama 6): yüklenen dosyalar ve CSS/JS artık
`public_html` içinde doğru aranıyor.

### 6.3 İzinler
File Manager'da varsayılanlar genelde doğrudur: klasörler `755`, dosyalar `644`.
`app/logs/` klasörüne PHP yazabilmeli (paylaşımlı hosting'de PHP senin kullanıcınla çalıştığı için
varsayılan yeterli). `public/uploads/news` ve `public/uploads/resources` da aynı.

> **Git ile yükleme (isteğe bağlı):** cPanel'de **Git™ Version Control** varsa depo doğrudan
> çekilebilir. Depo özel (private) olduğu için bunun için GitHub'da salt okunur bir "deploy key"
> gerekir; ilk yayında zip yöntemi daha basittir.

---

## 7. config.php (canlı ayarlar)

1. File Manager → `app/` klasörü → `config.example.php` sağ tık → **Copy** → ad: `config.php`.
2. `config.php` sağ tık → **Edit**. Değiştirilecek satırlar:

| Ayar | Canlı değer | Not |
|---|---|---|
| `'env'` | `'production'` | Öyle kalsın. Hatalar ekrana değil `app/logs/app.log`'a yazılır |
| `'base_url'` | `'https://alanadin'` | Sonunda `/` yok. www kararınla aynı. E-postalardaki ve QR kodlarındaki linkler buna göre oluşur |
| `'timezone'` | `'Europe/Istanbul'` | Değiştirme |
| `'app_key'` | **yeni** rastgele metin | Laragon'dakinden FARKLI olmalı (aşağıya bak) |
| `'db'` → `host` | `'localhost'` | cPanel'de genelde localhost |
| `'db'` → `name`, `user`, `pass` | 5. bölümde oluşturduklarının **tam adı** (`kullanici_all4nature` gibi) | |
| `'mail'` | 9. bölüm | İlk başta `'log'` kalabilir |
| `'analytics_id'` | Boş bırak | 12. bölümde doldurulur |
| `'social'` | Hesaplar açılınca | Boşsa footer'da görünmez |
| `'purge_keep_days'` | `150` | Değiştirme |
| `'archive_until'` | `'2033-12-31'` | JTS'den kesin süre gelince güncelle |

**app_key üretmek** (Laragon Terminal'de, ekranda görünür; yanında kimse olmasın):
```
php -r "echo bin2hex(random_bytes(24));"
```
Çıkan 48 karakterlik metni `'app_key' => '...'` içine yapıştır. Bu anahtar ilk admin hesabı açılırken
sorulur; bir şifre yöneticisinde sakla.

3. Kaydet. `config.php` sağ tık → **Change Permissions** → `600` (yalnızca sen okuyabilirsin).
   Site "Configuration missing" veya boş sayfa verirse `640` dene.
4. Kontrol: `https://alanadin` aç. Ana sayfa görünmeli. Hata varsa `app/logs/app.log` dosyasına bak.

---

## 8. İlk yönetici ve kullanıcılar

> Önce: adres çubuğunda kilit (HTTPS) olduğunu doğrula.

1. `https://alanadin/admin` → hiç hesap olmadığı için **Create the first administrator** sayfası açılır.
2. **Setup key**: `config.php`'deki `app_key`.
3. Kullanıcı adı, **kurumsal** e-posta, en az 10 karakterlik güçlü şifre.
4. Hesap açılınca kurulum sayfası **kendiliğinden kapanır** (bir daha açılamaz; siteyi ilk bulan
   yabancı admin olamaz). Silinecek veya kilitlenecek ayrı bir kurulum dosyası yok.
5. **Varsayılan şifre yok:** `seed.sql` hiç kullanıcı oluşturmaz. Laragon'daki hesapları canlıya
   taşımadığın için yerel şifreler canlıda geçersizdir.
6. **Users → New user** ile her merkez için editör aç (rol: Centre editor + merkezi). Şifreyi
   kişiye telefonla/yüz yüze ilet, e-postayla değil; ilk girişte **Change password** ile
   değiştirmesini iste.
7. **Şifremi unuttum** testi: çıkış yap → login sayfasında "Forgot password" → e-posta gelmeli
   (9. bölümden sonra).

---

## 9. E-posta

**Terimler:** *SMTP* = e-posta gönderme sunucusu. *SPF, DKIM, DMARC* = alan adının DNS'ine eklenen
kayıtlar; "bu e-postayı gerçekten bu alan adı gönderdi" kanıtı. Bunlar olmazsa e-postalar spam'e düşer.

### 9.1 Gönderen adres
Önerilen: hosting'de alan adıyla bir posta kutusu: `noreply@alanadin` (ya da `basvuru@alanadin`).
cPanel → **Email Accounts** → Create → güçlü şifre.

> Bakanlığın kendi posta sunucusu (`@tarimorman.gov.tr`) kullanılmak istenirse SMTP bilgisini ve
> izni bilgi işlem biriminden almak gerekir; gönderen adres de o alan adından olur. Daha uzun bir
> süreç olduğu için ilk yayında hosting posta kutusu önerilir.

### 9.2 config.php
```php
'mail' => [
    'mode'      => 'smtp',
    'host'      => 'mail.alanadin',      // cPanel → Email Accounts → Connect Devices'ta yazar
    'port'      => 465,                  // 465 (SSL) veya 587 (STARTTLS); Connect Devices'ta yazar
    'user'      => 'noreply@alanadin',
    'pass'      => 'POSTA-KUTUSU-SIFRESI',
    'from'      => 'noreply@alanadin',   // sitenin alan adından olmalı
    'from_name' => 'All4Nature',
],
```

### 9.3 SPF, DKIM, DMARC
1. cPanel → **Email Deliverability** → alan adı → SPF ve DKIM "Valid" değilse **Repair** / **Install**.
2. DNS başka yerdeyse (ör. Cloudflare), bu sayfanın gösterdiği kayıtları oraya elle ekle.
3. DMARC (cPanel → **Zone Editor** → Add Record → TXT):
   - Ad: `_dmarc.alanadin`
   - Değer: `v=DMARC1; p=none; rua=mailto:KURUMSAL-ADRES`
   - Birkaç hafta sorun yoksa `p=quarantine` yapılabilir.

### 9.4 Test
1. Sitede **Visit** formundan kendi e-postanla bir başvuru yap.
2. Beklenen: (a) sana onay e-postası (seçtiğin dilde), (b) site yöneticisine ve o merkezin editörüne
   "yeni başvuru var" bildirimi — **kişisel veri içermemeli**, yalnızca panel linki.
3. Panelde başvuruyu **Confirmed** yap → başvurana onay durum e-postası gitmeli.
4. Gmail'de e-postayı aç → ⋮ → **Show original** → SPF, DKIM, DMARC: **PASS** olmalı.
5. Gelmezse: `app/logs/app.log` → "Mail" satırları. En sık neden: yanlış port/şifre veya `from`
   adresinin alan adıyla uyuşmaması.
6. Deneme başvurusunu panelden sil.

> Canlıda `'mode' => 'log'` bırakma: e-postalar gönderilmez ve `mail.log` kişisel veri biriktirir.

---

## 10. Cron (otomatik silme)

**Terim:** *Cron* = sunucunun belirli zamanlarda kendiliğinden çalıştırdığı komut.

Sitenin ihtiyaç duyduğu **tek** cron: ayda bir kişisel veri silme (`app/tools/purge.php`).
Ziyaretçi sayacının eski günlük kodları ve süresi dolmuş şifre sıfırlama linkleri de bu betikle
temizlenir; başka cron gerekmez.

Komutlardaki yol düzene göre:
- Düzen A: `/home/KULLANICI/all4nature/app/tools/purge.php`
- Düzen B: `/home/KULLANICI/app/tools/purge.php`

PHP yolu: firmanın verdiği (1. bölüm, soru 2). Aşağıda `/usr/local/bin/php` yazıyor; farklıysa onu kullan.

### 10.1 Önce deneme (hiçbir şey silmez)
1. cPanel → **Cron Jobs** → **Cron Email**: kurumsal adresini yaz (cron çıktısı buraya gelir).
2. **Add New Cron Job**: birkaç dakika sonrası için tek seferlik saat seç (ör. şu an 14:20 ise
   Minute `25`, Hour `14`, Day `*`, Month `*`, Weekday `*`). Komut:
   ```
   /usr/local/bin/php /home/KULLANICI/all4nature/app/tools/purge.php
   ```
3. Birkaç dakika içinde gelen e-postada `DRY RUN (nothing deleted)` yazmalı.
   "Could not open input file" → yol yanlış. "Parse error" veya çok eski sürüm → PHP yolu yanlış.

### 10.2 Gerçek, aylık görev
Deneme cron'unu **Edit** et:
- Minute `0`, Hour `3`, Day `1`, Month `*`, Weekday `*` (her ayın 1'i, 03:00)
- Komut (sonunda `--run`):
  ```
  /usr/local/bin/php /home/KULLANICI/all4nature/app/tools/purge.php --run
  ```
Her ay e-postada `PURGE DONE.` görürsün. Panelde **Data retention** sayfası son çalışmayı gösterir;
180 gün çalışmazsa panoda sarı uyarı çıkar.

---

## 11. Yedekleme

**Neyin yedeği:** (1) veritabanı, (2) yüklenen dosyalar (`public/uploads/` veya
`public_html/uploads/`), (3) `config.php` (kod GitHub'da zaten var).

| Ne zaman | Ne | Nasıl |
|---|---|---|
| Her gün (otomatik) | Hosting'in kendi yedeği | Firma yapar; süresi **6 aydan kısa** olmalı |
| Ayda bir | Veritabanı + uploads | cPanel → **Backup** → "Download a MySQL Database Backup" ve "Download a Home Directory Backup" (veya **JetBackup** varsa oradan) |
| Her güncellemeden önce | Veritabanı | phpMyAdmin → **Export** → Quick → SQL |

**Kişisel veri kuralı (KVKK):** Yedeklerde de başvuranların bilgileri vardır. Silinen bir verinin
eski yedekte yıllarca kalmaması için **6 aydan eski yedekleri sil**. Yedekleri kişisel bilgisayara
değil, kurumun erişimi kısıtlı bir klasörüne koy. `config.php` yedeğinde şifreler var; aynı özen.

**Geri yükleme denemesi:** Yılda bir kez bir yedeği Laragon'a yükleyip açılıyor mu bak. Hiç
denenmemiş yedek, yedek sayılmaz.

---

## 12. Google Analytics

Zorunlu değil; site onsuz da çalışır (footer'daki ziyaretçi sayacı sitenin kendisinde).

1. https://analytics.google.com → kurumsal bir Google hesabıyla **property** (mülk) oluştur →
   Web veri akışı → adres `https://alanadin`.
2. **Ölçüm kimliği** (`G-XXXXXXXXXX`) kopyala → `config.php` → `'analytics_id' => 'G-...'`.
3. GA → Admin → **Data retention** → **2 months** (en kısa). Google signals: **kapalı**.
4. Test: siteyi gizli pencerede aç → çerez bandında **Accept** → GA → **Realtime**'da 1 kullanıcı.
   **Reject** dersen görünmemeli.
5. Kimlik yanlış yazılırsa (G- ile başlamazsa) GA hiç yüklenmez; site bozulmaz.

---

## 13. Yayın sonrası kontrol listesi

Her maddeyi işaretle; sorun çıkarsa `app/logs/app.log`'a bak.

**Güvenlik**
- [ ] `http://alanadin` → kendiliğinden `https://`'ye gidiyor.
- [ ] https://securityheaders.com → adresi gir → **A** veya üstü beklenir.
- [ ] https://www.ssllabs.com/ssltest → **A** veya üstü beklenir.
- [ ] Şu adresler **403 / 404** veriyor (açılmamalı): `/app/config.php`, `/database/schema.sql`,
      `/.htaccess`, `/uploads/` (klasör listesi görünmemeli).
- [ ] `/admin` sitede hiçbir menüde linkli değil; arama motoru için noindex.
- [ ] 5 kez yanlış şifre → 2 dakika kilit.
- [ ] Ana sayfanın kaynağında (Ctrl+U) hata mesajı yok.

**Formlar ve e-posta**
- [ ] Etkinlik başvurusu (Apply now) ve Visit formu çalışıyor; eksik alanda kırmızı uyarı.
- [ ] Onay e-postası, bildirim e-postası, Confirmed/Cancelled durum e-postası geliyor (9.4).
- [ ] Şifremi unuttum e-postası geliyor.
- [ ] Panelden bir haber görseli (JPG) ve bir Resources PDF'i yüklenip sitede açılıyor.

**Görünüm**
- [ ] 5 dil: üst menüden en, tr, bg, ro, ka; boş metin yok.
- [ ] Koyu mod (ay/güneş düğmesi) ve telefonun koyu modu.
- [ ] Gerçek telefonda (Android + iPhone): menü, takvim, form, footer.
- [ ] Safari ve Firefox'ta bir tur.
- [ ] Sol üstte Program logosu (BLACK SEA AND LOGO), footer'da fon cümlesi + disclaimer + 6 ortak logosu.
- [ ] Merkez sayfalarındaki Google Maps linkleri doğru yere gidiyor.
- [ ] QR kod adresleri (`/r/<id>`) `https://alanadin/r/...` ile başlıyor.

**İşletim**
- [ ] Cron deneme e-postası geldi, aylık `--run` kuruldu (10. bölüm).
- [ ] İlk yedek indirildi (11. bölüm).
- [ ] Panoda sarı "eksik veritabanı güncellemesi" kutusu yok.
- [ ] Laragon'daki deneme verisi canlıda yok; tüm deneme başvuruları silindi.
- [ ] `docs/sunucu.md` dolduruldu (şifreler hariç).

---

## 14. Sonraki güncellemeler

Kodda değişiklik olduğunda (yeni PR merge edildiğinde):

1. **Önce yedek:** phpMyAdmin → Export (veritabanı) + `config.php`'nin bir kopyası.
2. 6.1'deki gibi yeni zip üret (`git pull` sonrası `git archive ...`).
3. Zip'i sunucuya yükle ve kurulumdaki **aynı yere** Extract et, "üzerine yaz" de.
   (Düzen B'de `public/` içeriğini yine `public_html`'e taşı.)
   `config.php`, yüklenen dosyalar ve loglar zip'te olmadığı için silinmez.
4. **Veritabanı güncellemesi varsa** (PR açıklamasında yazar; panoda sarı kutu da çıkar):
   phpMyAdmin → Import → `database/updates/` içindeki ilgili dosya. Her dosya **bir kez**.
   Sarı kutudaki `mysql -u root ...` komutu Laragon içindir; sunucuda aynı dosyayı phpMyAdmin'den
   içe aktar.
5. Siteyi aç, 13. bölümden ilgili maddeleri kontrol et.

---

## 15. Geri alma

Bir güncelleme siteyi bozduysa:

1. **Kod:** önceki çalışan sürümün zip'ini üret ve yükle. Laragon Terminal'de, son çalışan
   commit'in kodunu (GitHub'da "Commits" sayfasından, ör. `e6a0d32`) kullan:
   ```
   git archive --format=zip -o C:\laragon\yedek\a4n-onceki.zip e6a0d32:site
   ```
   Bu zip'i 14. bölümdeki gibi yükle. **Uyarı:** sunucudaki kod dosyalarının üzerine yazar
   (`config.php`, uploads ve loglara dokunmaz).
2. **Veritabanı** (yalnızca güncelleme veritabanını değiştirdiyse ve sorun oradaysa):
   phpMyAdmin → veritabanını seç → tüm tabloları seç → **Drop** → **Import** → güncellemeden önce
   aldığın SQL yedeği. **Uyarı:** yedekten sonra gelen başvurular kaybolur; önce o anki hâlin de
   ayrı bir Export'unu al.
3. Siteyi tamamen kapatmak gerekirse (ör. güvenlik sorunu): `public_html/index.php` (Düzen A'da
   `public/index.php`) dosyasının adını `index.php.off` yap; site açılmaz (hata sayfası verir), veriler
   yerinde kalır. Geri açmak için adını düzelt.

---

## 16. 10 yıllık yükümlülük

Başvuru formunda (BSB00963, s.81) LP **en az 10 yıl** barındırma ve alan adı yönetimini taahhüt etti.
Bunun için:
- Hosting ve alan adı **kurum adına** ve **otomatik yenilemeli**; faturalar kurumsal adrese.
- cPanel, alan adı, SMTP, GitHub ve Google Analytics erişimleri en az **iki kişide** olsun
  (biri ayrılırsa site sahipsiz kalmasın). Şifreler kurumun şifre yöneticisinde.
- **Yılda bir** kontrol: SSL yenileniyor mu, cron e-postaları geliyor mu, yedek geri yükleniyor mu,
  PHP sürümü hâlâ destekleniyor mu (her PHP sürümü yaklaşık 4 yıl desteklenir; firmanın sunduğu
  yeni sürüme geçmeden önce Laragon'da aynı sürümle dene).
- Hosting firması değişirse: bu rehberi baştan uygula, veritabanını Export/Import ile taşı,
  `uploads/` klasörünü kopyala; adresler (`/r/<id>` dahil) değişmez.
