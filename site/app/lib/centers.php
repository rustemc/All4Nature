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

// Numarasına göre tek AKTİF merkez; bulunamazsa null (başvuru özetleri için)
function get_center_by_id(int $id): ?array
{
    $stmt = db()->prepare(CENTER_SELECT . ' WHERE c.is_active = 1 AND c.id = :id');
    $stmt->execute(['lang' => current_lang(), 'id' => $id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// Panel için merkez listesi (id, name = İngilizce ad, is_active); pasif merkezler dahil.
// Admin: tüm merkezler. Editör: yalnızca kendi merkezi. Panelin bütün merkez seçim
// kutuları bunu kullanır.
function managed_centers(): array
{
    // Güvenlik: editör için liste sunucuda kendi merkeziyle sınırlanır
    $scope = user_center_scope();
    $stmt = db()->prepare(
        "SELECT c.id, ce.name, c.is_active
           FROM centers c
           JOIN center_translations ce ON ce.center_id = c.id AND ce.lang = 'en'
          WHERE (? IS NULL OR c.id = ?)
       ORDER BY c.sort_order, c.id"
    );
    $stmt->execute([$scope, $scope]);
    return $stmt->fetchAll();
}

// Merkez listesindeki numaralar (tam sayı olarak): in_array(..., true) kontrolleri için
function center_ids(array $centers): array
{
    return array_map('intval', array_column($centers, 'id'));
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
