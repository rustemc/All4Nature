# Teknik karar kaydı

> Her önemli karar buraya tek satırla yazılır. Amaç: 1 yıl sonra
> "bunu neden böyle yapmışız?" sorusuna cevap verebilmek.
> Format: TARİH — KARAR — GEREKÇE

2026-11-28 — Framework ve CMS kullanılmayacak, düz PHP + MySQL — 10 yıl
  boyunca tek kişi bakacak; güncellenmeyen CMS/eklenti en büyük güvenlik riski

2026-11-28 — Veritabanı erişimi yalnızca PDO + prepared statement — SQL
  injection riskini tamamen ortadan kaldırmak için

2026-11-28 — Bootstrap CDN'den değil, dosyalar projede yerel tutulacak —
  CDN kapanırsa veya erişilemezse site bozulmasın

2026-11-28 — Composer kullanılmayacak; tek istisna elle indirilen PHPMailer —
  paylaşımlı hostingte bağımlılık yönetimi dert, PHPMailer tek klasör

2026-11-28 — E-posta mail() ile değil SMTP ile gönderilecek — mail() ile
  gönderilen iletiler büyük oranda spam'e düşüyor, hata geri bildirimi yok

2026-11-28 — Başvurular yöneticiye e-postayla DEĞİL, veritabanına kaydedilip
  panelden okunacak — arama/filtreleme, saklama süresi yönetimi ve KVKK
  açısından doğru olan bu

2026-11-28 — Formda dosya yükleme olmayacak — en sık istismar edilen açık
  türü; projenin ihtiyacı yok

(buradan sonrasını Claude Code ve ben ekleyeceğiz)

2026-11-28 — Sitenin ana dili İngilizce; Türkçe, Bulgarca, Romence ve Gürcüce
  çeviriler site içi dil seçimiyle sonra eklenecek — proje ve ortakların ortak
  dili İngilizce, resmî metinler İngilizce

2026-11-28 — Etkinlikler, başvuru tarihleri ve kapalı günler koda sabit
  yazılmayacak; adminler site içindeki takvimden girecek. Etkinlik başvurusu
  ve etkinliksiz "merkez ziyaret randevusu" olacak. Rol sistemi: site
  yöneticisi + her merkezin kendi editörü — site 10
  yıl yaşayacak ve proje bittikten sonra da merkezlerin rezervasyon sistemi
  olarak kullanılacak

2026-11-28 — Duyurular admin panelinden sınırsız sayıda eklenebilecek
  (tarih, başlık, metin, isteğe bağlı görsel ve link) — teknik bilgi
  gerektirmeden güncellenebilmesi için

2026-11-28 — İçerik (haber, etkinlik) her dil için ayrı girilir; editör
  İngilizce (zorunlu) ve kendi dilinde (isteğe bağlı) girer; İngilizce
  sitede tüm içerik görünür, yerel dil versiyonu yoksa o dilin sitesinde
  İngilizcesi gösterilir — her ülkenin merkezi kendi kitlesine kendi dilinde
  ulaşabilsin

2026-11-28 — Başvuru bildirimi hem ilgili merkezin editörüne hem Lead
  Partner yöneticisine gider (kişisel veri içermez); başvurana e-posta
  girdiyse HTML onay e-postası gider — merkez ve LP başvurudan haberdar olsun,
  başvuran başvurusunun alındığını bilsin

2026-11-28 — Kişisel veriler etkinlik/ziyaret tarihi geçip kullanılmaz
  hale gelince 6 ayda bir periyodik olarak silinir; silme logları 3 yıl,
  silme talepleri 30 gün içinde — KVKK imha yönetmeliği ve GDPR saklama
  sınırlaması ilkesi

2026-11-28 — Google Analytics kullanılacak, yalnızca çerez bandında "Kabul
  et" denirse yüklenecek; footer'daki "Total visitors" sayacı sitenin kendi
  veritabanından, çerezsiz sayılacak (Rüstem onayladı) — program sayaç
  istiyor; GDPR onaysız analiz çerezine izin vermiyor

2026-11-28 — docs dosyaları şu kaynaklardan dolduruldu: BSB00963_V2.0.pdf,
  4.jpg.jpeg, BLACK SEA AND LOGO.jpeg, Visual_Identity_Manual_NEXT_BSB_REV_1.pdf

2026-11-28 — Site sayfa yapısı taslağı docs/site-haritasi.md'de; kod
  öncesi soru/şema adımında kesinleşecek — veritabanı tabloları sayfa
  yapısına bağlı

2026-11-28 — Yönetim paneli aynı alan adında /admin altında, sitede linki
  yok — paylaşımlı hostingte en basit yol; güvenlik giriş, hız sınırı ve
  HTTPS ile sağlanır

2026-11-28 — Editör/admin dosya yükleyebilir (Resources PDF, haber görseli);
  ziyaretçi formlarında dosya yükleme yine yok. Bir materyal tek kayıt +
  dil başına dosya — her merkez kendi dilinde ve İngilizce materyal
  paylaşabilsin

2026-11-28 — Merkez konumları gömülü harita değil, tıklanabilir Google Maps
  linki — sayfa hafif kalır, ek çerez yok, telefonda harita uygulaması açılır

2026-11-28 — Admin girişinde 5 hatalı deneme = 2 dk bekleme (15 dk yerine);
  panel yalnızca İngilizce — /admin linki sitede yok, sık kilitlenme
  gereksiz; ortakların ortak dili İngilizce

2026-11-28 — Programın kişisel veri / rıza metni sitedeki başvuru formunda
  onay kutusunun yanında gösterilecek (İngilizce resmî metin + diller) —
  başvurular bu siteden alınıyor, program metni zorunlu

