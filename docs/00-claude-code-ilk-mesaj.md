# Claude Code'a verilecek ilk mesaj

> Projeye başlarken iki çizgi (---) arasındaki metni kopyalayıp Claude
> Code'un ilk mesajı olarak yapıştır. (Son güncelleme: 2026-11-28)

---

Merhaba. Bu projede CLAUDE.md dosyasını ve docs/ klasöründeki dosyaları
okuyarak çalışmanı istiyorum. Oradaki teknoloji ve güvenlik kuralları
pazarlık konusu değil, lütfen hepsine uy.

## Yapmak istediğim
All4Nature (BSB00963, Interreg NEXT Black Sea Basin) projesi için bir
tanıtım sitesi ve takvim/rezervasyon sistemi. İki işlevi var:
1. Projeyi tanıtan çok dilli sayfalar (sayfa yapısı: docs/site-haritasi.md)
2. Etkinlik takvimi: adminler merkezleri için tarihli etkinlik girer,
   başvuruyu açar/kapar; ziyaretçiler etkinliğe başvurur veya etkinlik
   olmadan merkez ziyaret randevusu ister. Başvurular veritabanına kaydedilir,
   rollere göre şifreyle girilen yönetim panelinden okunur. Site proje
   bittikten sonra da 10 yıl çalışacak.

Diller: en (ana dil), tr, bg, ro, ka

Başvuru formunda toplanacak alanlar:
ad soyad veya kurum (okul) adı, telefon, e-posta (isteğe bağlı), ülke, şehir,
etkinlik veya "merkez ziyareti" seçimi (açılır liste: "Etkinlik / Merkez ·
süre"), ziyaret için tercih edilen tarih, katılımcı sayısı, notlar,
"18 yaşından büyüğüm / kurum adına başvuruyorum" onayı, KVKK onay kutusu
(yanında programın resmî kişisel veri / rıza metni, docs/kvkk.md).
Zorunlu alanlar işaretli olacak. Arayüz örneği: docs/referans/

İçerik metinleri docs/icerik-tr.md (İngilizce), etkinlik türleri ve merkezler
docs/kurslar.md, kişisel veri kararları docs/kvkk.md, açık sorular
docs/eksikler.md içinde.
Sunucu/ortam bilgileri docs/sunucu.md içinde (eksikse bana sor, varsayım yapma).

## Yönetim paneli (/admin) özellikleri
- Panel varsayılan İngilizce, isteğe bağlı tr/bg/ro/ka düğmesi (2026-11-29); sitede /admin linki yok, noindex
- Kullanıcı adı + şifre ile giriş, çıkış, 30 dk hareketsizlikte oturum
  kapanması, 5 hatalı denemede 2 dk bekleme
- Roller: site yöneticisi (Lead Partner, her şey) ve merkez editörü
  (yalnızca kendi merkezi). Yetki kontrolü sunucu tarafında.
- Takvim yönetimi: etkinlik ekle/düzenle (İngilizce zorunlu + editörün
  dili isteğe bağlı), başvuru aç/kapa, başvuru tarihleri, kontenjan,
  merkezin kapalı günleri
- Haber/duyuru yönetimi: tarih, başlık, metin, isteğe bağlı görsel ve link
  (İngilizce zorunlu + yerel dil isteğe bağlı)
- Başvuru ve ziyaret talebi listesi: sayfalama, tarihe göre sıralama,
  isim/telefon/e-posta ile arama, etkinliğe, merkeze ve şehre göre filtre
- Başvuru detayı; "okundu / işlendi / iptal" durumu ve yöneticiye özel not alanı
- CSV dışa aktarma (UTF-8 BOM'lu, Excel'de düzgün açılsın)
- Resources: materyal ekle/düzenle, her dil için ayrı PDF (yalnızca
  giriş yapmış editör/admin yükler; ziyaretçi formunda dosya yükleme yok)
- Basit özet: toplam başvuru, bu haftaki başvuru, etkinliğe ve merkeze göre
  dağılım (merkez editörü yalnızca kendi merkezini görür)
- İlk admin kullanıcısını oluşturmak için tek seferlik kurulum script'i
  (kullandıktan sonra silmem gerektiğini bana açıkça hatırlat)
- Panel içinden şifre değiştirme; site yöneticisi merkez editörü hesabı
  ekleyip rol verebilir
- Yeni başvuruda merkez editörüne + site yöneticisine bildirim (kişisel veri
  yok); başvurana HTML onay e-postası
- Periyodik silme (6 ayda bir, etkinlik tarihi geçmiş ve kullanılmayan
  başvurular) + silme logu
- Footer'da "Total visitors" sayacı; Google Analytics yalnızca çerez onayıyla

## Nasıl çalışmanı istiyorum
1. Kod yazmaya BAŞLAMADAN önce belirsiz noktalar için bana en fazla 8 soru sor
   ve cevaplarımı bekle.
2. Sonra veritabanı şemasını ve dosya/klasör planını göster, onayımı al.
3. Ardından şu aşamalarla ilerle; her aşama sonunda dur, Türkçe özetle ve
   nasıl test edeceğimi anlat:
   - Aşama 1: iskelet + çok dil altyapısı + statik sayfalar (Home, About,
     Nature Centers, Partners, Contact) + header/footer/çerez bandı
   - Aşama 2: admin girişi + roller + kullanıcı yönetimi
   - Aşama 3: takvim + etkinlik/kapalı gün yönetimi + haberler + Resources
   - Aşama 4: başvuru ve ziyaret talebi formları + doğrulama + veritabanına
     kayıt + bildirim ve onay e-postaları + başvuru listesi/detay/filtre/CSV
   - Aşama 5: güvenlik sıkılaştırma + KVKK metinleri + periyodik silme +
     ziyaretçi sayacı/Analytics + hata/log yönetimi
   - Aşama 6: yayına alma rehberi
4. Her şeyi tek seferde dökme; ben öğrenerek ilerlemek istiyorum.

## Teslim etmeni istediklerim
- README.md (Türkçe): yerel kurulum, veritabanı oluşturma, cPanel'e yükleme,
  HTTPS açma, ilk admin oluşturma, yedek alma adımları
- Veritabanı için hazır .sql kurulum dosyası
- "Yayına almadan önce yapılacaklar" kontrol listesi
- "Bu projeyi 10 yıl ayakta tutmak için yılda bir yapılacaklar" kısa listesi

---

## Kod bittikten SONRA, ayrı bir mesaj olarak gönder:

Şimdi yazdığın tüm kodu bir güvenlik denetçisi gibi baştan incele. Özellikle
SQL injection, XSS, CSRF, oturum açıkları, yetkisiz erişim ve kişisel veri
sızıntısı ihtimallerini ara. Bulduklarını önem sırasına göre listele, sonra
düzelt. Düzelttiğin her şeyi tek cümleyle açıkla.
