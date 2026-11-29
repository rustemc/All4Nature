<?php
// Panelden girilen çok dilli içerik (etkinlik, haber, materyal) için ortak araçlar.
// Kural (CLAUDE.md): İngilizce ZORUNLU, diğer diller isteğe bağlı. Bir dilde
// hiçbir alan doldurulmamışsa o dil "yok" sayılır ve sitede İngilizcesi gösterilir.
//
// Formdaki alan adları: tr[en][title], tr[ka][title], tr[ka][description] ...
// ("tr" = translations; Türkçe ile ilgisi yok)

// Formdan çevirileri okur ve doğrular.
//  $fields:   ['title' => 255, 'description' => 5000]  (alan adı => en fazla karakter)
//  $required: ['title']  bir dil girildiyse doldurulması zorunlu alanlar
// Döndürür: [$translations, $errors]
//  $translations: ['en' => ['title' => '...', ...], 'ka' => [...]]  (yalnızca girilen diller)
//  $errors: ['tr.en.title' => 'mesaj', ...]
function post_translations(array $fields, array $required): array
{
    $raw = $_POST['tr'] ?? [];
    $raw = is_array($raw) ? $raw : [];
    $translations = [];
    $errors = [];

    foreach (array_keys(LANGUAGES) as $lang) {
        $row = [];
        $any = false;
        foreach ($fields as $field => $max) {
            $v = $raw[$lang][$field] ?? '';
            $v = is_string($v) ? trim(str_replace("\r\n", "\n", clean_utf8($v))) : '';
            $row[$field] = $v;
            if ($v !== '') {
                $any = true;
            }
            if (mb_strlen($v) > $max) {
                $errors["tr.$lang.$field"] = at('content.too_long', ['n' => $max]);
            }
        }
        // İngilizce her zaman gerekli; diğer diller yalnızca bir alanı doluysa kontrol edilir
        if ($lang !== DEFAULT_LANG && !$any) {
            continue;
        }
        foreach ($required as $field) {
            if ($row[$field] === '') {
                $errors["tr.$lang.$field"] = $lang === DEFAULT_LANG
                    ? at('content.en_required')
                    : at('content.lang_required', ['lang' => LANGUAGES[$lang]]);
            }
        }
        $translations[$lang] = $row;
    }
    return [$translations, $errors];
}

// Veritabanından okunan çeviri satırlarını ['en' => [...], 'ka' => [...]] biçimine çevirir.
function translations_by_lang(array $rows): array
{
    $out = [];
    foreach ($rows as $row) {
        $out[$row['lang']] = $row;
    }
    return $out;
}

// Bir dilin hata içerip içermediği (sekme başlığını kırmızı göstermek için)
function lang_has_error(array $errors, string $lang): bool
{
    foreach (array_keys($errors) as $key) {
        if (strpos($key, "tr.$lang.") === 0) {
            return true;
        }
    }
    return false;
}

// Bu dilde en az bir alan dolu mu? (sekmede "filled" etiketi için)
function lang_is_filled(array $translations, string $lang, array $lang_fields): bool
{
    foreach ($lang_fields as $f) {
        if (trim((string) ($translations[$lang][$f['name']] ?? '')) !== '') {
            return true;
        }
    }
    return false;
}

// Tarih doğrulama: "2026-12-05" biçiminde gerçek bir gün mü?
function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    // Yıl 2000-2100 arasında olmalı (yanlışlıkla 0026 veya 9999 yazılmasın)
    return $d !== false && $d->format('Y-m-d') === $value
        && (int) $d->format('Y') >= 2000 && (int) $d->format('Y') <= 2100;
}

// Saat doğrulama: "09:30" biçimi (00:00 - 23:59)
function valid_time(string $value): bool
{
    return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
}
