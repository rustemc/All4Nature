# Kişisel veri kararları (KVKK / GDPR)

> Bu dosya teknik karar kaydıdır, hukuki metnin kendisi değildir.
> Nihai aydınlatma metnini kurumun idari/hukuk birimine onaylatmak gerekir.

> Kapsam notu (Claude, 2026-11-28): Kaynaklarda (başvuru formu, afiş,
> görünürlük kılavuzu) kişisel veri işleme, KVKK/GDPR veya saklama süresi
> hakkında bilgi YOK. Aşağıda doldurulanlar yalnızca kurum bilgileri ve
> Rüstem'in 2026-11-28 kararlarıdır. Hukuki kararlar boş bırakıldı.

## Veri sorumlusu
- Kurumun tam resmi adı: T.C. Tarım ve Orman Bakanlığı Doğa Koruma ve Milli Parklar Genel Müdürlüğü 1. Bölge Müdürlüğü (Republic of Türkiye Ministry of Agriculture and Forestry General Directorate of Nature Conservation and National Parks, 1st Regional Directorate) — veri sorumlusu Lead Partner (Rüstem, 2026-11-28)
- Adres: Buyukdere Blvd. Fatih Orman Kamps. No:265 Sariyer, 34453 Istanbul (Rüstem onayladı, 2026-11-28)
- İletişim (KVKK başvuruları için e-posta): Lead Partner'ın site yöneticisi/editörünün kullanacağı kurumsal e-posta (Rüstem, 2026-11-28) — adres henüz belli değil [DOĞRULA]
- Varsa VERBİS kaydı durumu:

(Kaynak: BSB00963_V2.0.pdf, s.2, s.8)

## Toplanan veriler (en az veri ilkesi)
| Alan | Zorunlu mu | Neden gerekli |
|---|---|---|
| Ad soyad / kurum (okul) adı | evet | başvuru sahibinin kimliği |
| Telefon | evet | etkinlik / ziyaret bilgilendirmesi |
| E-posta | hayır | yazılı bilgilendirme |
| Ülke | evet | hangi merkeze yönlendirileceği |
| Şehir | evet | hangi merkeze yönlendirileceği |
| Etkinlik veya "merkez ziyareti" seçimi | evet | kontenjan planlaması |
| Tercih edilen tarih (yalnızca ziyaret randevusunda) | evet | ziyaret planlaması |
| Katılımcı sayısı | hayır | grup başvurularında planlama |
| Notlar | hayır | başvuranın kendi beyanı |
| "18 yaşından büyüğüm / kurum adına başvuruyorum" onayı | evet | çocukların kişisel verisi alınmaz, yalnızca katılımcı sayısı (GDPR m.8) |
| Aydınlatma metni onay kutusu (önceden işaretli değil) | evet | açık rıza |