2026-11-28 — Veritabanı şeması ve klasör planı onaylandı
  (docs/plan-veritabani-ve-klasorler.md): kod site/ altında; public/ internete
  açık, app/ kapalı — şifreler ve loglar .htaccess bozulsa bile web'den açılamasın

2026-11-28 — Başvurular rezervasyon gibi işler: kontenjan varsa anında geçerli,
  dolunca otomatik kapanır ve "Full" görünür; kontenjanlar panelden değişir.
  Merkez ziyaretleri haftalık saat dilimleriyle, her dilimin kendi kişi sınırı
  var — limitler 10 yılda değişebilir, gün/saat bazında ayarlanabilmeli (Rüstem)

2026-11-28 — Etkinlik türleri panelden eklenir; başlangıçta Camp, Day, Info Day.
  Joint International Nature Camp başlangıç listesinde yok (Rüstem)

2026-11-28 — Periyodik silme: cron varsa cron, yoksa panelde uyarı + tek tuş
  — paylaşımlı hostingte cron olmayabilir

2026-11-28 — Temiz adresler (/about, /centers/mtirala, /r/12) .htaccess ile —
  QR kodlar için kısa ve kalıcı adres gerekiyor

2026-11-28 — Yazı tipleri (Open Sans, Montserrat) ve Bootstrap 5.3.9 projede
  yerel; Google Fonts kullanılmıyor — dış servise bağımlılık ve ek çerez yok

2026-11-28 — Renkler: koyu yeşil #2F4A45 (broşür), açık yeşil #8CC63F (logo),
  mavi #2C4C97 (program logosu) — Rüstem'in gönderdiği broşür ve logodan

2026-11-28 — Kod GitHub'da özel depo rustemc/all4nature'da; her onaylanan
  aşama kaydedilir. config.php ve kaynaklar/ depoya girmez

2026-11-28 — Tasarım yenilendi (Rüstem "yavan" buldu): ana sayfanın merkezinde
  gerçek kıyı çizgili Karadeniz haritası ve beş merkez iğnesi; iç sayfalarda
  orman yeşili başlık bandı. Harita verisi Natural Earth (kamu malı), dosya
  olarak sitede duruyor, dış servis yok — projenin konusu Karadeniz havzası
2026-11-28 — Logo JPEG'in beyaz zemini kaldırılıp saydam PNG yapıldı; logonun
  kendisi değişmedi. Header her zaman açık renkli; tarayıcının zorla karanlık
  modu kapatıldı (color-scheme: only light) — Interreg: logo açık zeminde durur
2026-11-28 — Merkezlere enlem/boylam alanları eklendi (harita için); var olan
  veritabanları için database/updates/2026-11-28-center-map.sql
2026-11-28 — Tasarım yeniden yapıldı (Rüstem haritalı ve parlamalı hali
  beğenmedi; broşür temelli yönü seçti). Ana sayfa broşürün sahnesi: manzara
  görseli (broşürden kesildi, assets/img/landscape.jpg), ortada beyaz dağ
  zirvesi ve içinde açık yeşil "All4Nature". Kaydırınca manzara yavaş kayar
  (parallax); beş merkez kaydırdıkça yeşille dolan bir patika üzerinde. Tüm iç
  sayfaların başında aynı manzaranın alçak şeridi. Hareketi azaltma tercihi
  olanlarda efektler kapalı; JS kapalıysa sayfa eksiksiz görünür
2026-11-28 — Logo yine orijinal JPG, beyaz zeminiyle (saydam PNG kullanımdan
  kalktı); header beyaz olduğu için logo kutusu zemine kaynaşır
2026-11-28 — Renkler güncellendi: koyu yeşil #26443A, açık yeşil #8CC63F,
  program mavisi #26489A; köşeler hafif yuvarlak (kart 18px, büyük çerçeve 28px)
2026-11-28 — Karadeniz haritası ana sayfadan kaldırıldı. black_sea_map.php,
  black-sea-map.svg ve map_point() artık kullanılmıyor (silinmedi; Rüstem
  isterse silinecek). Enlem/boylam sütunları veritabanında kalabilir
2026-11-29 — Ana sayfa üst kısmı yenilendi (Rüstem: broşür görseli bulanık,
  beyaz kavis eski görünüyor). Yerine kendi çizdiğimiz vektör manzara
  (templates/hero_scene.php; iç sayfa şeritleri için aynısı img/scene.svg):
  her ekranda keskin, broşür renklerinde, 6 katman; kaydırınca uzak katmanlar
  daha yavaş kayar. Başlık sola hizalı, koyu zeminde açık yeşil. Kavis yok.
  Dört tema yazıları okunur olsun diye kutulu ve kalın. landscape.jpg artık
  kullanılmıyor

### Aşama 2 (yönetim paneli girişi) — 2026-11-29
2026-11-29 — Panel aynı front controller üzerinden çalışır: routes.php'de
  "admin:" ile başlayan sayfalar app/admin/ klasöründen açılır. Panel metinleri
  ayrı bir dosyada (app/lang/admin.php, yalnızca İngilizce) ve at() ile okunur
2026-11-29 — İlk admin hesabı ayrı bir install.php dosyası yerine /admin/setup
  sayfasıyla açılır: yalnızca hiç kullanıcı yokken çalışır ve config.php'deki
  app_key sorulur. Böylece "kurulumdan sonra dosyayı silmeyi unutma" riski yok
2026-11-29 — config.php'ye yeni ayar: app_key (en az 32 karakter, gizli). IP
  adresleri bu anahtarla tek yönlü özetlenir (HMAC-SHA256); IP'nin kendisi saklanmaz
