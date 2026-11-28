<?php
// Resources (materyaller: practice book, rehber, rapor) için ortak listeler ve
// sorgular. Bir materyal = resources tablosunda tek kayıt + dil başına başlık/açıklama
// (resource_translations) + dil başına en fazla bir PDF (resource_files).
// bootstrap.php tarafından her istekte yüklenir.

// Materyal türleri (veritabanındaki ENUM ile aynı). Ekrandaki adları dil dosyalarından gelir.
const RESOURCE_TYPES = ['practice_book', 'guide', 'report'];

// Seçilebilen yaş grupları. Liste değişirse yalnızca burası değişir.
const RESOURCE_AGE_GROUPS = ['5-10', '10-18'];

// Dosya boyutunu okunur yazar: 2411724 -> "2.3 MB", 85000 -> "83 KB"
function format_file_size(int $bytes): string
{
    if ($bytes >= 1048576) {
        return number_format($bytes / 1048576, 1, '.', '') . ' MB';
    }
    return max(1, (int) round($bytes / 1024)) . ' KB';
}

// Dosyaları gösterim sırasına koyar: önce sitenin şu anki dili, sonra İngilizce,
// sonra diğer diller (LANGUAGES sırasıyla).
function sort_resource_files(array $files, string $lang): array
{
    $order = array_flip(array_keys(LANGUAGES));      // ['en' => 0, 'tr' => 1, ...]
    usort($files, function ($a, $b) use ($lang, $order) {
        $rank_a = $a['lang'] === $lang ? -2 : ($a['lang'] === DEFAULT_LANG ? -1 : ($order[$a['lang']] ?? 99));
        $rank_b = $b['lang'] === $lang ? -2 : ($b['lang'] === DEFAULT_LANG ? -1 : ($order[$b['lang']] ?? 99));
        return $rank_a <=> $rank_b;
    });
    return $files;
}

// Ziyaretçi tarafında ortak sorgu parçası. Bir materyal sitede yalnızca şu
// durumda görünür (WHERE içinde):
//  - yayında (is_published = 1)
//  - genel proje materyali (center_id NULL) ya da aktif bir merkezin materyali
//  - en az bir PDF dosyası var
// İlk iki ? : sitenin şu anki dili (başlık ve merkez adı için).
const RESOURCE_PUBLIC_FROM = '
      FROM resources r
      JOIN resource_translations en ON en.resource_id = r.id AND en.lang = \'en\'
 LEFT JOIN resource_translations loc ON loc.resource_id = r.id AND loc.lang = ?
 LEFT JOIN centers c ON c.id = r.center_id
 LEFT JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = \'en\'
 LEFT JOIN center_translations cl ON cl.center_id = c.id AND cl.lang = ?
     WHERE r.is_published = 1
       AND (r.center_id IS NULL OR c.is_active = 1)
       AND EXISTS (SELECT 1 FROM resource_files fx WHERE fx.resource_id = r.id)
';

const RESOURCE_PUBLIC_COLUMNS = '
    SELECT r.id, r.resource_type, r.age_group, r.center_id, c.slug AS center_slug,
           COALESCE(loc.title, en.title)             AS title,
           COALESCE(loc.description, en.description) AS description,
           COALESCE(cl.name, ce.name)                AS center_name
';

// Sitede görünen materyaller, süzgeçlerle. Boş süzgeç ('') = hepsi.
// $filters: ['type' => '', 'center' => '' (merkezin kısa adı), 'file_lang' => '', 'age' => '']
// Süzgeç değerleri önceden doğrulanmış olmalı (bkz. pages/resources.php).
function get_public_resources(array $filters): array
{
    // "(? = '' OR ...)" kalıbı: süzgeç boşsa koşul her zaman doğru olur.
    // Böylece SQL metni sabit kalır, içine hiçbir değişken eklenmez.
    $sql = RESOURCE_PUBLIC_COLUMNS . RESOURCE_PUBLIC_FROM . '
       AND (? = \'\' OR r.resource_type = ?)
       AND (? = \'\' OR c.slug = ?)
       AND (? = \'\' OR EXISTS (SELECT 1 FROM resource_files fl WHERE fl.resource_id = r.id AND fl.lang = ?))
       AND (? = \'\' OR r.age_group = ?)
  ORDER BY r.created_at DESC, r.id DESC';
    $stmt = db()->prepare($sql);
    $lang = current_lang();
    $stmt->execute([
        $lang, $lang,
        $filters['type'], $filters['type'],
        $filters['center'], $filters['center'],
        $filters['file_lang'], $filters['file_lang'],
        $filters['age'], $filters['age'],
    ]);
    return $stmt->fetchAll();
}

// Sitede görünen tek materyal (/r/{id}); görünmüyorsa null.
function get_public_resource(int $id): ?array
{
    $stmt = db()->prepare(RESOURCE_PUBLIC_COLUMNS . RESOURCE_PUBLIC_FROM . ' AND r.id = ?');
    $lang = current_lang();
    $stmt->execute([$lang, $lang, $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Yayındaki materyallerin tüm dosyaları, materyal numarasına göre gruplu:
// [12 => [dosya, dosya], 15 => [...]]. Liste sayfası tek sorguyla hepsini alır.
function get_public_resource_files(): array
{
    $rows = db()->query(
        'SELECT f.resource_id, f.lang, f.stored_name, f.size_bytes
           FROM resource_files f
           JOIN resources r ON r.id = f.resource_id
          WHERE r.is_published = 1'
    )->fetchAll();
    $by_resource = [];
    foreach ($rows as $row) {
        $by_resource[(int) $row['resource_id']][] = $row;
    }
    return $by_resource;
}

// Tek materyalin dosyaları
function get_resource_files(int $resource_id): array
{
    $stmt = db()->prepare(
        'SELECT id, resource_id, lang, stored_name, original_name, size_bytes, uploaded_at
           FROM resource_files WHERE resource_id = ?'
    );
    $stmt->execute([$resource_id]);
    return $stmt->fetchAll();
}

// QR kodlarda kullanılacak tam kalıcı adres: http://alanadi/r/12
// DİKKAT: Bu adres biçimi 10 yıl DEĞİŞMEMELİ (basılmış QR kodlar buna gider).
function resource_permalink(int $id): string
{
    return rtrim((string) config('base_url'), '/') . '/r/' . $id;
}
