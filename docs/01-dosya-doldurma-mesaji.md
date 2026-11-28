# Claude Code'a: docs dosyalarını kaynaklardan doldurma mesajı

> Önce kaynak belgeleri proje klasöründeki kaynaklar/ içine koy.
> Sonra bu mesajı Claude Code'a yapıştır.

---

docs/ klasöründeki şablon dosyaları, kaynaklar/ klasöründeki belgelerden
yararlanarak doldurmanı istiyorum. Önce tüm kaynakları oku, sonra başla.

## Kurallar
1. Yalnızca kaynaklarda GEÇEN bilgiyi yaz. Bilgi yoksa şablondaki boşluğu
   olduğu gibi bırak ve docs/eksikler.md dosyasına soru olarak ekle.
   Tahmin yürütme, uydurma, "örnek olsun diye" metin yazma.
2. Dosyaların başlık yapısını, tablolarını ve sıralamasını değiştirme;
   sadece boşlukları doldur.
3. Emin olmadığın her bilginin yanına [DOĞRULA] yaz.
4. Doldurduğun her bölümün sonuna kaynağını ekle:
   (Kaynak: dosya-adi.pdf, s.3)
5. Resmî proje metinlerini (proje amacı, fon beyanı, kurum adı, ortak adları)
   yeniden yazmaya veya süslemeye çalışma, birebir aktar. Kısaltman
   gerekiyorsa önce bana sor.
6. Çeviri YAPMA. İngilizce ve Bulgarca metinler sonra eklenecek; sadece
   hangi metinlerin çevrilmesi gerektiğinin listesini çıkar.
7. kaynaklar/ içindeki dosyaları değiştirme, taşıma veya silme — sadece oku.
8. sunucu.md'ye şifre, SMTP şifresi veya API anahtarı YAZMA. Kaynaklarda
   böyle bir bilgi görürsen dosyaya yazma, bana haber ver.
9. Kaynaklarda kişisel veri (katılımcı listesi, telefon, e-posta) görürsen
   docs dosyalarına taşıma; sadece bana "burada kişisel veri var" diye bildir.

## Sıra — her dosyadan sonra DUR, onayımı al
1. docs/icerik-tr.md
2. docs/kurslar.md
3. docs/kvkk.md
4. docs/sunucu.md (hosting henüz alınmadıysa yalnızca bilinenler)

## Her dosya bitince bana ver
- Neyi doldurdun (kısa liste)
- Neyi boş bıraktın ve neden
- Bana sorduğun sorular (bunları docs/eksikler.md'ye de yaz)

En sonunda docs/kararlar.md dosyasına tek satır ekle:
"[tarih] — docs dosyaları şu kaynaklardan dolduruldu: [dosya adları]"
