# Devir dosyası (yeni Claude hesabı için)

> Bu dosya, All4Nature projesini başka bir Claude hesabında kaldığı yerden sürdürmek içindir.
> Yeni hesaptaki Claude bu dosyayı baştan sona okursa kimseye soru sormadan devam edebilmelidir.
> Hazırlanma tarihi: 2026-12-13. Şifre, SMTP parolası, anahtar ve ortak kişilerin kişisel bilgisi
> bu dosyada YOKTUR (gizli bilgilerin tek yeri `config.php`, depoya girmez).

Bu dosya ile birlikte okunacaklar (tekrar yazılmadı, bağlantı olarak verildi):

- [CLAUDE.md](../CLAUDE.md): projenin kalıcı kuralları (teknoloji, güvenlik, roller, KVKK, kod düzeni)
- [docs/kararlar.md](kararlar.md): alınan tüm teknik kararlar
- [docs/eksikler.md](eksikler.md): kaynaklarda bulunamayan bilgiler, açık sorular
- [docs/yayina-alma.md](yayina-alma.md): sunucuya taşıma rehberi (cPanel)
- [docs/kvkk.md](kvkk.md), [docs/ceviri-kontrol.md](ceviri-kontrol.md), [docs/sunucu.md](sunucu.md)
- [docs/devir-hafiza.md](devir-hafiza.md): eski hesabın ayrıntılı proje hafıza notları (derlenmiş)
- [docs/skills/](skills/): 6 özel yetenek (skill) metni

---

## 1. Proje özeti

All4Nature (BSB00963, Interreg NEXT Black Sea Basin) projesi için çok dilli tanıtım sitesi ve
etkinlik takvimi / başvuru / ziyaret randevusu sistemi. Lead Partner: T.C. Tarım ve Orman Bakanlığı
DKMP 1. Bölge Müdürlüğü. 6 ortak (TR, BG, GE, MD, RO). Site proje bittikten sonra da yaklaşık 10 yıl
merkezlerin rezervasyon sistemi olarak çalışacak; bakımı tek kişi (Rüstem, üniversite 1. sınıf
öğrencisi, C diline yeni başladı; HTML/CSS/PHP/SQL bilmiyor) yapacak. Bu yüzden kod sade ve
anlaşılır olmalı, yeni terim parantezle açıklanmalı.

Teknoloji (sabit): PHP 8.1-8.4, MySQL/MariaDB, yalnızca PDO + prepared statement, framework/CMS yok,
Composer yok (yalnızca PHPMailer elle), Bootstrap 5.3 yerel dosya, vanilla JS. Hedef: cPanel'li
paylaşımlı hosting (root/SSH yok). Geliştirme: Windows + Laragon.

Depo: https://github.com/rustemc/all4nature (özel). Not: bir dönem `All4Nature` adıyla da
anıldı (büyük/küçük harf farkı); aynı depo.

## 2. Yapılanlar (hepsi main'e merge edildi)

| PR | İçerik |
|----|--------|
| #2 | Aşama 2+3: yönetim paneli girişi, roller, kullanıcılar; takvim, etkinlikler, kapalı günler, ziyaret saatleri, merkez bilgileri, haberler, Resources |
| #3 | Aşama 4: etkinlik başvurusu + ziyaret formu, PHPMailer e-postaları (dev'de log), Başvurular paneli, şifre sıfırlama, /privacy, ortak logoları, tr/bg/ro/ka çevirileri |
| #4 | Yönetim panelinin 5 dile çevirisi (oturumda tutulan dil düğmesi) |
| #5 | Koyu tema (OS'i izler + ay/güneş düğmesi, çerezsiz) |
| #6 | Başvurana Confirmed/Cancelled durum e-postası (kendi dilinde, değişimde bir kez) |
| #7 | Kontrast düzeltmeleri (/visit tarih ikonu, footer ortak adları) |
| #8 | Formlarda canlı alan doğrulaması (kırmızı/yeşil) |
| #9 | Aşama 5a güvenlik: CSP + başlıklar, oturum 30 dk boşta / 8 sa tavan, yükleme beyaz listesi |
| #10 | Aşama 5b: kişisel veri silme (purge.php) + denetim arşivi + Veri saklama sayfası |
| #11 | Aşama 5c: çerezsiz ziyaretçi sayacı + yalnızca onayla yüklenen Google Analytics |
| #12 | Aşama 6: yayına alma rehberi + PUBLIC_DIR düzeltmesi |

Sitenin ayrıntılı yapısı ve kararlar için aşağıdaki "Proje hafızası" bölümüne (MEMORY.md) bak.

## 3. Önemli kararlar (kısa)

- Dil: İngilizce ana dil; tr, bg, ro, ka. Panel içeriğinde İngilizce zorunlu, yerel dil isteğe bağlı,
  eksikse İngilizceye düşer. Arayüz çevirilerini Claude yapar, ortaklar kontrol eder.