2026-11-29 — Giriş kilidi: aynı IP'den son 2 dakikada 5 hatalı deneme → 2 dakika
  bekleme. Ayrıca bir kullanıcı adına her yerden toplam 20 hatalı deneme → 2 dakika
  bekleme. Neden: kilit yalnızca kullanıcı adına bağlı olsaydı, herhangi biri her
  2 dakikada 5 yanlış deneme yaparak gerçek admini sürekli dışarıda bırakabilirdi
  (güvenlik incelemesinin önerisi). Kilitliyken şifre hiç kontrol edilmez; deneme
  şifre kontrolünden ÖNCE kaydedilir, aynı anda gönderilen istekler de sayılır
2026-11-29 — Şifre özetleri sabit zorlukta (bcrypt cost 12); PHP sürümü değişince
  davranış değişmez. Admin kendi şifresini yalnızca "Change password" sayfasından
  (mevcut şifreyle) değiştirir
2026-11-29 — config.example.php'de env varsayılanı 'production' (unutulursa
  ziyaretçi teknik hata görmez). Canlıda oturum çerezi her zaman Secure.
  .htaccess'te HTTPS yönlendirmesi ve HSTS satırları hazır, yayına alınca açılacak
2026-11-29 — Oturum 30 dakika işlem yapılmazsa kapanır. Hesap pasif yapılırsa
  veya şifresi değişirse açık oturumları bir sonraki tıklamada düşer
2026-11-29 — Şifre en az 10, en fazla 72 karakter (bcrypt sınırı). Admin
  başkasının şifresini sıfırlayabilir; kullanıcı kendi şifresini mevcut şifresiyle değiştirir
2026-11-29 — Kullanıcı silme yok, yalnızca pasif yapma (geçmiş kayıtlardaki
  "kim ekledi" bilgisi bozulmasın). Admin kendini pasif yapamaz, kendi admin
  rolünü kaldıramaz; her zaman en az bir aktif admin kalır
2026-11-29 — Çıkış (logout) POST + CSRF ile yapılır; panel sayfalarında
  X-Robots-Tag: noindex ve Cache-Control: no-store

### Aşama 3 (takvim, etkinlikler, haberler, Resources) — 2026-11-29
2026-11-29 — Günlük kontenjan değişikliği için yeni tablo visit_slot_overrides:
  haftalık ziyaret saatleri şablon olarak kalır; belirli bir gün için bir saatin
  kişi sınırı değiştirilebilir (0 = o gün o saat kapalı). Var olan veritabanı için
  database/updates/2026-11-29-stage3.sql
2026-11-29 — Çok dilli içerik formları sekmeli: İngilizce sekmesi zorunlu,
  diğer diller isteğe bağlı; bir dil sekmesi tamamen boşsa o dil kaydedilmez ve
  sitede İngilizcesi gösterilir
2026-11-29 — Yüklenen dosyalar: PDF en fazla 20 MB, haber görseli (JPG/PNG)
  en fazla 5 MB; tür dosya içeriğinden anlaşılır, ad rastgele verilir
