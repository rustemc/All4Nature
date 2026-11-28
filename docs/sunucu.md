# Sunucu ve ortam bilgileri

> DİKKAT: Bu dosyaya ŞİFRE, API anahtarı veya SMTP şifresi YAZMA.
> Gizli bilgilerin tek yeri config.php'dir (ve o dosya .gitignore'dadır).
> Buraya sadece "hangi sağlayıcı, hangi sürüm, hangi yöntem" bilgisi yazılır.

## Geliştirme ortamı (kendi bilgisayarım)
- İşletim sistemi: Windows
- Yerel sunucu paketi: Laragon / XAMPP  →  seçtiğim: Laragon (Kaynak: CLAUDE.md)
- PHP sürümü (yerel): 8.3.37 (Rüstem, 2026-11-28)
- MySQL / MariaDB sürümü (yerel): MySQL 8.4.3; Apache 2.4.71; Mailpit 1.22.3 (yerel e-posta testi için, Aşama 4) (Rüstem, 2026-11-28)
- Proje klasörü yolu: C:\Users\ruste\OneDrive\Masaüstü\All4Nature Website\site (Laragon'a C:\laragon\www\all4nature bağlantısıyla)
- Site yerelde açılan adres: http://all4nature.test

## Alan adı (domain)
- Alan adı:
- Nereden alındı (kayıt şirketi):
- Kayıt tarihi / bitiş tarihi:
- Otomatik yenileme açık mı:
- Hesabın sahibi (kurum hesabı mı, kişisel mi): Lead Partner (1st DKMP) sorumlu [DOĞRULA — hesabın kurum adına açılması önerilir] (Kaynak: BSB00963_V2.0.pdf, s.81)
- www'li mi yoksa www'siz mi ana adres olacak:

## Hosting
> Başvuru formundaki taahhüt (birebir): "The LP will be responsible for
> maintaining the website and the e-platform, ensuring at least ten years of
> hosting and domain management. External expertise will be sought for
> technical maintenance to ensure its smooth operation."
> (Kaynak: BSB00963_V2.0.pdf, s.81)
> Hosting henüz alınmadı; aşağıdaki alanlar boş bırakıldı.

- Firma:
- Paket türü (paylaşımlı / VPS):
- Panel: cPanel / DirectAdmin / diğer: hedef cPanel (Kaynak: CLAUDE.md) [DOĞRULA — hosting alınınca]
- PHP sürümü (sunucuda seçili olan):
- Seçilebilen diğer PHP sürümleri:
- MySQL / MariaDB sürümü:
- Disk / aylık trafik limiti:
- Veritabanı sayısı limiti:
- SSL (HTTPS): Let's Encrypt var mı, tek tuşla açılıyor mu:
- Cron (zamanlanmış görev) var mı:
- FTP erişimi var mı:
- Otomatik yedek var mı, kaç gün geriye gidiyor:
- Veri merkezi hangi ülkede:

## E-posta
- Gönderim yöntemi: SMTP (PHPMailer ile) — mail() KULLANILMIYOR
- SMTP sağlayıcısı (hosting maili / Brevo / Mailjet / diğer):
- Gönderen adres (örn. basvuru@alanadim.com):
- Başvuru bildirimlerinin gideceği adres: başvurulan merkezin editörü + Lead Partner site yöneticisi (her ikisi); ayrıca başvurana onay e-postası (e-posta girdiyse) (Rüstem, 2026-11-28)
- SPF / DKIM kayıtları eklendi mi:
- Geliştirmede mail modu: log (logs/mail.log)

## Hosting firmasına satın almadan önce sorulacaklar
1. PHP 8.2 veya üstü seçilebiliyor mu, panelden sürüm değiştirebiliyor muyum?
2. MySQL / MariaDB dahil mi, kaç veritabanı açabiliyorum?
3. Let's Encrypt SSL ücretsiz ve otomatik yenilenir mi?
4. SMTP ile mail gönderimine izin var mı, günlük gönderim limiti kaç?
5. Otomatik yedek alıyor musunuz, kendim yedek indirebiliyor muyum?
6. Veriler hangi ülkedeki veri merkezinde tutuluyor?
7. Alan adını başka firmadan alsam name server'ları sizde kullanabilir miyim?
8. Kurumsal fatura kesiyor musunuz?
