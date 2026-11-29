<?php
// Çok dil altyapısı. Dil ?lang=tr ile seçilir, oturumda hatırlanır.
// Geçersiz değer gelirse İngilizce (en) kullanılır. Bir metin seçilen dilde
// yoksa İngilizcesi gösterilir; sayfa asla boş görünmez.

// Desteklenen diller ve kendi dillerindeki adları (bunlar çevrilmez)
const LANGUAGES = [
    'en' => 'English',
    'tr' => 'Türkçe',
    'bg' => 'Български',
    'ro' => 'Română',
    'ka' => 'ქართული',
];
const DEFAULT_LANG = 'en';

// Dili belirler: önce adresteki ?lang=, sonra oturum, yoksa İngilizce.
function init_language(): void
{
    if (isset($_GET['lang']) && is_string($_GET['lang'])) {
        // Güvenlik: yalnızca listedeki diller kabul edilir; başka her şey yok sayılır
        $_SESSION['lang'] = array_key_exists($_GET['lang'], LANGUAGES) ? $_GET['lang'] : DEFAULT_LANG;
    }
    if (!isset($_SESSION['lang']) || !array_key_exists($_SESSION['lang'], LANGUAGES)) {
        $_SESSION['lang'] = DEFAULT_LANG;
    }
}

function current_lang(): string
{
    return $_SESSION['lang'] ?? DEFAULT_LANG;
}

// Bir işi geçici olarak başka bir dilde çalıştırır, sonra eski dile döner.
// Ör. panelde personel durumu değiştirince başvurana giden e-posta, personelin değil
// BAŞVURANIN dilinde olmalı: with_language('ka', function () { ... t(...) ... }).
// Geçersiz dil kodu gelirse İngilizce kullanılır.
function with_language(string $lang, callable $work)
{
    $previous = $_SESSION['lang'] ?? null;
    $_SESSION['lang'] = array_key_exists($lang, LANGUAGES) ? $lang : DEFAULT_LANG;
    try {
        return $work();
    } finally {
        // finally: iş hata verse bile eski dil geri konur
        if ($previous === null) {
            unset($_SESSION['lang']);
        } else {
            $_SESSION['lang'] = $previous;
        }
    }
}

// Bir dil dosyasını (app/lang/xx.php) okur; her dosya bir kez okunur.
function lang_strings(string $lang): array
{
    static $cache = [];
    if (!isset($cache[$lang])) {
        $file = APP_DIR . '/lang/' . $lang . '.php';
        $cache[$lang] = is_file($file) ? require $file : [];
    }
    return $cache[$lang];
}

// Çeviri fonksiyonu: t('nav.home') -> "Home"
// $replace ile metindeki {yer} tutucular doldurulur: t('x', ['year' => 2026])
// DİKKAT: t() HTML kaçırması yapmaz; ekrana basarken e(t(...)) kullan.
function t(string $key, array $replace = []): string
{
    $text = lang_strings(current_lang())[$key]
        ?? lang_strings(DEFAULT_LANG)[$key]   // seçilen dilde yoksa İngilizcesi
        ?? $key;                              // İngilizcede de yoksa anahtarın kendisi (hata fark edilsin)
    foreach ($replace as $name => $value) {
        $text = str_replace('{' . $name . '}', (string) $value, $text);
    }
    return $text;
}

// Dil seçicideki linkler: aynı sayfa, farklı dil
function lang_url(string $lang): string
{
    // Adresteki diğer seçimler (ör. takvimde ay ve merkez filtresi) korunur, yalnızca dil değişir.
    // http_build_query değerleri adrese uygun biçimde kodlar.
    $query = $_GET;
    $query['lang'] = $lang;
    return url(current_path()) . '?' . http_build_query($query);
}

// Panelden girilen bir metin (haber, etkinlik, materyal) seçilen dilde yoksa İngilizcesi
// gösterilir. O metnin etiketine lang="en" eklenir ki ekran okuyucu onu Türkçe/Gürcüce
// gibi değil İngilizce telaffuz etsin. Metin sitenin diliyle aynıysa hiçbir şey eklenmez.
// $text_lang: sorgunun döndürdüğü dil kodu (ör. $ev['title_lang']).
// Kullanım (şablonda): <h1 + lang_attr($ev['title_lang']) + > ... </h1>
function lang_attr(string $text_lang): string
{
    if ($text_lang === current_lang() || !array_key_exists($text_lang, LANGUAGES)) {
        return '';
    }
    return ' lang="' . $text_lang . '"';    // yalnızca LANGUAGES listesindeki kodlar: güvenli
}
