<?php
// Her sayfanın alt kısmı: sosyal medya şeridi (hesap varsa), ortaklar şeridi,
// üç sütun (fon ibaresi / hızlı linkler / iletişim + ziyaretçi sayacı), disclaimer, çerez bandı.

$partners = require APP_DIR . '/data/partners.php';
$social   = config('social', []);

// Ziyaretçi sayacı: bu sayfa açılışını say (çerezsiz, IP saklamadan; bkz. lib/visitors.php)
visitor_track();
$visitor_total = visitor_total();   // null = sayaç tablosu yok (veritabanı güncellemesi bekliyor)
?>
</main>

<?php if (!empty($social)): ?>
    <!-- Sosyal medya şeridi: config.php'de hesap tanımlı değilse hiç görünmez -->
    <section class="social-strip" aria-label="<?= e(t('footer.follow')) ?>">
        <div class="container d-flex flex-wrap align-items-center gap-3">
            <strong><?= e(t('footer.follow')) ?></strong>
            <?php foreach ($social as $network => $link): ?>
                <a href="<?= e($link) ?>" target="_blank" rel="noopener"><?= e(ucfirst((string) $network)) ?></a>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<footer class="site-footer">
    <!-- 1. Ortaklar şeridi: beyaz zeminde logo + altında kısa ad; her biri ortağın sitesine gider.
         Logo alt metni ortağın resmî adı (ekran okuyucu tam adı okur). -->
    <div class="footer-partners">
        <div class="container">
            <h2 class="visually-hidden"><?= e(t('footer.partners')) ?></h2>
            <ul class="partner-strip">
                <?php foreach ($partners as $p): [$logo, $lw, $lh] = $p['logo']; ?>
                    <li>
                        <a href="<?= e($p['website']) ?>" target="_blank" rel="noopener" title="<?= e($p['name']) ?>">
                            <img src="<?= e(asset($logo)) ?>" alt="<?= e($p['name']) ?>" width="<?= (int) $lw ?>" height="<?= (int) $lh ?>" loading="lazy">
                            <span class="partner-strip-name" aria-hidden="true"><?= e($p['short']) ?></span>
                            <span class="visually-hidden"><?= e(t('opens_new_tab')) ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <!-- 2. Üç sütun -->
    <div class="container footer-main">
        <div class="row g-4">
            <div class="col-lg-5">
                <!-- Interreg kuralı: logo koyu zeminde beyaz kutu içinde -->
                <div class="footer-logo-box">
                    <img src="<?= e(asset('img/logo-programme-all4nature.jpg')) ?>"
                         alt="Interreg NEXT Black Sea Basin, Co-funded by the European Union | All4Nature"
                         width="1094" height="236" loading="lazy">
                </div>
                <p class="footer-funding"><?= e(t('footer.funding')) ?></p>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <h2 class="footer-heading"><?= e(t('footer.links')) ?></h2>
                <ul class="list-unstyled footer-links">
                    <li><a href="<?= e(url('about')) ?>"><?= e(t('nav.about')) ?></a></li>
                    <li><a href="<?= e(url('centers')) ?>"><?= e(t('nav.centers')) ?></a></li>
                    <li><a href="<?= e(url('calendar')) ?>"><?= e(t('nav.calendar')) ?></a></li>
                    <li><a href="<?= e(url('news')) ?>"><?= e(t('nav.news')) ?></a></li>
                    <li><a href="<?= e(url('resources')) ?>"><?= e(t('nav.resources')) ?></a></li>
                    <li><a href="<?= e(url('partners')) ?>"><?= e(t('nav.partners')) ?></a></li>
                    <li><a href="<?= e(url('contact')) ?>"><?= e(t('nav.contact')) ?></a></li>
                    <li><a href="<?= e(url('privacy')) ?>"><?= e(t('privacy.title')) ?></a></li>
                    <li><button type="button" class="link-button" data-cookie-settings><?= e(t('cookies.settings')) ?></button></li>
                </ul>
            </div>
            <div class="col-12 col-sm-6 col-lg-4">
                <h2 class="footer-heading"><?= e(t('footer.contact')) ?></h2>
                <!-- Lead Partner'ın kurumsal iletişim bilgisi (data/partners.php içindeki ilk kayıt) -->
                <p class="mb-1"><?= e($partners[0]['short']) ?></p>
                <p class="mb-1"><a href="mailto:<?= e($partners[0]['email']) ?>"><?= e($partners[0]['email']) ?></a></p>
                <p class="mb-0"><?= e($partners[0]['phone']) ?></p>
                <?php if ($visitor_total !== null): ?>
                    <!-- Sitenin kendi sayacı: çerez yok, Google'a veri gitmez. Ekran okuyucu
                         "Site visitors 1 234" diye okur (önce etiket, sonra sayı). -->
                    <div class="footer-visitors">
                        <span class="footer-visitors-icon"><?= admin_icon('users') ?></span>
                        <span class="footer-visitors-body">
                            <span class="footer-visitors-label"><?= e(t('footer.visitors')) ?></span>
                            <span class="footer-visitors-number"><?= e(format_count($visitor_total)) ?></span>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 3. Disclaimer + telif satırı -->
    <div class="footer-bottom">
        <div class="container">
            <p class="footer-disclaimer"><?= e(t('footer.disclaimer')) ?></p>
            <p class="mb-0">&copy; <?= date('Y') ?> All4Nature · BSB00963</p>
        </div>
    </div>
</footer>

<?php require APP_DIR . '/templates/cookie_banner.php'; ?>

<script src="<?= e(asset('vendor/bootstrap/js/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/main.js')) ?>"></script>
<?php foreach ($page_scripts ?? [] as $page_script): // yalnızca o sayfaya özel JS (ör. ziyaret formu) ?>
    <script src="<?= e(asset($page_script)) ?>"></script>
<?php endforeach; ?>
</body>
</html>
