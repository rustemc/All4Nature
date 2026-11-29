<?php
// "Privacy notice" (aydınlatma metni) sayfası: /privacy. Başvuru formlarındaki onay kutusu
// buraya link verir. Metinler lang dosyalarında (privacy.*); içerik docs/kvkk.md kararlarına
// dayanır. Nihai metni kurumun hukuk birimi onaylamalı (bkz. docs/eksikler.md).

$partners   = require APP_DIR . '/data/partners.php';
$lead       = $partners[0];
$page_title = t('privacy.title');
$active_nav = '';

// Bölümler: [başlık anahtarı, metin anahtarı]. Metindeki satır sonları ayrı paragraf;
// "- " ile başlayan satırlar madde işaretli liste olur.
$sections = [
    ['privacy.controller_title', 'privacy.controller_text'],
    ['privacy.collect_title',    'privacy.collect_text'],
    ['privacy.purpose_title',    'privacy.purpose_text'],
    ['privacy.recipients_title', 'privacy.recipients_text'],
    ['privacy.retention_title',  'privacy.retention_text'],
    ['privacy.rights_title',     'privacy.rights_text'],
    ['privacy.cookies_title',    'privacy.cookies_text'],
];
$replace = ['controller' => $lead['name'], 'address' => $lead['address'], 'email' => $lead['email'],
            'until' => format_date(purge_archive_until())];   // denetim arşivinin son günü (lib/purge.php)

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('privacy.title')) ?></h1>
        <p class="lead"><?= e(t('privacy.lead')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="privacy-text">
            <?php foreach ($sections as [$title_key, $text_key]): ?>
                <h2 class="h4"><?= e(t($title_key)) ?></h2>
                <?php $in_list = false; ?>
                <?php foreach (explode("\n", t($text_key, $replace)) as $line): ?>
                    <?php if (strpos($line, '- ') === 0): ?>
                        <?php if (!$in_list): $in_list = true; ?><ul><?php endif; ?>
                        <li><?= e(substr($line, 2)) ?></li>
                    <?php else: ?>
                        <?php if ($in_list): $in_list = false; ?></ul><?php endif; ?>
                        <p><?= e($line) ?></p>
                    <?php endif; ?>
                <?php endforeach; ?>
                <?php if ($in_list): ?></ul><?php endif; ?>
            <?php endforeach; ?>

            <h2 class="h4"><?= e(t('privacy.programme_title')) ?></h2>
            <?php foreach (explode("\n", t('book.consent_programme')) as $para): ?>
                <p><?= e($para) ?></p>
            <?php endforeach; ?>

            <p class="text-muted-strong small mt-4"><?= e(t('privacy.updated', ['date' => format_date('2026-11-29')])) ?></p>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
