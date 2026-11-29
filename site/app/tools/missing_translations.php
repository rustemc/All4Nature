<?php
// Çevirisi eksik metinleri listeler. Komut satırından çalıştırılır:
//   php app/tools/missing_translations.php        (tüm diller)
//   php app/tools/missing_translations.php tr     (yalnızca Türkçe)
//   php app/tools/missing_translations.php admin  (yönetim paneli metinleri, tüm diller)
// Web'den çalışmaz (app/ klasörü internete kapalı).

if (PHP_SAPI !== 'cli') {
    exit('Run from command line only.');
}

$langDir = dirname(__DIR__) . '/lang';
// "admin" verilirse yönetim paneli metinleri (admin.php ve admin_xx.php) kontrol edilir
$admin   = (($argv[1] ?? '') === 'admin');
$prefix  = $admin ? 'admin_' : '';
$english = require $langDir . '/' . ($admin ? 'admin' : 'en') . '.php';
$targets = (isset($argv[1]) && !$admin) ? [$argv[1]] : ['tr', 'bg', 'ro', 'ka'];

foreach ($targets as $lang) {
    $file = $langDir . '/' . $prefix . $lang . '.php';
    $strings = is_file($file) ? require $file : [];
    $missing = array_diff_key($english, $strings);
    echo "=== $lang: " . count($missing) . ' / ' . count($english) . " missing ===\n";
    foreach ($missing as $key => $text) {
        echo $key . "\t" . $text . "\n";
    }
    echo "\n";
}
