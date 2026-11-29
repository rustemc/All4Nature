# CLAUDE.md — All4Nature web sitesi

> Bu dosya projenin kalıcı hafızasıdır. Claude Code her oturumda bunu okur.
> Bir karar değişirse BURAYI güncelle; eskimiş bir CLAUDE.md, hiç olmamasından kötüdür.

## Bu proje nedir
T.C. Tarım ve Orman Bakanlığı Doğa Koruma ve Milli Parklar Genel Müdürlüğü
1. Bölge Müdürlüğü (Lead Partner) tarafından yürütülen All4Nature (BSB00963,
Interreg NEXT Black Sea Basin) projesi için tanıtım sitesi ve
başvuru sistemi. İki parçadan oluşur:
1. Çok dilli tanıtım sayfaları (bkz. docs/site-haritasi.md)
2. Etkinlik takvimi + başvuru / ziyaret randevusu sistemi + rollere göre
   şifreyle girilen yönetim paneli

Site proje bittikten sonra da (10 yıl) merkezlerin rezervasyon sistemi
olarak çalışacak. Etkinlikler, haberler, kapalı günler koda yazılmaz;
adminler panelden girer.

Site yaklaşık 10 yıl yaşayacak ve bakımını tek kişi (ben) yapacak.
Bu yüzden sade, bağımlılığı az ve anlaşılır kod istiyorum.

## Sahibi kim
Üniversite 1. sınıf öğrencisiyim. C diline yeni başladım; HTML, CSS, PHP ve
SQL bilgim yok. Kodun "akıllı" olmasından çok ANLAŞILIR olması önemli.
Yeni bir terim kullandığında parantez içinde tek cümleyle açıkla.

## Teknoloji (sabit — alternatif önerme)
- PHP 8.2 hedefli; kod PHP 8.1 - 8.4 arasında çalışsın, tek bir sürüme özel
  yeni sözdizimi kullanma
- MySQL / MariaDB
- Veritabanı erişimi: YALNIZCA PDO + prepared statement
- Framework yok (Laravel, Symfony vb.), CMS yok (WordPress vb.)
- Composer yok. Tek istisna: e-posta için PHPMailer, elle indirilip
  lib/PHPMailer/ klasörüne konacak ve require ile çağrılacak
- Bootstrap 5.3.x — dosyalar projeye indirilecek, CDN'den çekilmeyecek
- Vanilla JS; JS framework ve build adımı (npm/webpack) yok
- Hedef ortam: cPanel'li paylaşımlı hosting. Root yetkim, SSH'ım yok
- Geliştirme ortamı: Windows + Laragon (localhost)

## E-posta
- Gönderim PHP'nin mail() fonksiyonu ile DEĞİL, SMTP üzerinden PHPMailer ile
- SMTP bilgileri yalnızca config.php içinde; sağlayıcı değişince sadece o
  dosya değişecek, kod değişmeyecek
- GELİŞTİRME ORTAMINDA mail gönderme: config'te MAIL_MODE=log olunca
  logs/mail.log dosyasına yaz, gerçek gönderim yapma
- Yöneticiye giden bildirim e-postasında kişisel veri OLMAZ; sadece
  "yeni başvuru var" + panel linki. Bildirim hem başvurulan merkezin
  editörüne hem Lead Partner site yöneticisine gider.
- Başvuran e-posta girdiyse kendisine HTML onay (confirmation) e-postası
  gider: başvurunun alındığı, etkinlik/merkez, tarih, iletişim bilgisi.

## Değişmez güvenlik kuralları
- SQL metninin içinde asla değişken birleştirme (string concat) olmaz
- Şifreler password_hash() ile saklanır, password_verify() ile doğrulanır
- Her formda CSRF token
- Ekrana basılan her kullanıcı verisi htmlspecialchars() ile kaçırılır
- Oturum: giriş sonrası session_regenerate_id(), cookie HttpOnly +
  SameSite=Strict, canlıda Secure
- Admin girişinde hatalı deneme sınırı (5 hata = 2 dk bekleme)
- Yönetim paneli varsayılan olarak İngilizce; üst çubuktaki dil düğmesiyle tr/bg/ro/ka seçilebilir.
  Seçim yalnızca o tarayıcının oturumunda tutulur (hesaba/veritabanına yazılmaz). Metinler
  lang/admin.php (İngilizce) + lang/admin_tr|bg|ro|ka.php; yeni panel metni 5 dosyaya birden eklenir
- Sunucu tarafı doğrulama zorunlu; HTML required / JS'e güvenilmez
- Form spam'i: gizli honeypot alanı + IP başına hız sınırı.
  Cloudflare Turnstile sonradan eklenebilir olacak şekilde hazırlanır
- Gizli bilgiler yalnızca config.php'de; config.php .gitignore'da,
  depoda config.example.php durur
- Hata mesajları kullanıcıya teknik detay göstermez, detay log'a yazılır
- logs/ klasörü web'den erişilemez (.htaccess)
- Ziyaretçi formlarında dosya yükleme YOK; formda dosya alanı olmayacak
- Yalnızca giriş yapmış editör/admin dosya yükleyebilir: Resources için PDF,
  haber görseli için JPG/PNG. Dosya türü sunucuda içerikten kontrol edilir,
  boyut sınırı var, dosya adı sistem tarafından yeniden verilir, yüklenen
  klasörde PHP çalıştırılamaz (.htaccess)