- Logo sol üstte, Program logosu (BLACK SEA AND LOGO.jpeg) aynen, arka planı beyaz kalır, küçülmez.
- Roller: site yöneticisi (Lead Partner) hepsini görür; merkez editörü yalnızca kendi merkezini.
- Kişisel veri: en az veri; 150 gün sonra silme/arşiv (Onaylı kayıtlarda ad/kurum, merkez, tarih,
  sayı, ülke 2033-12-31'e kadar denetim arşivi; kesin süre JTS'e sorulacak).
- GA yalnızca çerez bandında Accept ile; sayaç sitenin kendi veritabanında, IP saklamadan.
- Üretim modu (`env=production`) SSL ister; önce HTTPS, sonra yönetim paneli.
- Alan adı, hosting, GA hesabı, slogan henüz yok; ısrar etme (kullanıcı kararı).

## 4. Laragon yerel kurulum (kullanıcının bilgisayarı)

- Git klonu: `C:\laragon\www\all4nature-git` (main dalında). Junction: `C:\laragon\www\a4n-pr3`
  → `all4nature-git\site`. Adres: http://a4n-pr3.test
- Eski kopya `C:\laragon\www\all4nature` (git değil, "All4Nature Website\site" klasörüne junction).
  Dokunulmadı; ne yapılacağı kullanıcıya sorulacak. Asla silme/taşıma.
- İki kopya da aynı veritabanını kullanır: `all4nature` (kullanıcı root, şifresiz).
- Yedekler: `C:\laragon\yedek\`. Mail logu: `C:\laragon\www\all4nature-git\site\app\logs\mail.log`.
- Kullanıcı komutları kendisi Laragon Terminal'de (cmder) çalıştırır; komutlar tek tek verilir.
- Kullanıcı OneDrive KULLANMAZ (bir keresinde kaynaklar/ dosyaları kayboldu): kullanıcı dosyalarını
  silme/taşıma, yazmadan önce yeniden oku.

## 5. Test durumu

Test edildi (bulutta: PHP 8.3 + MariaDB 10.11 + Apache/php -S + Playwright, ve kullanıcının Laragon'unda
her merge öncesi): giriş/roller, CSRF, formlar, e-posta (log modu), tüm sayfalar 5 dilde, kontrast
taraması (11 sayfa x 4 tema), purge kuru çalışma ve gerçek çalışma, sayaç, güvenlik başlıkları,
iki yükleme düzeni (PUBLIC_DIR).

Test EDİLMEDİ: gerçek SMTP, gerçek HTTPS/cPanel/cron, gerçek GA hesabı, başka PHP sürümleri ve
MySQL 8, gerçek telefonlar ve ekran okuyucu, Safari/Firefox, etkinlik başvuru formunun tarayıcıda
canlı kontrolleri.

## 6. Açık işler (sırayla, aynı anda tek thread)

1. SIRADAKİ: yayından önce son güvenlik incelemesi (Opus 5.5). Kullanıcının "devam" demesi bekleniyordu.
   İlk kullanımda `contrast-scan` yeteneği gerçek siteye karşı denenebilir.
2. Hosting alındıktan sonra: gerçek e-posta (SMTP + SPF/DKIM/DMARC), SSL, cron, telefon testleri.
3. Ortaklar çevirileri kontrol edecek (docs/ceviri-kontrol.md; Gürcüce için APA).
4. JTS'e sor: belge saklama süresi (config `archive_until`).
5. Sulina sokak adresi bilinmiyor. Alan adı, hosting, GA hesabı ertelendi.

## 7. Yeni hesapta kullanıcının yapacakları

1. Yeni Claude hesabında GitHub'u bağla (https://claude.ai/connect-github) ve özel depo
   `rustemc/all4nature` için Claude GitHub App'ine erişim ver
   (https://github.com/apps/claude/installations/select_target).
2. Yeni bir proje oluştur, depoyu ekle.
3. Proje talimatına aşağıdaki "Proje talimatı" bölümünü yapıştır.
4. Proje hafızasına "Proje hafızası (MEMORY.md)" bölümünü yapıştır (ya da ilk mesajda bu dosyayı
   okumasını iste; ayrıntılı notlar docs/devir-hafiza.md içinde).
5. 6 yeteneği yükle: her `docs/skills/<ad>/SKILL.md` için Ayarlar > Yetenekler (Skills) > yeni yetenek
   (ya da yeni hesapta bir Claude'dan `propose_skills` ile kart istemek: "docs/skills altındaki 6 SKILL.md
   dosyasını yetenek olarak öner"). Adlar: solo-dev-project-workflow, eu-funded-project-website,
   consent-analytics-visitor-counter, multilingual-ui-translation, contrast-scan, data-collection-forms.
   Not: yalnızca SKILL.md metni taşınır; başka dosya yok.
6. İlk mesaj önerisi: "docs/devir.md dosyasını oku ve kaldığımız yerden devam et."

Merge kuralı: kullanıcı açıkça "merge et" demeden hiçbir PR merge edilmez.

## 8. Laragon güncelleme komutları (PR merge edildikten sonra)

Klasör: `C:\laragon\www\all4nature-git`. Neden: devir dosyaları (yalnızca docs/) bilgisayara insin.
Bu PR kod/veritabanı değiştirmez; yerel dosya silmez veya ezmez, veritabanı güncellemesi YOK.

Önce (dosya değiştiren komuttan önce) durumu göster:

```
cd C:\laragon\www\all4nature-git
git status
```

Çıktıyı Claude'a göster. "nothing to commit, working tree clean" ise devam:

```
git checkout main
git pull origin main
```

Beklenen: `docs/devir.md`, `docs/devir-hafiza.md`, `docs/skills/` klasörü gelir.
Bir şey değişmişse (git status temiz değilse) `git pull` komutundan önce dur ve Claude'a sor.

---

## Proje talimatı (birebir)

Yeni hesapta proje talimatı alanına yapıştır:

```
Kullanıcı Türkçe yazar; kısa ve sade Türkçe cevap ver. Kalite ve güvenlikten ödün verme; bir kural kaliteyi riske atıyorsa nedenini söyle.

