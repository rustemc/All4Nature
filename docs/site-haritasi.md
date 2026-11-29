# Site haritası ve sayfa yapısı (TASLAK)

> Claude'un önerisi, 2026-11-28. Rüstem'in onayını bekliyor.
> Kesinleşme zamanı: kod yazmaya başlamadan önceki "soru + veritabanı şeması
> ve klasör planı" adımında (00-claude-code-ilk-mesaj.md, adım 1-2).
> Veritabanı tabloları bu sayfa yapısına göre çıkacağı için şemadan ÖNCE
> onaylanmalı. Görsel tasarım (renk, yerleşim) Aşama 1'de yapılır.
> Referans: https://step2cleanplan.com/ (aynı programın başka projesi) ve
> docs/referans/ ekran görüntüleri. Kopyalanmayacak. step2cleanplan yalnızca
> kabaca içerik fikri içindir; görünümü beğenilmedi (Rüstem, 2026-11-28),
> tasarım çok daha modern olacak.

## Her sayfada
- **Header:** sol üstte BLACK SEA AND LOGO.jpeg (Program logosu | All4Nature),
  ana menü, dil seçici (EN · TR · BG · RO · KA), "Book a visit" butonu.
- **Sosyal medya bölümü** (footer'ın hemen üstünde, ayrı bir şerit):
  "Follow us" başlığı + sosyal medya ikonları. Hesaplar açılınca eklenecek;
  hesap yoksa bölüm hiç görünmez.
- **Footer** (en altta, üstten alta):
  1. Ortak logoları şeridi (6 ortak, her biri kendi sitesine link)
  2. Üç sütun: (a) Program logo bloğu + funding statement,
     (b) hızlı linkler (About, Calendar, News, Contact, Privacy, Cookies),
     (c) iletişim e-postası + "Total visitors" sayacı
  3. En alt satır: programme disclaimer (küçük yazı) + telif satırı
- **Çerez bandı:** Accept / Reject (Analytics yalnızca Accept ile).

## Ana menü
1. **Home**
   - Başlık (All4Nature) + alt başlık (proje başlığı)
   - Kısa özet paragrafı (icerik-tr.md)
   - Proje künyesi şeridi: Project ID BSB00963 · 11/04/2026 - 10/04/2028 ·
     6 partners / 5 countries · total budget, 90% EU co-financed
     (program sitede "project's aims and results, and the Programme
     financial support" istiyor — Visual Identity Manual s.2)
   - Yaklaşan etkinlikler (takvimden ilk 3-5)
   - Son haberler (ilk 3)
   - Ortak logoları şeridi
2. **About**
   - The project: özet, amaç (C.1), beklenen sonuçlar (C.5)
   - The programme: Interreg NEXT Black Sea Basin, öncelik "Clean and Green
     Region", bütçe ve AB katkısı
   - Save Nature Network ve BioLearn geçmişi (formdaki C.2.7, s.41)
3. **Nature Centers** (Save Nature Network)
   - 5 merkezin listesi (kart + harita konumu)
   - Her merkez için ayrı sayfa: tanıtım, konum, kapasite, o merkezin
     yaklaşan etkinlikleri, "Book a visit"
   - Konum: tıklanabilir adres. Link https://www.google.com/maps/search/?api=1&query=...
     biçiminde olur: bilgisayarda tarayıcıda Google Maps açılır, telefonda
     Google Maps uygulaması yüklüyse uygulama açılır, değilse tarayıcı.
     Gömülü harita yok (sayfayı ağırlaştırır, ek çerez getirir).
4. **Calendar & Booking**
   - Aylık takvim + liste görünümü; filtre: merkez, etkinlik türü
   - Kapalı günler takvimde görünür
   - Etkinlik detay sayfası → başvuru formu (başvuru açıksa)
   - Etkinliksiz "Visit request" formu (merkez + tercih edilen tarih)
5. **News** — duyuru listesi (sayfalı) + detay sayfası
6. **Resources** — practice books, rehberler, raporlar (PDF indirme)
   - Formda bu materyallerin platformda dijital paylaşılacağı ve merkezlerdeki
     bilgi panolarındaki QR kodlarla açılacağı yazıyor (BSB00963_V2.0.pdf,
     s.51, s.83). QR kodlar henüz basılmadı; site bitince en son
     hazırlanacak ve ana sayfaya, Resources'a veya tek bir materyale
     gidebilir (Rüstem, 2026-11-28). Basıldıktan sonra değiştirilemeyeceği
     için bu adresler 10 yıl SABİT kalmalı (ör. /r/12 gibi kısa kalıcı link).
   - Bir "materyal" = tek kayıt + birden çok dil dosyası:
     - Başlık ve kısa açıklama: İngilizce zorunlu (İngilizce sitede her
       materyal listelensin diye), yerel dil isteğe bağlı
     - Tür (practice book / guide / report), merkez, yaş grubu (5-10, 10-18)
     - Dosyalar: aynı formda satır satır "Dil seçimi + PDF". Ayrı bir
       "İngilizce yükleme alanı" yok; editör dil listesinden EN, KA, TR...
       seçer. Bir materyalin yalnızca Gürcüce dosyası da olabilir.
   - Sitede: her materyal kartında mevcut dillerin indirme butonları; sitenin
     o anki dili varsa önce o gösterilir. Filtre: tür, merkez, dil, yaş grubu.
7. **Partners** — 6 ortak: logo, İngilizce resmî ad, ülke, web sitesi
8. **Contact** — LP'nin iki adresi + 6 ortağın kurumsal iletişim tablosu

## Menüde olmayan sayfalar
- Privacy notice (aydınlatma metni), Cookie policy
- Başvuru/ziyaret talebi "teşekkürler" sayfası
- 404 sayfası

## Yönetim paneli (/admin)
- Adres: aynı alan adında /admin (ör. alanadi.eu/admin). Ayrı alan adı veya
  subdomain gerekmez; paylaşımlı hostingte en basit ve güvenilir yol bu.
- Sitenin menüsünde ve footer'da /admin linki OLMAZ; adresi yalnızca
  editörler bilir. Arama motorları indekslemez (noindex).
- Giriş zorunlu; HTTPS; 5 hatalı deneme = 2 dk bekleme; 30 dk
  hareketsizlikte çıkış; her editörün kendi hesabı.
- Panelin dili varsayılan İngilizce; üst çubuktaki düğmeyle tr/bg/ro/ka seçilebilir (Rüstem, 2026-11-29; önceki karar: yalnızca İngilizce).
- Giriş / çıkış / şifre değiştirme
- Dashboard: yeni başvurular, yaklaşan etkinlikler, bu haftaki sayılar
- Etkinlikler: ekle/düzenle (EN zorunlu + yerel dil), başvuruyu aç/kapat,
  kontenjan, tarihler
- Kapalı günler
- Başvurular ve ziyaret talepleri: liste, filtre, durum, not, CSV, silme
- Haberler: ekle/düzenle (EN zorunlu + yerel dil), görsel, link
- Resources: materyal ekle/düzenle; her dil için PDF ekleme (yalnızca
  giriş yapmış editör/admin; ziyaretçi formlarında dosya yükleme YOK).
  Güvenlik: yalnızca PDF (haber görseli için JPG/PNG), boyut sınırı,
  dosya türü sunucuda içerikten kontrol edilir, dosya adı yeniden verilir.
- Kullanıcılar ve roller (yalnızca site yöneticisi)
- Merkez bilgileri (açıklama, kapasite, konum)

## Açık sorular
- Şimdilik yok.
