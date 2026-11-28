# Eğitim / başvuru konuları

> Formdaki açılır liste ve takvim bölümü bu dosyadan üretilecek.
> Konu adlarını birebir yaz; sonradan değiştirmek veritabanındaki eski
> kayıtlarla uyumsuzluk yaratır.

> GÜNCELLEME (Rüstem, 2026-11-28): Etkinlikler ve başvuru tarihleri koda
> veya bu dosyaya sabit yazılmayacak. Adminler site içindeki takvimden
> kendileri girecek (bkz. "Sistem gereksinimleri"). Aşağıdaki tablo yalnızca
> başlangıç için etkinlik türleri ve merkezlerin listesidir. Tarih, kontenjan
> ve durum her etkinlik için admin panelinden girilir.

| Konu adı | Süre | Yer / merkez | Başvuru başlangıç | Başvuru bitiş | Kontenjan | Durum |
|---|---|---|---|---|---|---|
| All4Nature Camp | 3 days | Her merkez (aşağıdaki liste) | admin girer | admin girer | 25 (groups of 25 children) | admin girer |
| All4Nature Day |  | Her merkez | admin girer | admin girer |  | admin girer |
| Joint International Nature Camp | 5 days | Malko Tarnovo (BG) and Igneada (TR) | admin girer | admin girer | 35 [DOĞRULA — 5 students + around 2 staff members per country] | admin girer |
| Info Day (local communities) |  | Her merkez | admin girer | admin girer | at least 35 participants [DOĞRULA] | admin girer |
| Center visit (ziyaret randevusu, etkinlik olmadan) |  | Her merkez | sürekli açık (kapalı günler hariç) | — | admin girer | admin girer |

(Kaynak: BSB00963_V2.0.pdf, s.53-54 (camps, days, international camp, Act 1.6), s.53 (info events, Act 1.5); "Info Day" ve "Center visit" satırları Rüstem'in 2026-11-28 talebiyle eklendi)

### Merkezler (rezervasyon yapılabilecek yerler)
| Merkez | Ortak | Ülke | Kapasite (konaklama) |
|---|---|---|---|
| Yildiz Mountain Nature Education Center, Derekoy, Kirklareli | 1st DKMP (LP) | Türkiye | 26 children/students + 3 trainers |
| Malko Tarnovo Nature Education Center | Malko Tarnovo | Bulgaria | 12 children/students |
| Mtirala National Park Visitor Center | APA | Georgia |  |
| Visitor Center of the Lower Prut Biosphere Reserve | VeM + PRUTUL DE JOS | Moldova |  |
| Sulina Visitor Center, Danube Delta Biosphere Reserve | DDBRA | România |  |

(Kaynak: BSB00963_V2.0.pdf, s.49-50, s.58, s.62. Malko Tarnovo merkezinin adı s.62'deki "Nature Education Center in Malko Tarnovo" ifadesinden, Rüstem'in 2026-11-28 talebiyle doğrudan çevrildi)

## Notlar
- Listede "Diğer (notlarda belirtiniz)" seçeneği de bulunacak.
- Durum değerleri: açık / kapandı / tamamlandı
- Bir konu birden fazla merkezde açılıyorsa her merkez için ayrı satır yaz.

### Sistem gereksinimleri (Rüstem, 2026-11-28)
- Site 10 yıl yaşayacak; rezervasyon sistemi proje bittikten sonra da
  ziyaretçi merkezleri için çalışmaya devam edecek.
- Sitede herkese açık bir takvim olacak: tüm etkinlikler ve merkezlerin
  kapalı günleri (tatil vb.) takvimde görünecek.
- Adminler panelden, teknik bilgi gerekmeden (seç, yaz, kaydet) şunları yapabilecek:
  - Kendi merkezi için tarihli etkinlik ekleme/düzenleme (ör. 5 Aralık 2026,
    "All4Nature Day")
  - Etkinlik için başvuruyu açma/kapama, başvuru tarihleri ve kontenjan girme
  - Merkezin kapalı günlerini takvime girme
  - Gelen başvuruları ve ziyaret randevularını görme
- Ziyaretçi: takvimden etkinliği seçip bilgilerini girerek başvuru yapar.
- Ziyaretçi: hiçbir etkinlik olmadan, sadece merkezi ziyaret için randevu talebi oluşturabilir.
- Duyurular (info day, kamp vb.) ve başvuru sayfaları admin tarafından açılır.
- Rol sistemi (Rüstem, 2026-11-28):
  - Site yöneticisi (super admin): tüm merkezler, kullanıcı hesapları ve
    rollerin verilmesi, tüm içerik. Lead partner'da olabilir.
  - Merkez editörü: her merkezin kendi çalışanı. Yalnızca kendi merkezinin
    etkinliklerini, takvimini, kapalı günlerini, başvurularını ve
    duyurularını/haberlerini yönetir.
- Çok dilli içerik girişi (Rüstem, 2026-11-28):
  - Her editör içeriği İngilizce ve kendi dilinde girebilir (ör. Gürcistan
    merkezi: İngilizce + Gürcüce).
  - Her dil versiyonu yalnızca o dilin sitesinde görünür: İngilizce metin
    İngilizce sitede, Gürcüce metin Gürcüce sitede.
  - İngilizce versiyon ZORUNLU, yerel dil isteğe bağlı. Her içerik
    İngilizce sitede görünür (tüm haberler İngilizce sitede toplanır).
  - Yerel dil versiyonu yoksa o dilin sitesinde İngilizcesi gösterilir.
- Arayüz referansı (Rüstem, 2026-11-28): başka bir projenin sitesindeki
  "faaliyet takvimi + başvuru formu + program seçimi" yapısı beğenildi.
  Kopyalanmayacak, daha modern ve farklı tasarlanacak; yalnızca kullanım
  şekli örnek alınacak. Ekran görüntüleri: docs/referans/
  - Takvim listesi: her etkinlikte durum etiketi (Başvurular Açık), tarih,
    etkinlik adı, merkez, süre ve "Başvuru Yap" butonu
  - Başvuru formu: kurum/kişi bilgileri (ad soyad veya kurum adı, telefon,
    e-posta, ülke, şehir — il/ilçe yerine) + etkinlik detayları (etkinlik seçimi, katılımcı
    sayısı, notlar); zorunlu alanlar kırmızı yıldızla işaretli
  - Etkinlik seçimi açılır listesi: "Etkinlik adı / Merkez · süre"

### Kaynaklardan notlar (Claude, 2026-11-28)
- Proje dönemindeki planlanan uygulama aralığı (Project Time Plan): All4Nature Day ve All4Nature Camp = Period 4 - Period 6 (proje ayları 13-24); Joint International Nature Camp = Period 6 (ay 21-24). (Kaynak: BSB00963_V2.0.pdf, s.53, s.71)
- All4Nature camps: "organized in each country five times for groups of 25 children"; her kampta pratik saha gezisi ve temizlik etkinliği var. (Kaynak: s.53-54)
- All4Nature Days: "more than 125 children per country will be reached". (Kaynak: s.53)
- Joint International Nature Camp: "5 days international joint camp for young people will be organized sequentially in Malko Tarnovo, BG and Igneada, TR. The camp will bring together 5 students and around 2 staff members from each participating country, totaling 35 participants." (Kaynak: s.54)
- Formda geçen etkinlik temaları: Habitat Detectives, For the love of Trees, Circle of Life, Climate change effects, Conservation hero, Living Forests and Rivers. (Kaynak: s.48)