(Kaynak: Rüstem'in 2026-11-28 kararları ve gönderdiği referans form — docs/referans/ornek-basvuru-formu.png; il/ilçe yerine ülke/şehir)

TOPLANMAYACAK: TC kimlik no, doğum tarihi, ev adresi, sağlık bilgisi,
özgeçmiş/dosya yüklemesi.

Sistem tarafından otomatik tutulanlar: kayıt tarihi-saati, KVKK onay
tarihi-saati, IP adresi (yalnızca spam/kötüye kullanım tespiti için).

### Erişim ve rol kuralları (Rüstem, 2026-11-28)
- Merkez editörü yalnızca KENDİ merkezine yapılan başvuruları ve ziyaret
  randevularını görebilir, dışa aktarabilir ve silebilir. Başka merkezin
  verisini göremez.
- Site yöneticisi (Lead Partner) tüm merkezlerin başvurularını görebilir ve
  kullanıcı hesaplarını/rolleri yönetir.
- Yeni başvuruda HEM başvurulan merkezin editörüne HEM Lead Partner'ın
  site yöneticisine e-posta bildirimi gider; bu e-postada kişisel veri olmaz,
  yalnızca "yeni başvuru var" + panel linki (CLAUDE.md kuralı).
- Başvuran e-posta girdiyse kendisine bilgilendirme amaçlı onay
  (confirmation) e-postası gider: başvurunun alındığı, etkinlik/merkez,
  tarih ve iletişim bilgisi. Güzel, sade bir HTML şablonu olacak. Yalnızca
  başvuranın kendi girdiği bilgiler kendisine gönderilir. (Rüstem, 2026-11-28)
- Sistem Avrupa'daki (GDPR) kurallara da uygun olacak; ortaklar Bulgaristan
  ve Romanya'da (AB) bulunuyor. (Kaynak: BSB00963_V2.0.pdf, s.7)

## Amaç ve hukuki sebep
- Amaç: eğitim/etkinlik başvurularının alınması ve katılımcılarla iletişim
- Hukuki sebep: ilgili kişinin açık rızası (form üzerindeki onay kutusu)

## Saklama süresi
- Karar: başvurular, etkinlik / ziyaret tarihi geçip kullanılmaz hale geldikten sonra en geç 6 ayda bir yapılan periyodik silmede silinir (Rüstem, 2026-11-28)
- GÜNCEL KARAR (Rüstem, 2026-11-28): Etkinlik / ziyaret tarihi geçtikten
  sonra veri artık kullanılmıyorsa silme geri sayımı başlar; sistem 6 ayda
  bir periyodik silme yapar ve bu kayıtları siler. Silme kayıtları (kişisel
  veri içermeyen log) 3 yıl tutulur. Silme talepleri 30 gün içinde
  cevaplanır.
- Silme yöntemi (Aşama 5b, 2026-11-29): tarihten 150 gün sonra otomatik silme (onaylılar ad+tarih ile denetim arşivinde kalır, iletişim bilgisi silinir; bkz. kararlar.md) (app/tools/purge.php, ayda bir cron) + panelden tek tek / toplu silme + veritabanı yedeklerinin de
  aynı süre sonunda silinmesi
- Silme sorumlusu:

## Aktarım
- Veri üçüncü kişilerle paylaşılıyor mu: [hayır / evet ise kiminle, neden]
- Veri işleyen: hosting firması [adı], veri merkezi [ülke]
- Hosting firmasıyla yazılı veri işleyen taahhüdü/sözleşmesi var mı:

> KARAR (Rüstem, 2026-11-28): Veriler tek bir sitede (Türkiye'deki
> hosting) tutulur; ortak merkezlerin editörleri bu siteye giriş yaparak
> yalnızca kendi merkezlerinin başvurularını görür. Toplanan veri basit
> iletişim bilgisi olduğu için ayrıntılı hukuki süreç şimdilik
> gerekli görülmedi.
>
> Not (Claude): Başvuru verisi, başvurulan merkezin bulunduğu ülkedeki ortak
> kuruma (BG, GE, MD, RO) ulaşır. Bu KVKK m.9 kapsamında yurt dışı aktarım
> olabilir; düzenli bir aktarım olduğu için açık rıza tek başına yeterli
> görünmüyor (bkz. "İnternet araştırması"). Rüstem'in kararıyla şimdilik
> ayrı bir hukuki süreç yürütülmüyor; ileride gerekirse bu not hatırlatma olarak duruyor.

## İnternet araştırması (Claude, 2026-11-28)
> Kaynaklar/ klasöründe değil; resmî sitelerden okundu. Hukuki görüş
> değildir, kurumun hukuk birimine teyit ettirilmeli. [DOĞRULA]

**Saklama ve silme (KVKK)**
- Kanun sabit saklama süresi vermez. Veri sorumlusu, işleme amacı için
  gerekli azami süreyi "kişisel veri saklama ve imha politikası"nda belirler.
  VERBİS'e kayıt yükümlüsü olan veri sorumluları bu politikayı hazırlamak
  zorundadır.
- Periyodik imha aralığını veri sorumlusu belirler; "Bu süre her halde altı
  ayı geçemez."
- Yapılan tüm silme/imha işlemleri kayıt altına alınır ve en az üç yıl saklanır.
- İlgili kişinin silme talebi en geç otuz gün içinde sonuçlandırılır.
(Kaynak: https://www.kvkk.gov.tr/Icerik/5441/KISISEL-VERILERIN-SILINMESI-YOK-EDILMESI-VEYA-ANONIM-HALE-GETIRILMESI-HAKKINDA-YONETMELIK — m.5, 7, 11, 12)

**Saklama (GDPR)**
- GDPR de sabit süre vermez; veri sorumlusu süreyi amaca göre belirler ve
  gerekçelendirir, veri "ne olur ne olmaz" diye süresiz tutulamaz. Saklama
  süreleri politikası önerilir.
(Kaynak: https://ico.org.uk/for-organisations/uk-gdpr-guidance-and-resources/data-protection-principles/a-guide-to-the-data-protection-principles/storage-limitation/ — UK GDPR rehberi, AB GDPR m.5(1)(e) ile aynı ilke)

**Sitede bunun karşılığı (karar, Rüstem 2026-11-28)**
- Etkinlik / ziyaret tarihi geçmiş ve artık kullanılmayan başvurular
  periyodik silmede silinir.
- Sistem en fazla 6 ayda bir otomatik silme çalıştırır.
- Her silme işlemi kişisel veri içermeyen bir kayda (log) yazılır ve bu
  kayıt en az 3 yıl tutulur.
- Panelden tek tek silme (ilgili kişinin talebi için) mevcut.

**Yurt dışına aktarım (KVKK m.9, 01.06.2024'ten itibaren)**
- Sıra: (1) Kurul'un yeterlilik kararı, (2) yoksa uygun güvenceler, (3) o da
  yoksa sınırlı "arızi" haller.
- Uygun güvencelerden biri: yurt dışındaki kamu kurumu ile Türkiye'deki kamu
  kurumu arasında uluslararası sözleşme niteliğinde olmayan anlaşma + Kurul
  izni. Diğeri: Kurul'un standart sözleşmesi + Kurul'a bildirim.
- Açık rıza artık yalnızca arızi haller içinde sayılıyor; arızi haller
  "düzenli olmayan, süreklilik göstermeyen ve nadiren gerçekleşen"
  aktarımlar için geçerli.
- Bu proje için anlamı: Ortakların çoğu kamu kurumu (APA, DDBRA, Malko
  Tarnovo, Prutul de Jos), VeM bir STK. Başvuruların ortak merkezlere düzenli
  aktarımı için hangi yolun kullanılacağına hukuk birimi karar vermeli.
(Kaynak: https://www.kvkk.gov.tr/Icerik/2053/Yurtdisina-Aktarim)

**VERBİS**
- Kurul kararlarıyla bazı veri sorumluları (ör. çalışan sayısı 50'den az ve
  mali bilançosu 100 milyon TL'den az olanlar) VERBİS kaydından muaf.
  Kamu kurumlarının durumu bu sayfada yazmıyor; LP'nin Bakanlık bünyesinde
  zaten kayıtlı olup olmadığı hukuk birimine sorulmalı.
(Kaynak: https://www.kvkk.gov.tr/Icerik/8388/KAMUOYU-DUYURUSU)

**Çocuklar (GDPR m.8)**
- Madde 8, doğrudan çocuğa sunulan bilgi toplumu hizmetlerinde rızaya
  dayalı işleme için geçerli. Varsayılan yaş 16; üye devletler 13'e kadar
  düşürebilir. Altında veli rızası gerekir.
- Sitede: Form yalnızca yetişkin (veli, öğretmen) veya okul/kurum tarafından
  doldurulur; çocukların kişisel bilgisi alınmaz, yalnızca katılımcı sayısı.
  Formda "18 yaşından büyüğüm / kurum adına başvuruyorum" onayı var.
(Kaynak: https://gdpr-info.eu/art-8-gdpr/)

## İlgili kişinin hakları
Başvuru sahibi; verisinin işlenip işlenmediğini öğrenme, düzeltme, silme
ve rızasını geri çekme hakkına sahiptir. Bu talepler [e-posta adresi — LP
site yöneticisinin kurumsal e-postası, henüz belli değil]
üzerinden karşılanır. Talebi karşılayacak kişi: Lead Partner site yöneticisi
(Rüstem, 2026-11-28). Talep 30 gün içinde cevaplanır.

## Programın kişisel veri / rıza metni (Rüstem'in ilettiği, 2026-11-28, birebir)
> KARAR (Rüstem, 2026-11-28): Bu metin sitedeki başvuru formunda, onay
> kutusunun yanında gösterilir. İngilizce sitede aşağıdaki İngilizce
> çeviri, Türkçe sitede Türkçe metin kullanılır.
> Bu metin programın (MA/JTS) kişisel veri bilgilendirme + rıza metnidir;
> LP'nin kendi aydınlatma metni (kvkk.php) ayrıca bulunur.

"Lütfen bu formu imzalayarak Interreg NEXT BLACK SEA BASIN PROGRAMME 2021-2027 – Interreg NEXT Karadeniz Havzasında Sınır Ötesi İşbirliği Programı 2021-2027'nin kişisel verilerinizi işlemesine izin verdiğinizi unutmayın. Ayrıca, etkinlik sırasında çekilen fotoğraflar ve / veya videolar sosyal medyada, programın web sitesinde ve programın iletişim ve bilgilendirme faaliyetleri için kullanılabilir.
Kişisel Verilerin toplanması, işlenmesi ve saklanması, projelerin uygulanması ve izlenmesi, amaçlarının yerine getirilmesi ve aynı zamanda arşivleme ve istatistiksel amaç için, kişisel verilerin bütünlüğünü ve gizliliğini sağlamak için gerekli tüm teknik ve idari tedbirler amaçlarla yerine getirilmesi 679/2016 sayılı Yönetmelik hükümlerine göre yapılır.
Buradaki kişisel veri yalnızca MA / JTS tarafından projelerin performans, yönetim ve izlenmesi amacıyla işlenecek ve ayrıca 232/2014 sayılı Tebliğ kapsamında Avrupa Parlamentosu ve Avrupa Komşuluk Enstrümanı'nı finanse edilen sınır ötesi işbirliği programlarının uygulanması için özel hükümler içeren 18 Ağustos 2014 tarih ve 897/2014 sayılı AB  Komisyon Uygulama Yönetmeliğinin 33 üncü maddesi uyarınca izleme veya inceleme görevlerinden sorumlu organlara veya MA tarafından yetkilendirililen herhangi bir organa / kuruma iletilebilir."

**İngilizce (Claude çevirisi, Rüstem'in talebiyle, 2026-11-28 — programın
resmî İngilizce metni bulunursa onunla değiştirilmeli [DOĞRULA])**

"Please note that by submitting this form you agree to the processing of your personal data by the Interreg NEXT Black Sea Basin Programme 2021-2027. In addition, photos and/or videos taken during the event may be used on social media, on the Programme website and for the Programme's communication and information activities.
The collection, processing and storage of personal data for the implementation and monitoring of projects, the fulfilment of their objectives, as well as for archiving and statistical purposes, with all technical and organisational measures necessary to ensure the integrity and confidentiality of personal data, are carried out in accordance with the provisions of Regulation (EU) 2016/679.
The personal data herein will be processed only by the MA/JTS for the purposes of performance, management and monitoring of the projects, and may also be transmitted to the bodies responsible for monitoring or audit tasks, or to any body/institution authorised by the MA, in accordance with Article 33 of Commission Implementing Regulation (EU) No 897/2014 of 18 August 2014 laying down specific provisions for the implementation of cross-border cooperation programmes financed under Regulation (EU) No 232/2014 of the European Parliament and of the Council establishing a European Neighbourhood Instrument."

> KARAR (Rüstem, 2026-11-28): Web formunda imza değil onay kutusu olduğu
> için İngilizce metinde "by signing this form" yerine "by submitting this
> form" kullanılır. 897/2014 sayılı yönetmelik
> 2014-2020 dönemine ait; programın 2021-2027 için güncel metni olup
> olmadığı JTS'ye sorulabilir.

## Ziyaretçi istatistikleri ve çerezler (Rüstem, 2026-11-28)
- Google Analytics kullanılacak (ücretsiz, ayrıntılı istatistik).
- Basit bir çerez bandı: "Kabul et / Reddet". Analytics yalnızca "Kabul et"
  denirse yüklenir (GDPR gereği). Zorunlu çerez yalnızca oturum çerezi.
- Footer'da "Total visitors" sayacı (programın isteği; örnek:
  https://step2cleanplan.com/). Karar (Rüstem onayladı): sayaç Analytics'ten değil, sitenin
  kendi veritabanından sayılır; çerez kullanmaz, IP adresi saklanmaz
  (yalnızca günlük, geri çevrilemez özet/hash ile tekrar sayım önlenir).
  Böylece çerezi reddedenler de sayılır ve Google API anahtarı gerekmez.

## Sitede bulunması gerekenler
- [ ] Aydınlatma metni sayfası (kvkk.php) ve formdan ona link
- [ ] Formda açık rıza onay kutusu (önceden işaretli OLMAYACAK)
- [ ] Onay tarihinin veritabanına kaydı
- [ ] Çerez bilgilendirmesi (analiz aracı kullanılacaksa zorunlu) — Google Analytics kullanılacak, çerez bandı gerekli
- [ ] Panelde yetkili kişi sayısı sınırlı, her kişiye ayrı hesap
- [ ] HTTPS zorunlu
- [ ] Veri ihlali durumunda ne yapılacağının yazılı olması

## Çeviri notu
Avrupa'dan katılımcı olacaksa aydınlatma metninin İngilizce ve
[ilgili dil] çevirisi de sitede bulunmalı.

> Sitenin dilleri (Rüstem, 2026-11-28): İngilizce (ana dil), Türkçe,
> Bulgarca, Romence, Gürcüce. Aydınlatma metni İngilizce zorunlu, diğer
> diller çeviri olarak eklenecek.
