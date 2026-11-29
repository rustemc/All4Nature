<?php
// Ana sayfa. Üstte katmanlı manzara çizimi (templates/hero_scene.php) ve
// proje adı. Altında broşürdeki dört tema, sonra beş merkezi
// birbirine bağlayan "patika" listesi ve proje künyesi (Interreg zorunluluğu).
// Kaydırma efektleri public/assets/js/main.js içinde; JS kapalıysa sayfa sade görünür.

$page_title = '';
$active_nav = 'home';
$centers = get_centers();

// Dört ana tema (broşürdeki dört başlık) ve ince çizgili simgeleri (SVG)
$themes = [
    ['home.pillar1', '<path d="M12 15c-3-1-5-3.5-5-7 2.5 0 4.2.8 5 2.6.8-1.8 2.5-2.6 5-2.6 0 3.5-2 6-5 7zM12 15v-4"/><path d="M3 14l3 5h4l2-1 2 1h4l3-5"/>'],
    ['home.pillar2', '<path d="M3 6h7a2 2 0 0 1 2 2v12a2 2 0 0 0-2-2H3zM21 6h-7a2 2 0 0 0-2 2v12a2 2 0 0 1 2-2h7z"/><path d="M18 2.5v1.5M21 3.5l-1 1"/>'],
    ['home.pillar3', '<circle cx="12" cy="5" r="2.3"/><circle cx="5" cy="18" r="2.3"/><circle cx="19" cy="18" r="2.3"/><path d="M10.8 7.2 6.2 15.8M13.2 7.2l4.6 8.6M7.5 18h9"/>'],
    ['home.pillar4', '<circle cx="12" cy="12" r="8.5"/><path d="M3.5 12h17M12 3.5c2.5 2.5 2.5 14.5 0 17M12 3.5c-2.5 2.5-2.5 14.5 0 17"/>'],
];

require APP_DIR . '/templates/header.php';
?>
<section class="hero">
    <div class="hero-frame">
        <?php require APP_DIR . '/templates/hero_scene.php'; ?>
        <div class="hero-content">
            <h1><?= e(t('site.name')) ?></h1>
            <p class="hero-subtitle"><?= e(t('site.title')) ?></p>
            <div class="hero-actions">
                <a class="btn btn-leaf btn-lg" href="<?= e(url('centers')) ?>"><?= e(t('home.cta_centers')) ?></a>
                <a class="btn btn-light-ghost btn-lg" href="<?= e(url('about')) ?>"><?= e(t('home.cta_about')) ?></a>
            </div>
        </div>
    </div>
    <div class="container">
        <p class="hero-lead"><?= e(t('home.lead')) ?></p>

        <h2 class="visually-hidden"><?= e(t('home.pillars_title')) ?></h2>
        <ul class="themes">
            <?php foreach ($themes as [$label, $icon]): ?>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.4"
                         stroke-linecap="round" stroke-linejoin="round"><?= $icon /* sabit SVG, kullanıcı verisi değil */ ?></svg>
                    <span><?= e(t($label)) ?></span>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<!-- Merkezler: kaydırdıkça yeşille dolan bir patika üzerinde -->
<section class="section">
    <div class="container">
        <h2 class="section-title"><?= e(t('home.centers_title')) ?></h2>
        <p class="section-lead"><?= e(t('centers.intro')) ?></p>
        <div class="trail" data-trail>
            <span class="trail-rail" aria-hidden="true"></span>
            <span class="trail-fill" aria-hidden="true" data-trail-fill></span>
            <ul class="trail-list">
                <?php foreach ($centers as $c): ?>
                    <li class="trail-stop" data-trail-stop>
                        <span class="trail-country"><?= e(t('country.' . $c['country'])) ?></span>
                        <div>
                            <h3><a href="<?= e(url('centers/' . $c['slug'])) ?>"><?= e($c['name']) ?></a></h3>
                            <span class="trail-partner"><?= e($c['partner_name']) ?></span>
                        </div>
                        <!-- Görsel düğme; asıl link başlıkta. Ekran okuyucu aynı linki iki kez duymasın diye gizli. -->
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('centers/' . $c['slug'])) ?>" tabindex="-1" aria-hidden="true"><?= e(t('centers.details')) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>

<!-- AŞAMA 3: YAKLAŞAN ETKİNLİKLER (takvim) -->
<?php $home_events = calendar_upcoming_events(null, 3); ?>
<?php if ($home_events): ?>
    <!-- Yaklaşan ilk 3 etkinlik; etkinlik yoksa bölüm hiç görünmez (ana sayfa sade kalsın) -->
    <section class="section home-events">
        <div class="container">
            <div class="home-events-head">
                <h2 class="section-title mb-0"><?= e(t('calendar.upcoming_title')) ?></h2>
                <a class="link-arrow" href="<?= e(url('calendar')) ?>"><?= e(t('calendar.see_calendar')) ?></a>
            </div>
            <div class="event-grid">
                <?php foreach ($home_events as $ev): $card_heading = 'h3'; $card_show_center = true; ?>
                    <?php require APP_DIR . '/templates/event_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- AŞAMA 3: SON HABERLER -->
<?php
// Son 3 haber. Hiç haber yoksa bölüm hiç görünmez (ana sayfa sade kalsın).
$latest_news = get_public_news(null, 3);
?>
<?php if ($latest_news): ?>
<section class="section home-news">
    <div class="container">
        <div class="home-news-head">
            <h2 class="section-title"><?= e(t('news.latest')) ?></h2>
            <a href="<?= e(url('news')) ?>" class="link-arrow"><?= e(t('news.all')) ?></a>
        </div>
        <div class="row g-4">
            <?php foreach ($latest_news as $n): ?>
                <div class="col-md-6 col-lg-4">
                    <?php $card_heading = 'h3'; require APP_DIR . '/templates/news_card.php'; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Proje künyesi (broşürün alt şeridi gibi koyu yeşil) -->
<section class="facts" aria-label="<?= e(t('home.facts_label')) ?>">
    <div class="container">
        <dl class="facts-list">
            <div><dt><?= e(t('home.fact_id')) ?></dt><dd>BSB00963</dd></div>
            <div><dt><?= e(t('home.fact_duration')) ?></dt><dd>11/04/2026 – 10/04/2028</dd></div>
            <div><dt><?= e(t('home.fact_partners')) ?></dt><dd><?= e(t('home.fact_partners_value')) ?></dd></div>
            <div><dt><?= e(t('home.fact_priority')) ?></dt><dd><?= e(t('home.fact_priority_value')) ?></dd></div>
        </dl>
        <p class="facts-budget"><?= e(t('home.budget', ['total' => '1.419.207,76', 'eu' => '1.277.286,97'])) ?></p>
    </div>
</section>
<?php require APP_DIR . '/templates/footer.php'; ?>
