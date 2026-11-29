<?php
// E-posta şablonlarının ortak üst kısmı. E-posta programları dış CSS dosyası okumaz;
// bu yüzden stiller satır içinde (style="...") ve düzen tablo ile. $lang: metnin dili.
?>
<!doctype html>
<html lang="<?= e($lang) ?>">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#EEF3F0;font-family:Arial,Helvetica,sans-serif;color:#1F2B27;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#EEF3F0;">
<tr><td align="center" style="padding:24px 12px;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:14px;overflow:hidden;">
<tr><td style="padding:18px 24px;border-bottom:4px solid #8CC63F;">
    <!-- Interreg kuralı: program logosu ve All4Nature logosu birlikte (birleşik logo bloğu) -->
    <img src="<?= e(absolute_url(asset('img/logo-programme-all4nature.jpg'))) ?>" width="280" alt="Interreg NEXT Black Sea Basin, Co-funded by the European Union | All4Nature" style="display:block;width:280px;max-width:100%;height:auto;border:0;">
</td></tr>
<tr><td style="padding:28px 24px 8px;font-size:16px;line-height:1.6;">
