<?php
// "Contact" sayfası: Lead Partner'ın iki adresi + 6 ortağın kurumsal iletişim
// bilgileri. Kişi adı yok (karar). Adresler tıklanabilir Google Maps linki.

$page_title = t('contact.title');
$active_nav = 'contact';
$partners = require APP_DIR . '/data/partners.php';

// Lead Partner'ın iki adresi (docs/icerik-tr.md "İletişim")
$lead_offices = [
    [
        'title'   => t('contact.main'),
        'address' => 'Buyukdere Blvd. Fatih Orman Kamps. No:265 Sariyer, 34453 Istanbul, Türkiye',
        'phone'   => '(0212) 262 57 56',
        'email'   => 'bolge1.dkmp@milliparklar.gov.tr',
    ],
    [
        'title'   => t('contact.kirklareli'),
        'address' => 'Kocahidir Mah. Fahrettin Altay Caddesi, No:67, 39100 Kirklareli, Türkiye',
        'phone'   => '0288 212 37 46',
        'email'   => 'kirklareli.dkmp@milliparklar.gov.tr',
    ],
];

require APP_DIR . '/templates/header.php';
?>
<section class="page-head">
    <div class="container">
        <h1><?= e(t('contact.title')) ?></h1>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title"><?= e(t('contact.lead_title')) ?></h2>
        <p class="mb-4"><?= e($partners[0]['name']) ?></p>
        <div class="row g-4 mb-5">
            <?php foreach ($lead_offices as $o): ?>
                <div class="col-md-6">
                    <div class="info-panel h-100">
                        <h3 class="h6"><?= e($o['title']) ?></h3>
                        <dl class="center-meta mb-0">
                            <dt><?= e(t('contact.address')) ?></dt>
                            <dd><a href="<?= e(maps_link($o['address'])) ?>" target="_blank" rel="noopener"><?= e($o['address']) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span></a></dd>
                            <dt><?= e(t('contact.phone')) ?></dt>
                            <dd><?= e($o['phone']) ?></dd>
                            <dt><?= e(t('contact.email')) ?></dt>
                            <dd><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></dd>
                        </dl>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <h2 class="section-title"><?= e(t('contact.partners_title')) ?></h2>
        <!-- Ortaklar kart olarak: telefonda da rahat okunur -->
        <div class="row g-4">
            <?php foreach ($partners as $p): ?>
                <div class="col-md-6 col-xl-4">
                    <div class="info-panel h-100">
                        <h3 class="h6 mb-1"><?= e($p['short']) ?></h3>
                        <p class="small text-muted-strong"><?= e($p['name']) ?></p>
                        <dl class="center-meta mb-0">
                            <dt><?= e(t('contact.address')) ?></dt>
                            <dd><a href="<?= e(maps_link($p['address'])) ?>" target="_blank" rel="noopener"><?= e($p['address']) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span></a></dd>
                            <?php if ($p['phone'] !== ''): ?>
                                <dt><?= e(t('contact.phone')) ?></dt>
                                <dd><?= e($p['phone']) ?></dd>
                            <?php endif; ?>
                            <dt><?= e(t('contact.email')) ?></dt>
                            <dd><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a></dd>
                            <dt><?= e(t('contact.website')) ?></dt>
                            <dd class="mb-0"><a href="<?= e($p['website']) ?>" target="_blank" rel="noopener"><?= e(preg_replace('#^https?://(www\.)?#', '', rtrim($p['website'], '/'))) ?><span class="visually-hidden"> <?= e(t('opens_new_tab')) ?></span></a></dd>
                        </dl>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
