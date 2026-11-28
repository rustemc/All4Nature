<?php
// Çevirisi eksik metinleri listeler. Komut satırından çalıştırılır:
//   php app/tools/missing_translations.php        (tüm diller)
//   php app/tools/missing_translations.php tr     (yalnızca Türkçe)
// Web'den çalışmaz (app/ klasörü internete kapalı).

if (PHP_SAPI !== 'cli') {
    exit('Run from command line only.');
}

$langDir = dirname(__DIR__) . '/lang';
$english = require $langDir . '/en.php';
$targets = isset($argv[1]) ? [$argv[1]] : ['tr', 'bg', 'ro', 'ka'];

foreach ($targets as $lang) {
    $file = $langDir . '/' . $lang . '.php';
    $strings = is_file($file) ? require $file : [];
    $missing = array_diff_key($english, $strings);
    echo "=== $lang: " . count($missing) . ' / ' . count($english) . " missing ===\n";
    foreach ($missing as $key => $text) {
        echo $key . "\t" . $text . "\n";
    }
    echo "\n";
}