- Yönetim paneli aynı alan adında /admin altında; sitede linki yok, noindex
- QR kodların gideceği adresler (ana sayfa, Resources, materyaller) 10 yıl
  değişmeyecek kalıcı URL'ler olmalı (ör. /r/12)
- Merkez konumları gömülü harita değil, tıklanabilir Google Maps linki
  (ek çerez yok)

## Roller (yönetim paneli)
- Site yöneticisi (Lead Partner): tüm merkezler, tüm başvurular, kullanıcı
  hesapları ve roller, tüm içerik.
- Merkez editörü (her merkezin kendi çalışanı): YALNIZCA kendi merkezinin
  etkinlikleri, takvimi, kapalı günleri, başvuruları, haberleri ve
  materyalleri (Resources). Başka
  merkezin verisini göremez. Bu kontrol her sorguda sunucu tarafında yapılır.

## Kişisel veri (KVKK)
- En az veri toplama ilkesi: TC kimlik no, doğum tarihi, adres sorulmaz
- Formda programın resmî kişisel veri / rıza metni (docs/kvkk.md, birebir)
  + aydınlatma metni linki + açık rıza onay kutusu; onay tarihi
  veritabanına kaydedilir
- Veritabanında kayıt tarihi tutulur; panelden tek tek ve toplu silme olur
- Formu yalnızca yetişkin veya kurum (okul) doldurur; çocuklardan yalnızca
  katılımcı sayısı alınır
- Saklama: etkinlik/ziyaret tarihi geçip veri kullanılmaz olunca silme
  geri sayımı başlar; 6 ayda bir periyodik silme; silme logları (kişisel
  veri içermez) 3 yıl; silme talepleri 30 gün içinde. Ayrıntı: docs/kvkk.md
- Google Analytics yalnızca çerez bandında "Accept" denirse yüklenir.
  Footer'daki "Total visitors" sayacı sitenin kendi veritabanından,
  çerezsiz ve IP saklamadan sayılır.

## Kod düzeni
- Değişken ve fonksiyon isimleri İngilizce; yorumlar Türkçe
- Kullanıcıya görünen metinler koda gömülmez, lang/ dosyalarından gelir
- Her dosyanın başında 2-3 satır "bu dosya ne yapar" açıklaması
- Güvenlikle ilgili satırların yanına neden orada olduğunu yazan yorum
- Tekrar eden kod yok: header, footer ve veritabanı bağlantısı tek yerde,
  include ile çağrılır
- Mobil uyumlu; temel erişilebilirlik (label, kontrast, odak görünürlüğü)

## Diller
en (varsayılan/ana dil), tr, bg, ro, ka — lang/en.php, lang/tr.php,
lang/bg.php, lang/ro.php, lang/ka.php
Dil seçimi ?lang= ile yapılır, oturumda hatırlanır, geçersiz değer
varsayılan dile (en) düşer. Eksik çeviri varsa İngilizceye düşer, boş görünmez.
Arayüz çevirilerini (tr, bg, ro, ka) Claude yapar (Rüstem'in kararı, 2026-11-29);
ortakların ana dili konuşan çalışanları docs/ceviri-kontrol.md listesiyle kontrol eder.
Resmî metinlerin (fon ibaresi, disclaimer, programın rıza metni) programın resmî
çevirisi varsa o kullanılır; yoksa Claude çevirir ve "Claude çevirisi" diye işaretlenir.
Panelden girilen içerik (haber, etkinlik): İngilizce ZORUNLU, editörün
kendi dili isteğe bağlı. İngilizce sitede tüm içerik görünür; yerel dil
versiyonu yoksa o dilin sitesinde İngilizcesi gösterilir.

## Görünürlük (Interreg) kuralları
- Sol üstte BLACK SEA AND LOGO.jpeg (Program logosu | All4Nature) aynen.
  All4Nature logosu tek başına ve Program logosunun üstünde kullanılmaz.
- Footer: funding statement + programme disclaimer (metinler docs/icerik-tr.md)
- Ayrıntı: docs/icerik-tr.md "Zorunlu yasal / fon beyanları"

## Çalışma şekli
- Aşama aşama ilerle; her aşama sonunda DUR, Türkçe özetle, nasıl test
  edeceğimi söyle
- Her şeyi tek seferde yazma
- Mimariyi etkileyen bir karar alacaksan önce bana sor
- Aldığımız kararları docs/kararlar.md dosyasına ekle
- Bir şeyi neden o şekilde yaptığını kısaca açıkla, özellikle güvenlikte

## Proje dosyaları
- docs/00-claude-code-ilk-mesaj.md — projeyi başlatan ilk talimat
- docs/icerik-tr.md — site metinleri (ana kaynak; metinler İngilizce)
- docs/eksikler.md — kaynaklarda bulunamayan bilgiler ve açık sorular
- docs/referans/ — beğenilen arayüz örnekleri (kopyalanmayacak)
- docs/kurslar.md — etkinlik türleri, merkezler, takvim/rezervasyon gereksinimleri
- docs/site-haritasi.md — sayfa yapısı ve admin paneli taslağı
- docs/sunucu.md — hosting ve ortam bilgileri
- docs/kvkk.md — kişisel veri kararları ve metin iskeleti
- docs/kararlar.md — alınan teknik kararların kaydı