2026-11-29 — Menüye Calendar, News, Resources eklendi (site-haritasi.md'deki sıra)
2026-11-29 — Saat dilimi Europe/Istanbul (Lead Partner); config.php'de
  'timezone' ile değiştirilebilir. "Bugün", başvuru açılış/kapanış ve haber
  yayın tarihi buna göre. MySQL bağlantısı da aynı saate ayarlanır
2026-11-29 — Menü 1200 px altında açılır-kapanır düğmeye döner (8 menü öğesi sığsın)
2026-11-29 — Etkinlik: başvuru alan bir etkinlik silinemez, "Cancelled" yapılır.
  Kullanımdaki etkinlik türü silinemez, pasif yapılır. Ziyaret saati: ileride
  rezervasyonu varsa silinemez, pasif yapılır
2026-11-29 — "Full" otomatik: iptal edilmemiş başvuruların katılımcı toplamı
  kontenjana ulaşınca. Kontenjan, başvuru sayısının altına düşürülürse kaydedilir
  ama uyarı verilir; var olan başvurular iptal edilmez
2026-11-29 — Başvuru durumu sırası: iptal → tamamlandı/bitti → başladı (kapalı) →
  dolu → admin kapattı → açılış tarihi gelmedi ("Opens on …") → kapanış geçti → açık
2026-11-29 — Kapalı gün ile etkinlik çakışırsa kayıt yapılır ama uyarı verilir.
  Aynı merkez için üst üste binen kapalı gün aralığı eklenemez
2026-11-29 — Kapalı gün notu herkese açık takvimde görünür; günlük kontenjan
  değişikliği notu yalnızca panelde
2026-11-29 — Proje geneli haberler ve materyaller (merkezsiz) yalnızca site
  yöneticisi tarafından eklenir/düzenlenir; editör yalnızca kendi merkezininkileri
2026-11-29 — Gelecek tarihli haber o gün gelene kadar sitede görünmez ("Scheduled")
2026-11-29 — Resources: yalnızca yayında ve en az bir PDF'i olan materyal sitede
  görünür. PDF'ler indirilirken okunur ad alır (ör. forest-guide-ka.pdf). Yayından
  kaldırılan materyalin dosyası rastgele adıyla hâlâ açılabilir (adı tahmin edilemez)
2026-11-29 — Tarih alanları 2000-2100 yılları arasında olmalı
2026-11-29 — Panelde tarihler sabit İngilizce biçimde (5 Dec 2026); sitede
  ziyaretçinin dilinde (ay adları dil dosyasından)
2026-11-29 — İngilizceye düşen metinler lang="en" ile işaretlenir (ekran okuyucu
  doğru telaffuz etsin)
2026-11-29 — Yazım: "Center" (resmî merkez adlarındaki gibi Amerikan yazımı)

### Kullanıcı hesabı: Ad Soyad + yazarken anlık kontrol — 2026-11-29
- Her hesapta **Ad Soyad** (full_name) alanı zorunlu; hesabın kime ait olduğu belli olsun diye.
  Her alfabedeki harfi kabul eder (ç, ş, ğ, ı, Gürcü, Kiril harfleri), ayrıca boşluk, ' ve -.
  Yalnızca yönetim panelinde görünür (kullanıcı listesi, "Signed in as", karşılama);
  sitede hiçbir yerde gösterilmez. (Sitede personel adı yazmama kuralı bozulmaz.)
- **Kullanıcı adı** (girişte yazılan) yalnızca İngilizce harf, rakam, nokta, tire, alt çizgi
  olarak kaldı. Neden: ortaklar farklı klavyelerle giriş yapacak (Gürcü klavyede ş yazılamaz);
  birbirine benzeyen harflerle (Latin "a" ve Kiril "а") sahte hesap açılamasın; Türkçe İ/ı
  büyük-küçük harf karışıklığı olmasın.
- **Şifre** her karakteri kabul eder. En az 10 KARAKTER (ş da 1 sayılır); en fazla 72 BAYT
  (bcrypt sınırı; ş 2, Gürcü harfi 3 bayt).
- Kurulum, kullanıcı ve şifre formlarında **yazarken anlık kontrol** (admin.js): her tuşta
  alan yeşil/kırmızı olur ve altında kısa not çıkar (çok kısa, geçersiz karakter, şifreler
  uyuşuyor mu...). Metinler lang/admin.php'den gelir. Asıl kontrol yine sunucuda.
  Kurulum anahtarı (setup key) yazarken hiç kontrol edilmez (sahibinin isteği; doğru/yanlış
  demek sayfayı anahtar tahmin aracına çevirirdi). Notlar kısa: "Valid", "Too short (6/10)"
  gibi; not görünürken alanın açıklama yazısı gizlenir. Kullanıcı adının
  "alınmış" olması da yalnızca kaydederken söylenir (aynı sebeple).
- Güncelleme dosyası: database/updates/2026-11-29-users-full-name.sql

### Yönetim paneli görünümü — 2026-11-29
- Panel sitenin tasarım dilini kullanır: beyaz zemin, koyu orman yeşili sol menü (sitenin
  alt şeridi gibi), seçili menü logodaki açık yeşil, Montserrat başlık/etiket/düğme,
  hap şeklinde düğmeler, hafif gölgeli kartlar. Animasyon yok.
- Simgeler dışarıdan indirilmez; app/lib/icons.php içinde elle çizilmiş küçük SVG'ler.
- Düz link bırakılmadı: "View site", "geri" ve panodaki eylemler düğme. Sayfanın ana
  düğmesi (ör. New event) başlığın hemen yanında.
- Pano yalnızca "Welcome, Ad Soyad" der; rol yazısı kaldırıldı.
- Açıklama metinleri kısaltıldı; renkleri koyulaştırıldı (okunurluk).
- Şifresini unutan editörün şifresini site yöneticisi Users → kullanıcı → "Reset password"
  ile yeniler. E-postayla "Şifremi unuttum" bağlantısı Aşama 4'te (e-posta kurulunca).

### Veritabanı güncellemelerinin takibi — 2026-11-29
- Panoda yalnızca site yöneticisine, çalıştırılmamış güncelleme dosyası varsa sarı uyarı
  ve çalıştırılacak komut gösterilir (lib/admin.php → missing_db_updates()). Her yeni
  güncelleme dosyası için oraya "yapıldı mı?" kontrolü eklenir.
- 2026-11-28-center-map.sql gereksiz (harita kullanılmıyor); listeden çıkarıldı.

### Aşama 4 (başvuru, ziyaret randevusu, e-postalar, başvuru paneli) — 2026-11-29
- **Etkinlik başvurusu** ayrı sayfada: `/events/{id}/apply` (etkinlik sayfasındaki "Apply now"
  düğmesi). Başvuru yalnızca durum "open" iken alınır.
- **Ziyaret randevusu**: `/visit` (üstteki "Book a visit" düğmesi; merkez sayfasındaki düğme
  `/visit?center=...` ile merkezi seçili açar). Merkez + tarih + saat seçilir. Tarih en erken
  yarın, en geç 1 yıl sonrası. Saatler o günün boş yeriyle gösterilir; dolu saat seçilemez.
  JS açıkken saatler tarih seçilince anında gelir (`/visit/slots`, JSON); JS kapalıyken
  "Show available times" düğmesi aynı sayfayı yazılanları kaybetmeden yeniden açar.
- **Kontenjan yarışı**: iki kişi aynı anda son yere başvurursa ikisi birden kabul edilmesin
  diye kayıt sırasında etkinlik / saat satırı kilitlenir (`SELECT ... FOR UPDATE`) ve boş yer
  kilit altında yeniden hesaplanır. "Cancelled" başvurular kontenjandan düşer.
- **Katılımcı sayısı zorunlu** (1-500, varsayılan 1). docs/kvkk.md'de "isteğe bağlı"
  yazıyordu; kontenjan hesabı için gerekli olduğundan zorunlu yapıldı. Kişisel veri değil.
- **Spam**: gizli honeypot alanı ("website") doluysa başvuru kaydedilmez ama ziyaretçiye
  normal teşekkür sayfası gösterilir (bot fark etmesin). Aynı IP'den saatte en fazla 5
  başvuru (IP'nin kendisi değil, özeti; 1 günden eski satırlar silinir). Cloudflare Turnstile
  eklenecekse yeri `booking_spam_check_passed()`.
- **Başvuru numarası**: `A4N-00042` (veritabanı numarası). Teşekkür sayfasında ve onay
  e-postasında yazar; panelde de aynısı görünür.
- **Teşekkür sayfası** (`/booking/thanks`): özet oturumda yalnızca bir kez durur; sayfa
  yenilenirse yalnızca genel metin görünür. Kişisel bilgi adreste (URL) yer almaz.
- **E-postalar** (PHPMailer, SMTP; yerelde `mail.log`):
  - Personele: başvurulan merkezin aktif editörleri + aktif site yöneticileri. İngilizce.
    İçinde kişisel veri YOK: yalnızca "yeni başvuru", merkez adı ve panel linki.
  - Başvurana (e-posta yazdıysa): başvurduğu dilde HTML onay e-postası; yalnızca kendi
    yazdığı bilgiler + merkezin kurumsal telefon/e-postası. Üstte program + All4Nature logo
    bloğu, altta fon ibaresi.
  - E-posta gönderilemezse başvuru yine kaydedilir, hata `app.log`'a yazılır.
  - PHPMailer 7.2.0, yalnızca gerçekten gönderim yapılacakken yüklenir.
- **Rıza**: programın kişisel veri metni formda kaydırılabilir kutuda; altında önceden
  işaretli OLMAYAN onay kutusu ve aydınlatma metni (`/privacy`) linki. Onay zamanı
  `consent_at` sütununda. Yetişkin / kurum onayı ayrı kutu.
- **Aydınlatma metni** (`/privacy`): docs/kvkk.md kararlarından hazırlanan TASLAK; kurumun
  hukuk birimi onaylamalı. İletişim adresi şimdilik Lead Partner'ın kurumsal e-postası.
- **Panel → Applications**: liste (en yeni üstte; durum, tür, tarih, merkez filtresi; ad /
  telefon / e-posta araması), detay (durum + iç not; açılınca "New" → "Seen"), toplu
  "confirmed / cancelled", toplu ve tek silme, CSV. Menüde yeni başvuru sayısı rozeti,
  panoda "new applications" kutusu. Durum adları: New, Seen, Confirmed, Cancelled.
- **Silme kaydı**: her silmede `purge_log` tablosuna kim, ne zaman, kaç kayıt yazılır
  (kişisel veri yok). Otomatik periyodik silme Aşama 5'te.
- **CSV**: ayırıcı noktalı virgül (;) ve başta UTF-8 BOM, çünkü Türkçe/Avrupa ayarlı
  Excel virgülü ayırıcı saymaz ve BOM olmadan ş, ğ, Gürcü harflerini bozar. `= + - @` ile
  başlayan hücrelerin başına `'` konur (Excel formül enjeksiyonu koruması); bu yüzden
  telefonlar CSV'de `'+90 ...` görünebilir. Her indirme log'a yazılır (kim, ne zaman).
- **Şifremi unuttum** (panel girişinde link): hesabın e-postasına 1 saat geçerli, tek
  kullanımlık bağlantı. Veritabanında kodun yalnızca SHA-256 özeti durur. Adres kayıtlı
  olsun olmasın aynı cevap verilir; IP başına saatte 5 istek. Şifre değişince açık
  oturumlar kapanır. Güncelleme dosyası: database/updates/2026-11-29-password-resets.sql
- **Ortak logoları**: Rüstem'in gönderdiği tek SVG'den altı logo ayrı PNG olarak kesildi
  (görüntüleri değiştirilmedi). Footer'da beyaz şeritte logo + altında kısa ad, her biri
  ortağın sitesine link; Partners sayfasında her kartın üstünde.

### Çeviriler — 2026-11-29
- Arayüz çevirilerini (tr, bg, ro, ka) Claude yaptı (Rüstem'in kararı). Ortakların ana dili
  konuşan çalışanları docs/ceviri-kontrol.md listesiyle kontrol edecek.
- Resmî metinler: fon ibaresi ve disclaimer'ın programdan resmî çevirisi bulunamadı
  (görünürlük kılavuzunda yalnızca İngilizce) → **Claude çevirisi**, JTS'ye teyit ettirilmeli.
- Programın rıza metni: Türkçesi programın metni (docs/kvkk.md, birebir); yalnızca
  "imzalayarak" yerine "göndererek" yazıldı (İngilizcedeki "by submitting" kararıyla aynı
  sebep: web formunda imza yok). BG, RO, KA: İngilizceden **Claude çevirisi**.
- Ortaklara PHP dosyası değil Excel tablosu gönderilir:
  `php app/tools/translation_sheet.php ka > ceviri-kontrol-ka.csv` (İngilizce, çeviri ve boş
  "Correction" sütunu).
- **Üst menü ve uzun çeviriler**: logo (Interreg bloğu) hiçbir dilde küçülmez. Menü logonun
  yanına sığmazsa masaüstünde logonun altına ikinci satıra iner (yalnızca CSS, ek JS yok).
  Bu nedenle 1200–1399 px genişlikte İngilizce dahil, 1400 px üstünde ise tr/bg/ro/ka
  menüsü iki satırdır. Daha önce İngilizce menü bu genişlikte logoyu sıkıştırıyordu.
  Menüde birkaç kısa ad kullanıldı (bg "Центрове", ka "პროექტი", "ცენტრები").

## 2026-11-29 — Aşama 4 sonrası kullanım düzeltmeleri (Rüstem'in Laragon denemesi)
- **Merkez adları dile göre**: tr/bg/ro/ka merkez adı çevirileri veritabanına eklendi
  (`database/updates/2026-11-29-center-names.sql`, seed.sql'e de işlendi). `INSERT IGNORE`
  kullanıldığı için panelden girilmiş bir ad ezilmez. Çeviriler Claude çevirisidir
  (docs/ceviri-kontrol.md ile ortaklar kontrol eder).
- **Admin'de 24 saat**: `<input type="time">` Windows diline göre AM/PM gösteriyordu. Yerine
  `time_select()` (lib/admin.php) açılır listesi: 30 dk adımlarla 05:00–23:30, listede olmayan
  mevcut değer korunur. Etkinlik başlangıç saati ve ziyaret saatleri formu bunu kullanır.
- **Takvimde kapalı gün**: "Kapalı: Türkiye" yerine merkezin kısa adı (`center.short.<slug>`,
  lang dosyalarında). Hücre dar olduğu için tam ad yerine kısa ad; tam ad title/ekran okuyucuda.
- **Ziyaret saatleri toplu ekleme**: günler (hazır: Mon-Fri / Every day / Weekend) x en çok
  6 saat aralığı tek formda eklenir; hepsi ya birlikte kaydedilir ya hiçbiri. Çakışma hem form içinde
  hem mevcut saatlerle denetlenir. JS kapalıyken de çalışır (2 satır görünür, günler elle işaretlenir).
- **Ziyaret saatlerinde "Delete all"**: seçili merkezin bütün haftalık saatlerini onay sorarak siler.
  Yaklaşan (iptal edilmemiş) randevusu olan saatler tek tek silmedeki gibi korunur ve kaç tanesinin
  korunduğu yazılır. Editör yalnızca kendi merkezini silebilir (merkez oturumdan alınır).
- **Panel metinleri sadeleştirildi** (2026-11-29): "internal note", "Handle", "panel" gibi karışık ifadeler
  Başvurular (Applications) ekranında ve e-postalarda daha açık yazıldı; status açıklaması başvuranın
  otomatik bilgilendirilmediğini belirtir. Panelin 5 dile çevrilmesi ve onay/iptal e-postası AYRI işler
  (panel yalnızca İngilizce kuralı o iş açılırken değiştirilecek).

## Panelin 5 dile çevrilmesi (2026-11-29)
- **Karar (Rüstem)**: panel varsayılan İngilizce kalır; giriş sistemine dokunulmaz. Üst çubukta (giriş
  sayfasında da) site gibi bir dil düğmesi var; isteyen tr/bg/ro/ka seçer. Önceki "yalnızca İngilizce"
  kuralı kaldırıldı (CLAUDE.md güncellendi).
- **Dil nerede tutulur**: yalnızca oturumda (`$_SESSION['admin_lang']`), hesaba/veritabanına YAZILMAZ.
  Ziyaretçi sitesinin dil seçiminden (`lang`) ayrı: panelde tr seçmek siteyi, sitede bg seçmek paneli
  değiştirmez. Çıkış yapınca seçim kalır. Düğme `?alang=xx` adresine gider, geçersiz değer İngilizceye
  düşer; seçimden sonra adres temizlenip aynı sayfaya dönülür (diğer filtreler korunur).
- **Dosyalar**: `lang/admin.php` (İngilizce, ana) + `admin_tr|bg|ro|ka.php`. `at()` seçili dilde arar,
  yoksa İngilizce, yoksa anahtarın kendisi. Tarihlerdeki ay adları `mon.N` anahtarlarından.
- **E-postalar**: personele giden "yeni başvuru" bildirimi her zaman İngilizce (`at_en()`; alıcının dili
  bilinmiyor). Şifre sıfırlama e-postası, isteği yapan kişinin seçili panel dilinde gider.
- **Çeviri**: Claude çevirisi (545 metin); ortak çalışanlar docs/ceviri-kontrol.md ile kontrol eder.
- Başvurana giden onay/iptal e-postası bu işin dışında, ayrı iş.

## Karanlık tema (2026-11-29)
- **Karar (Rüstem)**: tamamen beyaz site gözü yoruyor; yalnızca herkese açık sayfalara karanlık tema.
  Yönetim paneline dokunulmadı (admin.css ayrı).
- **Nasıl çalışır**: `<html data-bs-theme="dark|light">`. İlk değer header.php'deki küçük satır içi betikle,
  sayfa çizilmeden önce ayarlanır: ziyaretçi düğmeyle seçtiyse o (`localStorage['a4n_theme']`), seçmediyse
  cihazın `prefers-color-scheme` ayarı. Üst menüde ay/güneş düğmesi (main.js). Seçim yalnızca tarayıcıda
  durur; çerez değil, sunucuya gitmez, çerez bandı gerektirmez. Cihaz ayarı değişince, düğmeyle seçim
  yapılmadıysa tema da değişir.
- **CSS**: style.css'in en altındaki "KARANLIK TEMA" bölümü. Renk değişkenlerine `--a4n-surface`, `--a4n-heading`,
  `--a4n-link` eklendi (başlık/link yazı renkleri artık bunlardan; açık temada görünüm aynı).
- **Interreg kuralı**: program logosu başlıkta (karanlıkta `.navbar-brand` beyaz kutu) ve footer'da, ortak
  logoları şeritte/kartlarda hep beyaz kutuda. Hero, footer, çerez bandı zaten koyu yeşil, aynı kaldı.
- `<meta name="color-scheme">` "only light" idi, "light dark" yapıldı (yukarıdaki not eskidi).
- Yeni metin: `theme.toggle` (5 dil, Claude çevirisi).

## Başvurana durum e-postası: onaylandı / iptal edildi (2026-11-29)
- **Ne zaman gider**: personel panelde başvurunun durumunu "Confirmed" (veritabanında `processed`)
  veya "Cancelled" yapıp kaydedince; tek başvuru sayfasından da, listedeki toplu düğmeden de.
  Başvuran e-posta vermediyse e-posta yok. "New"/"Seen" durumlarında e-posta yok.
- **Tekrar gitmez**: durum ayrı bir `UPDATE ... WHERE status <> ?` ile değiştirilir; satır gerçekten
  değiştiyse e-posta gider. Aynı durumla tekrar kaydetmek (ör. yalnızca iç not değişti) e-posta
  göndermez. İki personel aynı anda kaydetse de e-postayı yalnızca satırı değiştiren gönderir.
  Confirmed -> Cancelled -> Confirmed gibi gerçek her değişiklikte yeni e-posta gider.
- **Dil**: başvuranın başvurduğu dil (`bookings.lang`), personelin panel dili değil. `with_language()`
  (lib/lang.php) işi geçici olarak o dilde çalıştırıp eski dile döner; etkinlik adı, merkez adı, tarih
  de o dilde. Geçersiz/bilinmeyen dil kodu İngilizceye düşer.
- **İçerik**: "başvuru alındı" e-postasıyla aynı şablon (`templates/email/confirmation.php`, başlık/giriş/
  son metin değişken). Yalnızca başvuranın kendi bilgileri + merkezin kurumsal iletişimi. Personelin
  iç notu (admin_note) e-postaya GİRMEZ.
- **Gönderilemezse**: durum yine kaydedilir; personele sarı uyarı ("e-posta gönderilemedi, kendiniz
  ulaşın"), ayrıntı logs/app.log'a.
- Personele giden "yeni başvuru" bildirimi zaten vardı (Aşama 4), değişmedi: kişisel veri yok, merkezin
  editörlerine + site yöneticilerine gider.
- Yeni metinler: `mail.confirmed_*`, `mail.cancelled_*` (5 dil), panelde `bookings.saved_mailed`,
  `saved_mail_failed`, `updated_n_mailed`, `updated_n_mail_failed`, `status_help`e bir cümle. Claude çevirisi.

## 2026-11-29 — Başvuru formlarında canlı alan kontrolü
- Başvuru ve ziyaret formlarında alanlar yazılırken/terk edilirken kontrol edilir (booking.js); hatalı alan kırmızı olur, altına kısa not çıkar, düzelince yeşil/normal olur.
- Kurallar sunucudakiyle aynıdır; bu yalnızca kolaylıktır. Sunucu doğrulaması (booking_read_form) değişmedi ve gönderimde yine tam çalışır.
- Metinler mevcut book.err_* anahtarlarından gelir (5 dil, yeni çeviri yok); form data-live-messages özniteliğiyle JS'e verir.

## 2026-11-29 — Aşama 5a: güvenlik sıkılaştırma
- **Güvenlik başlıkları** tek yerde: `app/lib/security.php` (bootstrap her istekte çağırır). CSP
  (İçerik Güvenlik Politikası): kod/stil/görsel/font yalnızca sitenin kendisinden; sayfa içine yazılmış
  `<script>` ve `onclick=` çalışmaz. Google Analytics adresleri yalnızca config'te `analytics_id` doluysa
  izinli. Ayrıca Permissions-Policy, Cross-Origin-Opener-Policy, `X-Powered-By` silinir.
- **HSTS** yalnızca `env=production` VE sayfa HTTPS ile açıldıysa PHP'den gönderilir (1 yıl,
  includeSubDomains yok). .htaccess'teki elle açılan HSTS satırı kaldırıldı.
- Karanlık mod için `<head>` içindeki küçük kod `assets/js/theme.js` dosyasına taşındı (CSP yüzünden);
  `defer` yok, sayfa çizilmeden çalışır, yanıp sönme olmaz.
- **Oturum**: 30 dk boşta kalma sınırına ek olarak girişten 8 saat sonra her durumda yeniden şifre.
  Oturum kimliği yalnızca çerezden okunur (adresten asla).
- **Yükleme klasörü** beyaz liste: yalnızca sistemin verdiği `32 karakter.pdf/jpg/png` adlı dosyalar
  açılır; FTP ile yanlışlıkla atılan .html/.svg/.php vb. 403 verir.
- **public/.htaccess**: .sql, .log, .bak, .ini, .env, .md, .zip, error_log ve noktalı dosyalar 403.
  CSS/JS/görsel/PDF de nosniff + Referrer-Policy başlığı alır. `.user.ini`: display_errors Off.
- Yeni bir dış kaynak (başka sitedeki görsel/JS/harita) eklenirse CSP'ye de eklenmeli; yoksa tarayıcı engeller.

## 2026-11-29 — Aşama 5b: kişisel verinin periyodik silinmesi + denetim arşivi
- **Neden arşiv** (Rüstem, 2026-11-29): Interreg/AB denetimi yıllar sonra "kim geldi, kaç kişi geldi"
  diye sorabilir; isimli kanıt gerekir. KVKK'nın en az veri ilkesiyle dengelendi.
- **Kural**: başvurunun tarihi (ziyarette ziyaret günü, etkinlikte BİTİŞ günü; etkinlik silinmişse
  başvuru günü) geçtikten **150 gün** sonra (config `purge_keep_days`, en fazla 150; ayda bir cron ile en
  geç 6 ay):
  - **Onaylandı** (processed) başvurular **arşive** alınır: ad/kurum, merkez, tarih, katılımcı sayısı,
    ülke, rıza tarihi kalır; telefon, e-posta, şehir, notlar, iç not silinir (`archived_at` dolar).
  - Diğerleri (yeni, görüldü, iptal) **tamamen silinir**.
  - Arşiv `archive_until` gününe kadar (varsayılan 2033-12-31, kesin süre JTS'ye sorulacak) tutulur,
    sonra silinir. Bu tarihten sonra onaylılar da arşivlenmeden silinir.
  - Tarihi gelecekte olan başvuruya dokunulmaz. Personel, gelen kişileri **Onaylandı** yapmalı.
- Site başvuruyu kaydeder, katılımı kanıtlamaz; asıl kanıt etkinlikteki imzalı katılım listesidir.
- **Nasıl çalışır**: `app/tools/purge.php` (parametresiz = DENEME, `--run` = gerçek). Canlıda cPanel cron
  ile **ayda bir** `--run` (Aşama 6). Panel: **Veri saklama** (/admin/data-retention, yalnızca site
  yöneticisi). Başvurular listesinde arşivdekiler gri "Archived" rozetiyle görünür (CSV'ye de girer).
- **Anonim sayılar** (`booking_stats`): işlemden önce merkez + ay + tür + ülke bazında başvuru, katılımcı
  (iptaller hariç), onaylanan, iptal sayısı. Her başvuru bir kez sayılır. Elle silinenler sayılmaz.
- **Silme kaydı** (`purge_log`): her otomatik çalışma (0 olsa bile) ve her elle silme; kişisel veri yok.
  3 yıldan eski kayıtlar ve süresi dolmuş şifre sıfırlama kodları temizlenir.
- Tek transaction + GET_LOCK. Otomatik silme 180 gündür çalışmadıysa panoda sarı uyarı.
- **Tek kişinin silme talebi** (30 gün): Başvurular → aç → Sil (silme kaydına yazılır). Arşivdeki bir
  kaydın silinip silinmeyeceğine (denetim yükümlülüğü) site yöneticisi karar verir.
- DB güncellemeleri: `2026-11-29-booking-stats.sql`, `2026-11-29-booking-archive.sql`.
- Hosting'in veritabanı yedeklerinin süresi Aşama 6 konusu. Geliştirmede `logs/mail.log` e-posta içerebilir;
  canlıda (smtp) yazılmaz.
- Aydınlatma metni (privacy) bu saklama kuralına göre güncellenmeli; hukuk birimine teyit ettirilmeli.

## 2026-11-29 — Aşama 5c: ziyaretçi sayacı ve çerez onaylı Google Analytics
- **Footer "Total visitors"**: sitenin kendi sayacı (`app/lib/visitors.php`). Çerez yok, IP saklanmaz,
  Google'a veri gitmez. Her ziyaretçi **günde bir kez** sayılır: IP + tarayıcı türü, her gün yenilenen
  rastgele bir anahtarla tek yönlü özetlenir (`visitor_hashes`); anahtar ve önceki günlerin özetleri
  silinir. Kalıcı tabloda (`visitor_stats`) yalnızca gün / ziyaretçi / sayfa görüntüleme toplamı.
  "Total" = günlük ziyaretçilerin toplamı (aynı kişi 3 farklı gün gelirse 3).
- Sayılmayanlar: botlar (tarayıcı adına göre), POST, 404, prefetch, panel sayfaları, JSON adresleri.
- Panoda (tüm kullanıcılar) bugün / son 30 gün / toplam. Kişisel veri olmadığı için editör de görür.
- **Google Analytics**: yalnızca çerez bandında "Accept" + config'te geçerli `G-...` kimliği varsa yüklenir.
  Reklam sinyalleri kapalı (consent mode: ad_* denied, Google signals kapalı), `_ga` en fazla 6 ay.
  "Reject" veya sonradan onayı geri çekme: GA yüklenmez, `_ga*` çerezleri silinir. Footer'daki
  "Cookie settings" bandı tekrar açar. Hatalı kimlik yazılırsa GA ve CSP izni hiç açılmaz.
- GA hesabı açılınca (Aşama 6): GA'da veri saklama süresini en kısa seçeneğe (2 ay) ayarla; kimliği
  config.php `analytics_id`'ye yaz.
- DB güncellemesi: `2026-11-29-visitor-counter.sql` (Aşama 1'deki boş visitor_stats tablosunu değiştirir).

## 2026-11-29 — Aşama 6: yayına alma rehberi
- Rehber: `docs/yayina-alma.md` (cPanel'li paylaşımlı hosting varsayımıyla; hosting henüz seçilmedi).
- Sıra kuralı: **önce SSL, sonra ilk admin.** `env=production` oturum çerezini yalnızca HTTPS'te gönderir.
- Yükleme paketi: `git archive --format=zip ... HEAD:site` (config.php, loglar, yerel yüklemeler pakete girmez).
- İki klasör düzeni: A) belge kökü `site/public` (önerilen), B) `public/` içeriği `public_html`'e, `app/` ve
  `database/` bir üst klasöre. B için kod düzeltmesi: `PUBLIC_DIR` sabiti (`public/index.php` tanımlar;
  `asset()` ve `upload_path()` bunu kullanır). Önceden yol `../public` olarak sabitti; B düzeninde yüklenen
  dosyalar yanlış yere yazılırdı.
- Yeni kurulumda yalnızca `schema.sql` + `seed.sql`; `database/updates/` yalnızca eski kurulumları günceller
  (temiz kurulumda panel eksik güncelleme göstermiyor, bulutta doğrulandı).
- Tek cron: ayda bir `purge.php --run` (önce deneme). Yedekler 6 aydan eski olmamalı (KVKK).
- Önerilen PHP: 8.3 (8.2'nin güvenlik desteği 2026 sonunda bitiyor). E-posta: hosting posta kutusu
  (`noreply@alanadi`), SPF/DKIM/DMARC zorunlu adım.

