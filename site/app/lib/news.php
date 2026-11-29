<?php
// Ziyaretçi tarafındaki haber (duyuru) sorguları: /news listesi, /news/{id}
// detayı ve ana sayfadaki "son haberler". Başlık/metin seçilen dilde varsa o,
// yoksa İngilizcesi gelir. Yalnızca yayında olan (is_published = 1) ve tarihi
// gelmiş haberler görünür; pasif bir merkezin haberleri gizlenir.
// bootstrap.php tarafından her istekte yüklenir.

// Listede gösterilen haber sayısı (sayfa başına)
const NEWS_PER_PAGE = 9;

// Metinler: COALESCE(NULLIF(loc.x, ''), en.x) = seçilen dildeki metin, yoksa veya boşsa
// İngilizcesi. title_lang / body_lang metnin hangi dilden geldiğini söyler ('en' = yedek);
// sayfada lang_attr() ile lang="en" yazılır (ekran okuyucu doğru telaffuz etsin).

// Tüm sorgularda ortak olan kısım. Görünür olma kuralları WHERE içinde:
//  - yayında ve yayın tarihi bugün veya geçmişte
//  - genel proje haberi (center_id NULL) ya da aktif bir merkezin haberi
//  - ?center= filtresi: ilk iki ? (merkez numarası veya null = hepsi)
const NEWS_PUBLIC_FROM = '
      FROM news n
      JOIN news_translations en ON en.news_id = n.id AND en.lang = \'en\'
 LEFT JOIN news_translations loc ON loc.news_id = n.id AND loc.lang = ?
 LEFT JOIN centers c ON c.id = n.center_id
 LEFT JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = \'en\'
 LEFT JOIN center_translations cl ON cl.center_id = c.id AND cl.lang = ?
     WHERE n.is_published = 1
       AND n.published_at <= ?
       AND (n.center_id IS NULL OR c.is_active = 1)
';

// Görünür haberler, en yeniden eskiye.
//  $center_id: yalnızca bu merkezin haberleri (null = hepsi)
// Metnin yalnızca ilk 400 karakteri alınır; listede kısa özet için yeterli.
function get_public_news(?int $center_id, int $limit, int $offset = 0): array
{
    $stmt = db()->prepare(
        "SELECT n.id, n.image_path, n.published_at, n.center_id,
                COALESCE(NULLIF(loc.title, ''), en.title) AS title,
                LEFT(COALESCE(NULLIF(loc.body, ''), en.body), 400) AS body_start,
                IF(NULLIF(loc.title, '') IS NULL, 'en', loc.lang) AS title_lang,
                IF(NULLIF(loc.body, '') IS NULL, 'en', loc.lang) AS body_lang,
                COALESCE(NULLIF(cl.name, ''), ce.name) AS center_name"
        . NEWS_PUBLIC_FROM .
        '  AND (? IS NULL OR n.center_id = ?)
         ORDER BY n.published_at DESC, n.id DESC
         LIMIT ? OFFSET ?'
    );
    $lang = current_lang();
    $stmt->bindValue(1, $lang);
    $stmt->bindValue(2, $lang);
    $stmt->bindValue(3, date('Y-m-d'));
    $stmt->bindValue(4, $center_id, $center_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    $stmt->bindValue(5, $center_id, $center_id === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
    // LIMIT/OFFSET sayı olarak bağlanmalı (metin olarak bağlanırsa MySQL hata verir)
    $stmt->bindValue(6, $limit, PDO::PARAM_INT);
    $stmt->bindValue(7, $offset, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Görünür haber sayısı (sayfa sayısını hesaplamak için)
function count_public_news(?int $center_id): int
{
    $lang = current_lang();
    $stmt = db()->prepare('SELECT COUNT(*)' . NEWS_PUBLIC_FROM . ' AND (? IS NULL OR n.center_id = ?)');
    $stmt->execute([$lang, $lang, date('Y-m-d'), $center_id, $center_id]);
    return (int) $stmt->fetchColumn();
}

// Tek haber (detay sayfası). Görünür değilse (gizli, ileri tarihli, yok) null.
function get_public_news_item(int $id): ?array
{
    $stmt = db()->prepare(
        "SELECT n.id, n.image_path, n.link_url, n.published_at, n.center_id, c.slug AS center_slug,
                COALESCE(NULLIF(loc.title, ''), en.title) AS title,
                COALESCE(NULLIF(loc.body, ''), en.body) AS body,
                IF(NULLIF(loc.title, '') IS NULL, 'en', loc.lang) AS title_lang,
                IF(NULLIF(loc.body, '') IS NULL, 'en', loc.lang) AS body_lang,
                COALESCE(NULLIF(cl.name, ''), ce.name) AS center_name"
        . NEWS_PUBLIC_FROM .
        '  AND n.id = ?'
    );
    $lang = current_lang();
    $stmt->execute([$lang, $lang, date('Y-m-d'), $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Kısa özet: metnin ilk ~180 karakteri, kelime ortasında kesmeden.
// mb_ fonksiyonları: Gürcüce/Bulgarca gibi çok baytlı harfleri bozmamak için.
function news_excerpt(string $text, int $max = 180): string
{
    return excerpt($text, $max);
}

// Bağlantı gerçekten http(s) mi? Kayıtta da kontrol edilir; ekrana basarken
// bir kez daha bakılır ("javascript:" gibi tehlikeli adresler link olmasın).
function is_http_url(string $url): bool
{
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return false;
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    return $scheme === 'http' || $scheme === 'https';
}
