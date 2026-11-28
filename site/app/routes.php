<?php
// Adres -> sayfa listesi. Soldaki adres gelince sağdaki app/pages dosyası açılır.
// {slug} = küçük harf, rakam ve tireden oluşan değişken kısım.
// Yeni sayfa eklerken buraya bir satır eklemek yeterli.

return [
    ''               => 'home',
    'about'          => 'about',
    'centers'        => 'centers',
    'centers/{slug}' => 'center',
    'partners'       => 'partners',
    'contact'        => 'contact',
];
