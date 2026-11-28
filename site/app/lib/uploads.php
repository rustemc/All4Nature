<?php
// Panelden dosya yükleme (yalnızca giriş yapmış editör/admin; ziyaretçi formlarında
// dosya alanı YOKTUR). Resources için PDF, haber görseli için JPG/PNG.
// Güvenlik önlemleri:
//  1. Dosya türü uzantıya veya tarayıcının söylediğine göre DEĞİL, dosyanın
//     içeriğine bakılarak belirlenir (uzantıyı değiştirmek kolaydır).
//  2. Boyut sınırı var.
//  3. Dosya adı sistem tarafından rastgele verilir; yükleyenin verdiği ad diske
//     yazılmaz (ör. "../../index.php" gibi zararlı adlar işe yaramaz).
//  4. Dosyaların konduğu public/uploads klasöründe PHP çalışmaz (.htaccess).

const UPLOAD_KINDS = [
    // tür => [klasör (public/uploads altında), en fazla bayt, izin verilen içerik türleri => uzantı]
    'pdf'   => ['dir' => 'resources', 'max' => 20 * 1024 * 1024, 'types' => ['application/pdf' => 'pdf']],
    'image' => ['dir' => 'news',      'max' => 5 * 1024 * 1024,  'types' => ['image/jpeg' => 'jpg', 'image/png' => 'png']],
];

// Yüklenen dosyayı kontrol eder ve kaydeder.
//  $file: $_FILES['alan_adi'] (veya çoklu yüklemede tek bir satır)
//  $kind: 'pdf' | 'image'
// Başarılıysa ['stored_name' => 'a1b2...pdf', 'original_name' => '...', 'size' => 1234],
// değilse ['error' => 'mesaj'] döndürür.
function store_upload(array $file, string $kind): array
{
    $rules = UPLOAD_KINDS[$kind];

    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        return ['error' => at('upload.too_big', ['mb' => (int) ($rules['max'] / 1048576)])];
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        // is_uploaded_file: dosyanın gerçekten bu istekle yüklendiğini doğrular
        return ['error' => at('upload.failed')];
    }
    $size = (int) filesize($file['tmp_name']);
    if ($size <= 0 || $size > $rules['max']) {
        return ['error' => at('upload.too_big', ['mb' => (int) ($rules['max'] / 1048576)])];
    }

    // İçerikten tür tespiti (finfo = dosyanın ilk baytlarına bakan PHP aracı)
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = (string) $finfo->file($file['tmp_name']);
    if (!isset($rules['types'][$mime])) {
        return ['error' => at('upload.wrong_type_' . $kind)];
    }
    // Ek kontrol: PDF gerçekten "%PDF-" ile başlamalı; görsel gerçekten açılabilmeli
    if ($kind === 'pdf') {
        $head = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($head !== '%PDF-') {
            return ['error' => at('upload.wrong_type_pdf')];
        }
    } else {
        $info = @getimagesize($file['tmp_name']);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return ['error' => at('upload.wrong_type_image')];
        }
    }

    // Rastgele, tahmin edilemeyen dosya adı
    $stored = bin2hex(random_bytes(16)) . '.' . $rules['types'][$mime];
    $target = upload_path($kind, $stored);
    if (!move_uploaded_file($file['tmp_name'], $target)) {
        app_log('ERROR', 'Could not move uploaded file to ' . $target);
        return ['error' => at('upload.failed')];
    }
    @chmod($target, 0644);

    // Asıl ad yalnızca ekranda göstermek için saklanır; yoldan ve garip karakterlerden arındırılır
    $original = basename(str_replace('\\', '/', (string) ($file['name'] ?? 'file')));
    $original = mb_substr(preg_replace('/[^\p{L}\p{N} ._()-]/u', '_', $original), 0, 200);

    return ['stored_name' => $stored, 'original_name' => $original, 'size' => $size];
}

// Diskteki tam yol. $stored_name yalnızca sistemin verdiği adlar olabilir.
function upload_path(string $kind, string $stored_name): string
{
    // Güvenlik: ad yalnızca 32 onaltılık karakter + uzantı olabilir (klasör dışına çıkılamaz)
    if (!preg_match('/^[a-f0-9]{32}\.(pdf|jpg|png)$/', $stored_name)) {
        throw new InvalidArgumentException('Invalid stored file name');
    }
    return dirname(APP_DIR) . '/public/uploads/' . UPLOAD_KINDS[$kind]['dir'] . '/' . $stored_name;
}

// Sitede kullanılacak adres: /uploads/resources/a1b2...pdf
function upload_url(string $kind, string $stored_name): string
{
    return url('uploads/' . UPLOAD_KINDS[$kind]['dir'] . '/' . $stored_name);
}

// Kaydı silinen veya değiştirilen dosyayı diskten siler.
function delete_upload(string $kind, ?string $stored_name): void
{
    if ($stored_name === null || $stored_name === '') {
        return;
    }
    $path = upload_path($kind, $stored_name);
    if (is_file($path)) {
        @unlink($path);
    }
}

// Formdaki en büyük dosya boyutu (MB) — yardım metinlerinde göstermek için
function upload_max_mb(string $kind): int
{
    return (int) (UPLOAD_KINDS[$kind]['max'] / 1048576);
}
