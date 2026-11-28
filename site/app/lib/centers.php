<?php
// Merkezlerle ilgili veritabanı sorguları. Merkez adı/açıklaması seçilen
// dilde varsa o, yoksa İngilizcesi gelir (COALESCE = ilk boş olmayan değer).

const CENTER_SELECT = '
    SELECT c.*,
           COALESCE(cl.name, ce.name)               AS name,
           COALESCE(cl.description, ce.description) AS description
      FROM centers c
      JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = \'en\'
 LEFT JOIN center_translations cl ON cl.center_id = c.id AND cl.lang = :lang
';

// Aktif tüm merkezler, sıralı
function get_centers(): array
{
    $stmt = db()->prepare(CENTER_SELECT . ' WHERE c.is_active = 1 ORDER BY c.sort_order, c.id');
    $stmt->execute(['lang' => current_lang()]);
    return $stmt->fetchAll();
}

// Kısa adına göre tek merkez; bulunamazsa null
function get_center_by_slug(string $slug): ?array
{
    $stmt = db()->prepare(CENTER_SELECT . ' WHERE c.is_active = 1 AND c.slug = :slug');
    $stmt->execute(['lang' => current_lang(), 'slug' => $slug]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Enlem/boylamı ana sayfadaki Karadeniz haritasının (SVG) x/y noktasına çevirir.
// Basit bir izdüşüm: boylam sağa, enlem yukarı. 1.36 çarpanı, bu enlemlerde
// haritanın yatayda basık görünmemesi için.
function map_point(float $lat, float $lon): array
{
    $scale = 40;
    return [
        round(($lon - 26.6) * $scale, 1),
        round((47.0 - $lat) * $scale * 1.36, 1),
    ];
}
