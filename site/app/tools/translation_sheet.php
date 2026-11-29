<?php
// Çeviri kontrol tablosu üretir: her satırda anahtar, İngilizce metin, çeviri ve
// boş bir "düzeltme" sütunu. Ortakların ana dili konuşan çalışanları Excel'de açıp
// düzeltmeleri bu sütuna yazar (bkz. docs/ceviri-kontrol.md). Komut satırından:
//   php app/tools/translation_sheet.php ka > ka.csv          (site arayüzü)
//   php app/tools/translation_sheet.php ka admin > ka-admin.csv   (yönetim paneli)

if (PHP_SAPI !== 'cli') {
    exit('Run from command line only.');
}

$lang = $argv[1] ?? '';
// Yalnızca bilinen dil kodları kabul edilir (dosya yolu bu değerden oluşuyor)
if (!in_array($lang, ['tr', 'bg', 'ro', 'ka'], true)) {
    fwrite(STDERR, "Usage: php app/tools/translation_sheet.php tr|bg|ro|ka > file.csv\n");
    exit(1);
}

$langDir = dirname(__DIR__) . '/lang';
// İkinci parametre "admin" ise yönetim paneli metinleri (admin.php / admin_xx.php) alınır
$prefix  = (($argv[2] ?? '') === 'admin') ? 'admin_' : '';
$english = require $langDir . '/' . ($prefix === '' ? 'en' : 'admin') . '.php';
$strings = require $langDir . '/' . $prefix . $lang . '.php';

$out = fopen('php://stdout', 'w');
fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel UTF-8 karakterleri (ğ, ș, ქ ...) doğru göstersin
// Noktalı virgül: Türkçe/Avrupa Excel'i CSV'yi bu ayraçla sütunlara böler
fputcsv($out, ['key', 'English', strtoupper($lang), 'Correction (leave empty if OK)'], ';', '"', '');
foreach ($english as $key => $text) {
    fputcsv($out, [$key, $text, $strings[$key] ?? '', ''], ';', '"', '');
}
fclose($out);