ÇALIŞMA
1. Aynı anda en fazla 1 thread. Başlatmadan önce görevi, kapsamı ve önerilen modeli yaz, onay bekle.
2. Her thread'e tek, dar, bitiş ölçütü belli bir görev. Aynı işin düzeltmeleri kapsamdadır; biten thread'e yeni iş verilmez.
3. Rutin işlerde Sonnet. Güvenlik, mimari veya çözülemeyen zor hata için daha güçlü model gerekiyorsa nedenini söyle, onay iste. Çalışan thread'in modelini gereksiz değiştirme.
4. Önce proje hafızası, sonra ilgili dosyalar. Gerekmedikçe tüm depoyu tarama, aynı dosyaları tekrar okuma; kapsam genişlerse nedenini belirt.
5. Uzun komut/test çıktılarında sadece özet ve ilgili hata satırları. Ekran görüntüsü ve tarayıcı denemesi sadece gerektiğinde.
6. Aynı hata iki denemede çözülmezse dur; ne denendiğini, ne bilindiğini ve öneriyi yaz.

TEST VE KALİTE
- Her değişiklikten sonra ilgili küçük testler. Aşama sonunda geniş testler bir kez; sonra kod değişirse etkilenen testler tekrar.
- Laragon'da kullanıcının yapacağı denemeler için kısa adımlar ve beklenen sonuçlar yaz. Güvenlik ve otomatik testleri sadece kullanıcıya bırakma.
- Her raporda "test edildi", "test edilmedi", "senin denemen gerekenler" ayrı olsun. Çalıştırılmayan test geçti diye yazılmaz.

GITHUB VE LARAGON
- Onay olmadan merge yok. PR'lar kendiliğinden takibe alınmaz.
- Dosya çekme ve Laragon güncellemesini kullanıcı CMD'den yapar: komutu, klasörü ve nedenini yaz. Dosya değiştiren komuttan önce git status iste. Veritabanı güncellemesini ayrıca belirt ve önce yedek adımını yaz. Yerel dosya/veri silen veya üzerine yazan adımı açıkça uyar.

HAFIZA
Her işin sonunda proje hafızasına kısaca: yapılanlar, kararlar, ilgili dosyalar, test durumu, açık sorunlar, sıradaki iş. Eski notları güncelle.
```

## Proje hafızası (MEMORY.md, birebir)

```
# All4Nature Website

## Usage
- Working/test/GitHub rules live in project instructions (2026-11-29). Goal: finish project at same quality with less usage (esp. cache read). Closed threads are never reused.
- Models (user, 2026-11-29): Opus 5.5 (claude-opus-5-5) for status emails, Stage 5, Stage 6 and final security review. Sonnet for the rest (translation, dark mode, small fixes).
- Merge only after user explicitly says "merge et"/"merge'le".
- User gets impatient with repeated confirmations; when they say "devam", start the next queued job.

## Project
- All4Nature website (EU-funded, BSB00963, 6 partners). Files on user's PC folder "All4Nature Website" (docs/, kaynaklar/, code in site/). No live site yet. LP must host site+domain ≥10 years.
- Repo: rustemc/all4nature (private). User runs commands himself in Laragon Terminal (cmder); paste commands one per line.
- Local setup: C:\laragon\www\all4nature = junction to "All4Nature Website\site" (NOT a git repo, old copy, untouched). Git clone at C:\laragon\www\all4nature-git (on main), junction C:\laragon\www\a4n-pr3 -> all4nature-git\site, URL http://a4n-pr3.test. Both share DB `all4nature` (root, no password). Backups in C:\laragon\yedek\. Mail log: C:\laragon\www\all4nature-git\site\app\logs\mail.log. Open: what to do with old all4nature folder (ask user).
- User does NOT use OneDrive; kaynaklar/ files vanished once 2026-11-28. Never delete/move user files; re-read before writing.

