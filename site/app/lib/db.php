<?php
// Veritabanı bağlantısı. Bağlantı TEK yerde kurulur; her yerde db() ile alınır.
// Güvenlik: tüm sorgular PDO + prepared statement ile yapılır (SQL injection'a karşı).

function db(): PDO
{
    static $pdo = null;               // bağlantı bir kez kurulur, sonra tekrar kullanılır
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            config('db.host'),
            (int) config('db.port', 3306),
            config('db.name')
        );
        $pdo = new PDO($dsn, config('db.user'), config('db.pass'), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // hata olursa sessiz geçme, istisna fırlat
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // satırlar ['sutun' => değer] dizisi olarak gelsin
            PDO::ATTR_EMULATE_PREPARES   => false,                  // gerçek prepared statement kullan
        ]);
        // Veritabanının saatini PHP'nin saat dilimine eşitle (ör. +03:00): "bugün",
        // NOW() ve kilit süreleri PHP ile MySQL'de aynı olsun.
        $pdo->prepare('SET time_zone = ?')->execute([date('P')]);
    }
    return $pdo;
}
