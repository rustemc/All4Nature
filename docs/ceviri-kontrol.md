# Çeviri kontrol listesi (tr, bg, ro, ka)

Sitenin arayüz metinlerini (menüler, formlar, e-postalar, gizlilik sayfası) Claude
çevirdi (Rüstem'in kararı, 2026-11-29). Ana dili o dil olan bir ortak çalışanı
**yayından önce** bir kez okumalı. Bu dosya kimin neyi kontrol edeceğini ve
düzeltmelerin nasıl geri geleceğini anlatır.

## Hangi dosyalar

| Dil | Dosya | Kontrol edecek ortak |
|---|---|---|
| Türkçe (tr) | `site/app/lang/tr.php` | Lead Partner (1. Bölge Müdürlüğü) |
| Bulgarca (bg) | `site/app/lang/bg.php` | Malko Tarnovo Belediyesi |
| Romence (ro) | `site/app/lang/ro.php` | DDBRA (Romanya); isterse Verde e Moldova / Prutul de Jos da bakabilir |
| Gürcüce (ka) | `site/app/lang/ka.php` | APA (Gürcistan) — **mutlaka**; Gürcüce en riskli çeviri |

Yönetim paneli yalnızca İngilizce olduğu için çevrilmez (`lang/admin.php`).
Panelden girilen içerik (haber, etkinlik) bu dosyalarda değildir; onu editörler
kendi dillerinde girer.

## Ortaklara ne gönderilecek

PHP dosyası yerine Excel'de açılan bir tablo gönderilir. Tabloyu üretmek için
(Laragon'da "Terminal" düğmesi, `site` klasöründe):

```
php app/tools/translation_sheet.php ka > ceviri-kontrol-ka.csv
```

Tabloda 4 sütun var: anahtar (dokunulmaz), İngilizce metin, çeviri ve boş
"Correction" sütunu. Ortak yalnızca yanlış bulduğu satırın "Correction"
sütununa doğrusunu yazar ve dosyayı geri gönderir.

Gelen düzeltmeleri `lang/xx.php` dosyasına Claude işler; anahtar adları aynı
kaldığı sürece başka hiçbir dosya değişmez.

## Özellikle bakılması gereken metinler

Bunlar resmî/hukuki metinler; normal arayüz metninden daha dikkatli okunmalı:

| Anahtar | Ne | Durum |
|---|---|---|
| `footer.funding` | Fon ibaresi (co-financed by the EU) | tr, bg, ro, ka: **Claude çevirisi**. Programın resmî çevirisi bulunursa onunla değiştirilir. |
| `footer.disclaimer` | Program sorumluluk reddi | tr, bg, ro, ka: **Claude çevirisi**. Aynı şekilde. |
| `book.consent_programme` | Programın kişisel veri / rıza metni (formda) | tr: programın Türkçe metni birebir, tek fark "imzalayarak" → "göndererek" (form imzalanmadığı için). bg, ro, ka: **Claude çevirisi**. |
| `privacy.*` | Gizlilik sayfası | Hepsi Claude çevirisi; ayrıca hukuki kontrol bekliyor (docs/eksikler.md). |
| `mail.confirm_*` | Başvurana giden onay e-postası | Claude çevirisi. |

Programın (Interreg NEXT Black Sea Basin) bu metinlerin resmî bg/ro/ka/tr
çevirisini yayımlamış olması mümkün; ortaklara bunu da sormak iyi olur.
Resmî çeviri gelirse Claude çevirisinin yerine o konur.

## Bilinen tercihler (ortaklar sorarsa)

- Menüde yer darlığı nedeniyle kısa adlar kullanıldı:
  bg `nav.centers` = "Центрове", ka `nav.about` = "პროექტი",
  ka `nav.centers` = "ცენტრები". Daha iyi bir kısa ad önerilebilir; çok uzun
  olursa menü masaüstünde iki satıra iner (logo hiç küçülmez).
- Kurum ve merkez adları (ör. "Mtirala National Park") veritabanından gelir,
  bu dosyalarda değildir.

## Durum

| Dil | Kontrole gönderildi | Düzeltmeler geldi | İşlendi |
|---|---|---|---|
| tr | – | – | – |
| bg | – | – | – |
| ro | – | – | – |
| ka | – | – | – |