## Site structure
- Public: Home, About, Nature Centers (+ /centers/<slug>), Calendar (+ event pages, Apply now), /visit, News, Resources (/r/<id>), Partners, Contact. Plain PHP + MySQL, Bootstrap, clean URLs. Dark mode: follows OS + moon/sun toggle (localStorage, no cookie; theme.js), logos on white box, public pages only.
- Admin /admin (texts in site/app/lang/admin.php): Dashboard, Events, Event types, Closed days, Visiting hours, Centers, News, Resources, Applications (/admin/bookings), Data retention (/admin/data-retention, admin only), Users (admin only), Change/forgot password. Dashboard yellow box for un-run DB updates (database/updates/).
- Applicant gets email in their language on Confirmed/Cancelled (once per change); admin "new application" notice without personal data.
- Public forms: live per-field validation (red/green + note); phone min 6 digits (same as server). "Don't write children's names" note removed (user request).
- Security (5a): CSP + headers (HSTS/COOP only on HTTPS), session 30 min idle / 8 h max, uploads only PDF/JPG/PNG, errors hidden in production. Caveat: production mode needs SSL or login breaks.
- Purge (5b): app/tools/purge.php (dry run default, --run), monthly cron at launch; 150 days after event/visit contacts deleted; Confirmed bookings keep name/org, centre, date, count, country until 2033-12-31 (audit archive; confirm exact period with JTS); others fully deleted; anonymous counts + deletion log 3 years. Staff must mark attendees Confirmed.
- Visitors (5c): footer "Site visitors" card, cookieless daily-hash counter (no IPs stored), dashboard box; GA only after Accept, ID empty until GA account exists.
- Launch guide (6): docs/yayina-alma.md (cPanel shared hosting assumed); PUBLIC_DIR fix for public_html layouts.

## Status (2026-11-30)
- Merged to main: Stages 1-4 (PR #2, #3), admin translation (#4), dark mode (#5), status emails (#6), contrast fixes (#7), live form checks (#8), Stage 5a security (#9), Stage 5b purge (#10), Stage 5c visitors/GA (#11), Stage 6 launch guide (#12). All DB updates applied on user's PC. No thread running.
- Test link (Cloudflare tunnel) thread closed 2026-11-30 at user's request; steps were given, no Gmail SMTP.
- Not tested: real SMTP, real HTTPS/cPanel/cron, real GA account, other PHP versions/MySQL 8, real phones/screen reader, Safari/Firefox, event apply form live checks in browser.

## Skills (2026-11-30)
- User SAVED all 6 account skills: solo-dev-project-workflow, eu-funded-project-website, consent-analytics-visitor-counter, multilingual-ui-translation, contrast-scan, data-collection-forms. Drafts in /mnt/project-files/skill-drafts/. Don't re-propose; future improvements go as edits.

## Open work (queue, one thread at a time)
1. NEXT: final security review before launch — Opus 5.5. Offered; waiting for user's "devam".
2. After hosting: real email, SSL, cron, phone testing.
- Translation review by partners (docs/ceviri-kontrol.md; APA checks Georgian). Funding sentence/disclaimer, centre names, theme.toggle, status email texts, visitor counter label are Claude translations.
- Ask JTS: exact document retention period (archive date in config).
- Sulina street address unknown. Domain, hosting, GA account deferred (don't push). Slogan TBD.

## Decisions
- English first; English mandatory per entry, local optional, fallback to English. Claude does UI translations.
- Logo top-left (BLACK SEA AND LOGO.jpeg), never shrinks; menu wraps below. Footer: co-financing sentence + disclaimer, 6 partner logos linking to partner sites, own visitor counter. GA only after cookie consent.
- Contact: institutional emails/phones only. Map links go to investment addresses from BSB00963.
- Overnight capacity only at Yıldız Dağı (26+3) and Malko Tarnovo (12).
- Roles: site admin (LP) sees all; centre editor edits own centre only. Notification emails carry no personal data.
- Admin UI: same look as public site, plain-language helper text, real buttons, 24h times. Lockout 2 min after 5 failures. Default English + optional tr/bg/ro/ka switcher.
- Emails: dev mode writes to logs/mail.log only; real sending via SMTP at launch.
- Data: LP controller; requests answered in 30 days; retention as in Purge (5b) above.
- Homepage light, not crowded. User finds fully white site too bright → dark mode added.
```
