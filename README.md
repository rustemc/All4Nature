# All4Nature web sitesi

All4Nature (BSB00963, Interreg NEXT Black Sea Basin) projesinin tanıtım sitesi ve
etkinlik/rezervasyon sistemi.

- Proje kuralları: [CLAUDE.md](CLAUDE.md)
- Belgeler: [docs/](docs/) — veritabanı ve klasör planı: [docs/plan-veritabani-ve-klasorler.md](docs/plan-veritabani-ve-klasorler.md)
- Kod: [site/](site/)

> Bu dosya aşama aşama büyüyecek. Şu an: **Aşama 1** (iskelet, çok dil, statik sayfalar).
> cPanel'e yükleme, HTTPS, ilk admin ve yedek alma bölümleri ilgili aşamalarda eklenecek.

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
3. Laragon'u aç, **Start All** butonuna bas. Apache ve MySQL yeşil yanmalı.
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
3. Laragon'da **Stop**, sonra **Start All** yap (Laragon yeni klasörü görsün).
   Laragon `site\public` klasörünü otomatik olarak sitenin kökü yapar.

### 3. Veritabanını oluştur
1. Laragon'da **Database** butonuna bas → HeidiSQL açılır → **Open** (kullanıcı
   `root`, şifre boş).
2. Soldaki bağlantı adına sağ tıkla → **Create new** → **Database**.
   Ad: `all4nature`, Collation: `utf8mb4_unicode_ci` → OK.
3. Soldan `all4nature` veritabanını seç.
4. **File → Run SQL file...** → `site\database\schema.sql` dosyasını seç (tabloları kurar).
5. Aynı şekilde `site\database\seed.sql` dosyasını çalıştır (5 merkez ve etkinlik türleri).

### 4. Ayar dosyasını oluştur
1. `site\app\config.example.php` dosyasını kopyala, aynı klasöre **config.php** adıyla yapıştır.
2. Laragon'da şifre boş olduğu için içinde değiştirmen gereken bir şey yok.
   (`config.php` depoya hiçbir zaman girmez; canlı sunucunun şifreleri burada duracak.)

### 5. Siteyi aç
Tarayıcıda **http://all4nature.test** adresine git.

---

## Klasörler (kısa)
| Klasör | Ne var |
|---|---|
| `site/public/` | İnternete açık tek klasör: `index.php`, CSS/JS, logo, fontlar, Bootstrap |
| `site/app/` | İnternete kapalı kod: ayarlar, sayfalar, şablonlar, dil dosyaları, loglar |
| `site/app/lang/` | Metinler. `en.php` ana dil; diğerleri boşsa İngilizce gösterilir |
| `site/database/` | Veritabanı kurulum dosyaları |

## Çevirisi eksik metinlerin listesi
Laragon'da **Terminal** butonuna bas, sonra:
```
cd C:\laragon\www\all4nature
php app\tools\missing_translations.php tr
```
`tr` yerine `bg`, `ro`, `ka` yazabilirsin; boş bırakırsan hepsini listeler.
Çeviriyi ilgili `app\lang\xx.php` dosyasına `'anahtar' => 'çeviri',` satırı olarak eklersin.
